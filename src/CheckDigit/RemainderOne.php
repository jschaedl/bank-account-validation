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

/**
 * How a modulus 11 method handles a remainder of 1, which would give the two-digit check digit 10.
 */
enum RemainderOne
{
    /** The check digit is 0 (method 06 and most methods referring to it). */
    case CheckDigitZero;

    /** The account number cannot exist (method 02). */
    case Invalid;

    /** The check digit is 9 (method 11). */
    case CheckDigitNine;

    /** The tens digit of 10 is the check digit, i.e. 1 (method 71). */
    case CheckDigitOne;

    /**
     * The account number is correct if positions 9 and 10 hold the same digit (method 16). Otherwise the check digit
     * is 0, as in method 06 which method 16 refers to.
     */
    case RepeatedDigitOrCheckDigitZero;

    /** The account number is correct only if the check digit equals the digit before it (method 23). */
    case RepeatedDigit;
}
