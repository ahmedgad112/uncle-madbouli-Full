<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutPreferenceService;
use App\Services\DiscountCodeService;
use App\Services\PaymentGateway;
use App\Services\Payments\PaymentChargeRequest;
use App\Services\ShopSettingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private CheckoutPreferenceService $checkoutPreferences,
        private DiscountCodeService $discountCodes,
        private ShopSettingService $shopSettings,
        private PaymentGateway $paymentGateway,
    ) {}

    public function show(): Response|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'سلة التسوق فارغة.',
            ]);

            return redirect()->route('cart.show');
        }

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $cart = $this->cart->summary();
        $deliveryFee = $this->shopSettings->deliveryFeeFor($customer);
        $customer->loadMissing(['governorate', 'area']);

        return Inertia::render('Storefront/Checkout', [
            'cart' => $cart,
            'delivery_fee' => $deliveryFee,
            'discount' => $this->discountCodes->summary($cart['subtotal'], $deliveryFee),
            'checkout_preferences' => $this->checkoutPreferences->get(),
            'payment_methods' => $this->shopSettings->enabledPaymentMethods(),
            'branches' => Branch::query()
                ->where('is_active', true)
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'phone', 'address']),
            'customer' => [
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'email' => $customer->email,
                'governorate' => $customer->governorate?->name,
                'area' => $customer->hasActiveArea() ? $customer->area?->name : null,
                'needs_area' => $customer->deliveryRequiresArea() && ! $customer->hasActiveArea(),
            ],
        ]);
    }

    public function applyDiscount(Request $request): RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.show');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'fulfillment_type' => ['nullable', Rule::enum(FulfillmentType::class)],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
        ]);

        $this->checkoutPreferences->persistFromRequest($request);

        if ($this->checkoutPreferences->get()['fulfillment_type'] === FulfillmentType::Pickup->value) {
            throw ValidationException::withMessages([
                'code' => 'كود الخصم متاح لطلبات التوصيل فقط.',
            ]);
        }

        $subtotal = $this->cart->summary()['subtotal'];

        $this->discountCodes->apply($validated['code'], $subtotal);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تطبيق كود الخصم بنجاح.',
        ]);

        return redirect()->route('checkout.show');
    }

    public function removeDiscount(Request $request): RedirectResponse
    {
        $this->checkoutPreferences->persistFromRequest($request);

        $this->discountCodes->remove();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إزالة كود الخصم.',
        ]);

        return redirect()->route('checkout.show');
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.show');
        }

        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();
        $customer->loadMissing(['governorate', 'area']);

        $fulfillmentType = FulfillmentType::from($request->validated('fulfillment_type'));

        if ($fulfillmentType === FulfillmentType::Delivery && blank($customer->address)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'يرجى إضافة عنوان التوصيل في حسابك أولاً.',
            ]);

            return redirect()->route('customer.profile');
        }

        if ($fulfillmentType === FulfillmentType::Delivery && ! $customer->hasActiveGovernorate()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'يرجى اختيار محافظتك لتحديد سعر التوصيل.',
            ]);

            return redirect()->route('customer.profile');
        }

        if ($fulfillmentType === FulfillmentType::Delivery && $customer->deliveryRequiresArea() && ! $customer->hasActiveArea()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'يرجى اختيار منطقتك لتحديد سعر التوصيل.',
            ]);

            return redirect()->route('customer.profile');
        }

        if (blank($customer->phone)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'يرجى إضافة رقم الهاتف في حسابك أولاً.',
            ]);

            return redirect()->route('customer.profile');
        }

        $validatedItems = $this->cart->validatedItems();
        $subtotal = round(collect($validatedItems)->sum('total_price'), 2);

        app(StockService::class)->validateAvailability(
            collect($validatedItems)->map(fn (array $item): array => [
                'product' => $item['product'],
                'quantity' => $item['quantity'],
            ])->all(),
        );

        $discountCode = $fulfillmentType === FulfillmentType::Pickup
            ? null
            : $this->discountCodes->getAppliedCode();
        $discountAmount = $discountCode ? $discountCode->calculateDiscount($subtotal) : 0;
        $deliveryFee = $fulfillmentType === FulfillmentType::Pickup
            ? 0
            : $this->shopSettings->deliveryFeeFor($customer);
        $totalAmount = round(max(0, $subtotal - $discountAmount + $deliveryFee), 2);

        $branchId = $fulfillmentType === FulfillmentType::Pickup
            ? (int) $request->validated('branch_id')
            : null;

        $status = $fulfillmentType === FulfillmentType::Pickup
            ? OrderStatus::Assigned
            : OrderStatus::Pending;

        $paymentMethodKey = (string) $request->validated('payment_method');
        $paymentMethod = collect($this->shopSettings->enabledPaymentMethods())
            ->firstWhere('key', $paymentMethodKey);

        if ($paymentMethod === null) {
            throw ValidationException::withMessages([
                'payment_method' => 'طريقة الدفع المحددة غير متاحة.',
            ]);
        }

        $requiresTransferProof = Order::paymentMethodRequiresTransferProof($paymentMethod['key']);
        $requiresCardDetails = Order::paymentMethodRequiresCardDetails($paymentMethod['key']);
        $proofPath = $requiresTransferProof
            ? $request->file('payment_proof')?->store('payment-proofs', 'public')
            : null;

        $cardReference = null;
        $paymentStatus = null;
        $paymentTransactionId = null;

        if ($requiresCardDetails) {
            $pendingOrderNumber = Order::generateOrderNumber();
            $charge = $this->paymentGateway->charge(new PaymentChargeRequest(
                amount: number_format($totalAmount, 2, '.', ''),
                currency: (string) config('payments.currency', 'EGP'),
                cardNumber: (string) $request->validated('card_number'),
                cardExpiry: (string) $request->validated('card_expiry'),
                cardCvv: (string) $request->validated('card_cvv'),
                customerName: (string) $customer->name,
                customerPhone: (string) $customer->phone,
                orderReference: $pendingOrderNumber,
                description: 'طلب عم مدبولي',
            ));

            if (! $charge->successful) {
                throw ValidationException::withMessages([
                    'card_number' => $charge->message ?? 'تعذّر إتمام الدفع بالبطاقة.',
                ]);
            }

            $digits = preg_replace('/\D+/', '', (string) $request->validated('card_number')) ?? '';
            $lastFour = strlen($digits) >= 4 ? substr($digits, -4) : $digits;
            $cardReference = 'Visa ****'.$lastFour;
            $paymentStatus = PaymentStatus::Paid;
            $paymentTransactionId = $charge->transactionId;
            $orderNumber = $pendingOrderNumber;
        } else {
            $orderNumber = Order::generateOrderNumber();
        }

        try {
            $order = DB::transaction(function () use ($request, $customer, $validatedItems, $subtotal, $discountCode, $discountAmount, $deliveryFee, $totalAmount, $fulfillmentType, $branchId, $status, $paymentMethod, $requiresTransferProof, $proofPath, $cardReference, $paymentStatus, $paymentTransactionId, $orderNumber): Order {
                $order = Order::query()->create([
                    'order_number' => $orderNumber,
                    'customer_id' => $customer->id,
                    'created_by_id' => null,
                    'branch_id' => $branchId,
                    'fulfillment_type' => $fulfillmentType,
                    'payment_method' => $paymentMethod['key'],
                    'payment_method_label' => $paymentMethod['label'],
                    'payment_account' => $paymentMethod['account_number'],
                    'payment_sender_number' => $requiresTransferProof ? $request->validated('payment_sender_number') : null,
                    'payment_reference' => $requiresTransferProof
                        ? $request->validated('payment_reference')
                        : $cardReference,
                    'payment_proof' => $proofPath,
                    'payment_status' => $paymentStatus,
                    'payment_transaction_id' => $paymentTransactionId,
                    'status' => $status,
                    'subtotal' => $subtotal,
                    'discount_code_id' => $discountCode?->id,
                    'discount_code' => $discountCode?->code,
                    'discount_amount' => $discountAmount,
                    'delivery_fee' => $deliveryFee,
                    'total_amount' => $totalAmount,
                    'order_notes' => $request->validated('order_notes'),
                ]);

                foreach ($validatedItems as $item) {
                    $order->items()->create([
                        'product_id' => $item['product']->id,
                        'size_id' => $item['size_id'] ?? null,
                        'size_label' => $item['size_label'] ?? null,
                        'addons' => $item['addons'] ?? [],
                        'notes' => $item['notes'] ?? null,
                        'quantity_or_weight' => (string) $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'total_price' => $item['total_price'],
                    ]);
                }

                app(StockService::class)->decrementForOrder(
                    collect($validatedItems)->map(fn (array $item): array => [
                        'product' => $item['product'],
                        'quantity' => $item['quantity'],
                    ])->all(),
                );

                $discountCode?->incrementUsage();

                return $order;
            });
        } catch (Throwable $exception) {
            if (is_string($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }

            throw $exception;
        }

        $this->cart->clear();
        $this->discountCodes->clear();
        $this->checkoutPreferences->clear();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "تم إنشاء الطلب {$order->order_number} بنجاح.",
        ]);

        return redirect()->route('customer.orders.index');
    }
}
