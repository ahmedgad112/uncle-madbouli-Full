<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Card payment gateway driver
    |--------------------------------------------------------------------------
    |
    | fake          – local/demo gateway (FakePaymentGateway)
    | unconfigured  – always declines until a real provider is wired
    |
    | Bind your real provider to App\Services\PaymentGateway in
    | AppServiceProvider when the vendor API is ready.
    |
    */

    'driver' => env('PAYMENT_GATEWAY', env('APP_ENV') === 'production' ? 'unconfigured' : 'fake'),

    'currency' => env('PAYMENT_CURRENCY', 'EGP'),

];
