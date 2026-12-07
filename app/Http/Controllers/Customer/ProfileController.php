<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateProfileRequest;
use App\Models\Governorate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $customer = $request->user('customer');

        return Inertia::render('Customer/Profile', [
            'customer' => [
                ...$customer->only(['id', 'name', 'phone', 'email', 'address', 'google_id']),
                'governorate_id' => $customer->governorate_id,
                'area_id' => $customer->area_id,
            ],
            'governorates' => Governorate::toOptions(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $customer = $request->user('customer');
        $customer->decryptNow();

        $customer->update($request->safe()->only(['name', 'phone', 'email', 'address', 'governorate_id', 'area_id']));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث بياناتك بنجاح.',
        ]);

        return redirect()->intended(route('customer.profile'));
    }
}
