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
 * Methods 52 and 53: the account number is checked as the account number of the former ESER system, which is built
 * from the bank code and the account number. The weights 2, 4, 8, 5, 10, 9, 7, 3, 6, 1, 2, 4 are applied from right to
 * left; the check digit is valid if the weighted sum including the check digit leaves the remainder 10 when divided by
 * 11. (This is the same as the document's description: the check digit is the multiple of its weight that, added to
 * the remainder of the other products, gives the remainder 10.).
 *
 * 10-digit account numbers starting with 9 are checked with method 20 instead. Other account numbers must have
 * exactly 8 digits (method 52) or 9 digits (method 53); the document defines the methods only for these lengths, and
 * in a shorter number the positions of the check digit would only be padding zeros.
 */
final class EserMethod implements CheckDigitMethod
{
    private const WEIGHTS = [2, 4, 8, 5, 10, 9, 7, 3, 6, 1, 2, 4];

    private function __construct(
        private readonly int $accountNumberLength,
    ) {
    }

    /**
     * Method 52 for 8-digit account numbers "XPXXXXXX" (P = check digit): the ESER account number is positions 5 to 8
     * of the bank code, the first digit of the account number, the check digit, and the last six digits of the
     * account number without leading zeros.
     */
    public static function method52(): self
    {
        return new self(8);
    }

    /**
     * Method 53 for 9-digit account numbers "XTPXXXXXX": like method 52, but the second digit of the account number (T)
     * replaces position 7 of the bank code.
     */
    public static function method53(): self
    {
        return new self(9);
    }

    public function check(AccountNumber $accountNumber, BankCode $bankCode): CheckResult
    {
        if (10 === $accountNumber->significantLength() && 9 === $accountNumber->digit(1)) {
            return (new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 3]))->check($accountNumber, $bankCode);
        }

        if ($accountNumber->significantLength() !== $this->accountNumberLength) {
            return CheckResult::Invalid;
        }

        $account = substr($accountNumber->value, -$this->accountNumberLength);
        $blz = $bankCode->value;

        if (8 === $this->accountNumberLength) {
            $prefix = substr($blz, 4, 4).$account[0];
            $checkDigit = $account[1];
            $tail = ltrim(substr($account, 2), '0');
        } else {
            $prefix = $blz[4].$blz[5].$account[1].$blz[7].$account[0];
            $checkDigit = $account[2];
            $tail = ltrim(substr($account, 3), '0');
        }

        $digits = str_split($prefix.$checkDigit.$tail);
        $sum = 0;

        foreach (array_reverse($digits) as $i => $digit) {
            $sum += (int) $digit * self::WEIGHTS[$i];
        }

        return CheckResult::fromBool(10 === $sum % 11);
    }
}
