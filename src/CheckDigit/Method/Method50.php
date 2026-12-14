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
 * Method 50: like method 06 on the base number in positions 1 to 6, check digit in position 7. Positions 8 to 10 are a
 * sub-number that is sometimes left out when it is "000", so a failed check is repeated with the account number
 * shifted three positions to the left, if positions 1 to 3 are 0.
 */
final class Method50 implements CheckDigitMethod
{
    private readonly Modulus11 $modulus11;

    public function __construct()
    {
        $this->modulus11 = new Modulus11([2, 3, 4, 5, 6, 7], from: 1, to: 6, checkDigitPosition: 7);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $result = $this->modulus11->check($accountNumber, $bankCode);

        if (CheckResult::Invalid === $result && '000' === $accountNumber->digits(1, 3)) {
            return $this->modulus11->check($accountNumber->shiftedLeft(3), $bankCode);
        }

        return $result;
    }
}
