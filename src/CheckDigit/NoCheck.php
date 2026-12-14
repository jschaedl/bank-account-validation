<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\BankCode;

/**
 * Method 09: "Keine Prüfzifferberechnung" (no check digit calculation).
 */
final class NoCheck implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        return CheckResult::NotCheckable;
    }
}
