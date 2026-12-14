<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation;

enum Violation: string
{
    /** The bank code does not consist of 8 digits. */
    case InvalidBankCode = 'invalid_bank_code';

    /** The bank code is not in the Bundesbank data. */
    case UnknownBankCode = 'unknown_bank_code';

    /** The account number does not consist of 1 to 10 digits, or is 0. */
    case InvalidAccountNumber = 'invalid_account_number';

    /** The bank uses a check-digit method this library does not implement yet. */
    case UnsupportedCheckDigitMethod = 'unsupported_check_digit_method';

    /** The check digit of the account number is wrong for the bank's check-digit method. */
    case InvalidCheckDigit = 'invalid_check_digit';
}
