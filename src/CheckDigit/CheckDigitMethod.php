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
 * A Bundesbank check-digit method ("Prüfzifferberechnungsmethode").
 */
interface CheckDigitMethod
{
    /**
     * Some methods depend on the bank code as well, so it is passed to every method.
     */
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult;
}
