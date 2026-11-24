<?php

namespace App\Http\Middleware;

use App\Services\ShopSettingService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureStorefrontOrderingAvailable
{
    public function __construct(private ShopSettingService $shopSettings) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shopSettings->isOrderingAvailable()) {
            return $next($request);
        }

        Inertia::flash('toast', [
            'type' => 'error',
            'message' => $this->shopSettings->orderingUnavailableMessage(),
        ]);

        if ($request->routeIs('checkout.*')) {
            return redirect()->route('home');
        }

        return back();
    }
}
