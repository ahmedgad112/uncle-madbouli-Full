<?php

namespace App\Auth;

use App\Models\Customer;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class CustomerUserProvider extends EloquentUserProvider
{
    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        $phone = $credentials['phone'] ?? null;

        if (! is_string($phone) || $phone === '') {
            return null;
        }

        return Customer::findByPrimaryPhone($phone);
    }
}
