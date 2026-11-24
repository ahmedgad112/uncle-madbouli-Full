<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\CartService;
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

    public function store(Request $request): RedirectResponse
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

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تمت إضافة المنتج إلى السلة.',
        ]);

        return back();
    }

    public function storeOffer(Request $request): RedirectResponse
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

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تمت إضافة العرض إلى السلة.',
        ]);

        return back();
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'line_key' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0'],
        ]);

        $lineKey = $validated['line_key']
            ?? (isset($validated['product_id']) ? (string) $validated['product_id'] : null);

        if ($lineKey === null || $lineKey === '') {
            return back()->withErrors([
                'line_key' => 'تعذر تحديد عنصر السلة.',
            ]);
        }

        $this->cart->update($lineKey, (float) $validated['quantity']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث السلة.',
        ]);

        return back();
    }

    public function updateOffer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'offer_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $this->cart->updateOffer(
            (int) $validated['offer_id'],
            (int) $validated['quantity'],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث السلة.',
        ]);

        return back();
    }

    public function destroy(string $lineKey): RedirectResponse
    {
        $this->cart->remove($lineKey);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف المنتج من السلة.',
        ]);

        return back();
    }

    public function destroyOffer(Offer $offer): RedirectResponse
    {
        $this->cart->removeOffer($offer->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف العرض من السلة.',
        ]);

        return back();
    }
}
