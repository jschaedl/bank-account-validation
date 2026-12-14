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
use BankAccount\Validation\CheckDigit\Method\Method13;
use BankAccount\Validation\CheckDigit\Method\Method17;
use BankAccount\Validation\CheckDigit\Method\Method21;
use BankAccount\Validation\CheckDigit\Method\Method26;
use BankAccount\Validation\CheckDigit\Method\MethodA6;
use BankAccount\Validation\Exception\UnsupportedCheckDigitMethodException;

/**
 * The Bundesbank check-digit methods, by their two-character code.
 *
 * Source: Deutsche Bundesbank, "Prüfzifferberechnungsmethoden zur Prüfung von Kontonummern auf ihre Richtigkeit"
 * (Stand: Juni 2018). Weights are listed from right to left, as in the Bundesbank document.
 */
final class CheckDigitMethods
{
    /** @var array<string, CheckDigitMethod> */
    private array $methods = [];

    public function get(string $code): CheckDigitMethod
    {
        return $this->methods[$code] ??= self::create($code) ?? throw UnsupportedCheckDigitMethodException::forCode($code);
    }

    public function has(string $code): bool
    {
        return null !== ($this->methods[$code] ?? self::create($code));
    }

    /**
     * @return list<string>
     */
    public static function supportedCodes(): array
    {
        return [
            '00', '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '13', '16', '17', '18', '19',
            '20', '21', '22', '26', '28', '30', '32', '33', '34', '38', '40', '42', '43', '44', '46', '47', '48',
            '49', '59', '60', '67', '78', '92', '94', '95', '99', 'A2', 'A6', 'C9',
        ];
    }

    private static function create(string $code): ?CheckDigitMethod
    {
        return match ($code) {
            '00' => self::method00(),
            '01' => new Modulus10([3, 7, 1]),
            '02' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 2], RemainderOne::Invalid),
            '03' => new Modulus10([2, 1]),
            '04' => self::method04(),
            '05' => new Modulus10([7, 3, 1]),
            '06' => self::method06(),
            '07' => self::method07(),
            '08' => new Exempt(static fn (AccountNumber $number): bool => $number->toInt() < 60000, self::method00()),
            '09' => new NoCheck(),
            '10' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10]),
            '11' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10], RemainderOne::CheckDigitNine),
            '13' => new Method13(),
            '16' => new Modulus11([2, 3, 4, 5, 6, 7], RemainderOne::RepeatedDigitOrCheckDigitZero),
            '17' => new Method17(),
            '18' => new Modulus10([3, 9, 7, 1]),
            '19' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 1]),
            '20' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 3]),
            '21' => new Method21(),
            '22' => new Modulus10([3, 1], ProductTransform::UnitDigit),
            '26' => new Method26(),
            '28' => new Modulus11([2, 3, 4, 5, 6, 7, 8], from: 1, to: 7, checkDigitPosition: 8),
            // Left to right 2, 0, 0, 0, 0, 1, 2, 1, 2 on positions 1 to 9.
            '30' => new Modulus10([2, 1, 2, 1, 0, 0, 0, 0, 2]),
            '32' => new Modulus11([2, 3, 4, 5, 6, 7], from: 4),
            '33' => new Modulus11([2, 3, 4, 5, 6], from: 5),
            '34' => new Modulus11([2, 4, 8, 5, 10, 9, 7], from: 1, to: 7, checkDigitPosition: 8),
            '38' => new Modulus11([2, 4, 8, 5, 10, 9], from: 4),
            '40' => new Modulus11([2, 4, 8, 5, 10, 9, 7, 3, 6]),
            '42' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9], from: 2),
            '43' => new Modulus10([1, 2, 3, 4, 5, 6, 7, 8, 9]),
            '44' => new Modulus11([2, 4, 8, 5, 10], from: 5),
            '46' => new Modulus11([2, 3, 4, 5, 6], from: 3, to: 7, checkDigitPosition: 8),
            '47' => new Modulus11([2, 3, 4, 5, 6], from: 4, to: 8, checkDigitPosition: 9),
            '48' => new Modulus11([2, 3, 4, 5, 6, 7], from: 3, to: 8, checkDigitPosition: 9),
            '49' => new Variants(self::method00(), new Modulus10([3, 7, 1])),
            // Account numbers with fewer than 9 digits are not checked.
            '59' => new Exempt(static fn (AccountNumber $number): bool => $number->significantLength() < 9, self::method00()),
            '60' => new Modulus10([2, 1], ProductTransform::CrossSum, from: 3),
            '67' => new Modulus10([2, 1], ProductTransform::CrossSum, from: 1, to: 7, checkDigitPosition: 8),
            // 8-digit account numbers contain no check digit.
            '78' => new Exempt(static fn (AccountNumber $number): bool => 8 === $number->significantLength(), self::method00()),
            '92' => new Modulus10([3, 7, 1], from: 4),
            '94' => new Modulus10([1, 2], ProductTransform::CrossSum),
            '95' => Exempt::ranges([
                [1, 1999999],
                [9000000, 25999999],
                [396000000, 499999999],
                [700000000, 799999999],
                [910000000, 989999999],
            ], self::method06()),
            '99' => Exempt::ranges([[396000000, 499999999]], self::method06()),
            'A2' => new Variants(self::method00(), self::method04()),
            'A6' => new MethodA6(),
            'C9' => new Variants(self::method00(), self::method07()),
            default => null,
        };
    }

    private static function method00(): Modulus10
    {
        return new Modulus10([2, 1], ProductTransform::CrossSum);
    }

    private static function method04(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7], RemainderOne::Invalid);
    }

    private static function method06(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7]);
    }

    private static function method07(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10], RemainderOne::Invalid);
    }
}
