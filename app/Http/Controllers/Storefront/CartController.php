<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show(): Response
    {
        return Inertia::render('Storefront/Cart', [
            'cart' => $this->cart->summary(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_available', true)],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'size_id' => ['nullable', 'string', 'max:50'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer', Rule::exists('addons', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->cart->add(
            (int) $validated['product_id'],
            (float) $validated['quantity'],
            $validated['size_id'] ?? null,
            $validated['addon_ids'] ?? [],
            $validated['notes'] ?? '',
        );

        return $this->cartMutationResponse($request, 'تمت إضافة المنتج إلى السلة.', withCheckoutAction: true);
    }

    public function storeOffer(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'offer_id' => [
                'required',
                'integer',
                Rule::exists('offers', 'id')->where('is_active', true),
            ],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $this->cart->addOffer(
            (int) $validated['offer_id'],
            (int) ($validated['quantity'] ?? 1),
        );

        return $this->cartMutationResponse($request, 'تمت إضافة العرض إلى السلة.', withCheckoutAction: true);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'line_key' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $lineKey = $validated['line_key']
            ?? (isset($validated['product_id']) ? (string) $validated['product_id'] : null);

        if ($lineKey === null || $lineKey === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'تعذر تحديد عنصر السلة.',
                ], 422);
            }

            return back()->withErrors([
                'line_key' => 'تعذر تحديد عنصر السلة.',
            ]);
        }

        $this->cart->update($lineKey, (float) $validated['quantity']);

        return $this->cartMutationResponse($request, 'تم تحديث السلة.');
    }

    public function updateOffer(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'offer_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $this->cart->updateOffer(
            (int) $validated['offer_id'],
            (int) $validated['quantity'],
        );

        return $this->cartMutationResponse($request, 'تم تحديث السلة.');
    }

    public function destroy(Request $request, string $lineKey): RedirectResponse|JsonResponse
    {
        $this->cart->remove($lineKey);

        return $this->cartMutationResponse($request, 'تم حذف المنتج من السلة.');
    }

    public function destroyOffer(Request $request, Offer $offer): RedirectResponse|JsonResponse
    {
        $this->cart->removeOffer($offer->id);

        return $this->cartMutationResponse($request, 'تم حذف العرض من السلة.');
    }

    private function cartMutationResponse(
        Request $request,
        string $message,
        bool $withCheckoutAction = false,
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'cart' => $this->cart->summary(),
                'message' => $message,
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $message,
            'withCheckoutAction' => $withCheckoutAction,
        ]);

        return back();
    }
}
