<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DeliveryOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryProfileController extends Controller
{
    private const DEFAULT_RANGE_DAYS = 30;

    /**
     * The signed-in driver sees only how many orders they delivered today, never any money figures.
     */
    public function show(Request $request, DeliveryOrderService $deliveryOrders): Response
    {
        /** @var User $driver */
        $driver = $request->user();

        return Inertia::render('Delivery/Profile', [
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
            ],
            'isOwnerView' => false,
            'today' => [
                'count' => $deliveryOrders->deliveredTodayCount($driver),
            ],
        ]);
    }

    /**
     * The full log with earnings for a driver, opened by staff who settle accounts with the driver.
     */
    public function showDriver(Request $request, User $driver, DeliveryOrderService $deliveryOrders): Response
    {
        abort_unless($driver->hasRole(UserRole::Delivery), 404);

        return $this->render($request, $driver, $deliveryOrders, isOwnerView: true);
    }

    private function render(Request $request, User $driver, DeliveryOrderService $deliveryOrders, bool $isOwnerView): Response
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : today();
        $from = isset($validated['from'])
            ? Carbon::parse($validated['from'])
            : $to->copy()->subDays(self::DEFAULT_RANGE_DAYS - 1);

        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return Inertia::render('Delivery/Profile', [
            'driver' => [
                'id' => $driver->id,
                'name' => $driver->name,
                'phone' => $driver->phone,
                'username' => $driver->username,
            ],
            'isOwnerView' => $isOwnerView,
            ...$deliveryOrders->profileFor($driver, $from, $to),
        ]);
    }
}
