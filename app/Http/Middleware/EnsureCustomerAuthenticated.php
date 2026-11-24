<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAuthenticated
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user('customer') === null) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'يجب تسجيل الدخول أو إنشاء حساب لإتمام الطلب.',
            ]);

            return redirect()->guest(route('customer.login'));
        }

        return $next($request);
    }
}
