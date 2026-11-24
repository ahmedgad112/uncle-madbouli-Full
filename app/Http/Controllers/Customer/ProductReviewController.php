<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Requests\Customer\StoreProductReviewRequest;
use App\Models\Order;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class ProductReviewController extends Controller
{
    public function store(StoreProductReviewRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();

        ProductReview::query()->create([
            'customer_id' => $request->user('customer')->id,
            'product_id' => $validated['product_id'],
            'order_id' => $order->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        Cache::forget(StorefrontController::HOME_TESTIMONIALS_CACHE_KEY);
        Cache::forget('storefront.menu.catalog');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'شكراً لك! تم حفظ تقييمك بنجاح.',
        ]);

        return redirect()->route('customer.orders.show', $order);
    }
}
