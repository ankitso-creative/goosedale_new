<?php

namespace App\Services;

use App\Models\LegacyCustomer;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class CustomerPasswordService
{
    public function reset(array $data): void
    {
        $status = Password::broker('legacy-customers')->reset($data, function (LegacyCustomer $customer, string $password): void {
            $customer->password = $password;
            $customer->saveOrFail();
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }
    }
}
