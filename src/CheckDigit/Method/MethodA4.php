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
use BankAccount\Validation\CheckDigit\ModulusN;
use BankAccount\Validation\CheckDigit\Variants;

/**
 * Method A4: account numbers with 99 in positions 3 and 4 are checked with variant 3 and then 4, all others with
 * variants 1, 2 and then 4.
 *
 * 1: like method 06 with the weights 2 to 7 on positions 4 to 9. 2: the same with modulus 7. 3: like method 06 with
 * the weights 2 to 6 on positions 5 to 9. 4: method 93.
 */
final class MethodA4 implements CheckDigitMethod
{
    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        $variants = '99' === $accountNumber->digits(3, 4)
            ? new Variants(new Modulus11([2, 3, 4, 5, 6], from: 5), new Method93())
            : new Variants(new Modulus11([2, 3, 4, 5, 6, 7], from: 4), new ModulusN(7, [2, 3, 4, 5, 6, 7], 4), new Method93());

        return $variants->check($accountNumber, $bankCode);
    }
}
