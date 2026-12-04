<?php

namespace App\Services;

/**
 * The password given to a delivery account that the desktop created without typing one.
 *
 * Format: "mad" followed by 5 random digits, e.g. "mad48213". It is the shortest easy-to-type
 * value that satisfies the account rules (8+ characters, letters and numbers). It is shown to the
 * cashier once after saving; a new one is set by typing a password for the driver.
 */
class DriverDefaultPassword
{
    public const PREFIX = 'mad';

    public static function generate(): string
    {
        return self::PREFIX.random_int(10000, 99999);
    }
}
