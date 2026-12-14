<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit\Method;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\CheckDigit\CheckDigitMethod;
use BankAccount\Validation\CheckDigit\CheckResult;
use BankAccount\Validation\CheckDigit\Modulus11;

/**
 * Method 26: if positions 1 and 2 are 0, the account number is shifted two positions to the left. Then like method 06
 * with the weights 2, 3, 4, 5, 6, 7, 2 on positions 1 to 7, check digit in position 8; positions 9 and 10 are a
 * sub-account number.
 */
final class Method26 implements CheckDigitMethod
{
    private readonly Modulus11 $modulus11;

    public function __construct()
    {
        $this->modulus11 = new Modulus11([2, 3, 4, 5, 6, 7, 2], from: 1, to: 7, checkDigitPosition: 8);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if ('00' === $accountNumber->digits(1, 2)) {
            $accountNumber = $accountNumber->shiftedLeft(2);
        }

        return $this->modulus11->check($accountNumber, $bankCode);
    }
}
