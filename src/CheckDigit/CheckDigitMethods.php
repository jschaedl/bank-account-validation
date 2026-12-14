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
use BankAccount\Validation\CheckDigit\Method\EserMethod;
use BankAccount\Validation\CheckDigit\Method\Method13;
use BankAccount\Validation\CheckDigit\Method\Method17;
use BankAccount\Validation\CheckDigit\Method\Method21;
use BankAccount\Validation\CheckDigit\Method\Method24;
use BankAccount\Validation\CheckDigit\Method\Method25;
use BankAccount\Validation\CheckDigit\Method\Method26;
use BankAccount\Validation\CheckDigit\Method\Method29;
use BankAccount\Validation\CheckDigit\Method\Method41;
use BankAccount\Validation\CheckDigit\Method\Method50;
use BankAccount\Validation\CheckDigit\Method\Method51;
use BankAccount\Validation\CheckDigit\Method\Method56;
use BankAccount\Validation\CheckDigit\Method\Method57;
use BankAccount\Validation\CheckDigit\Method\Method61;
use BankAccount\Validation\CheckDigit\Method\Method63;
use BankAccount\Validation\CheckDigit\Method\Method68;
use BankAccount\Validation\CheckDigit\Method\Method74;
use BankAccount\Validation\CheckDigit\Method\Method75;
use BankAccount\Validation\CheckDigit\Method\Method76;
use BankAccount\Validation\CheckDigit\Method\Method93;
use BankAccount\Validation\CheckDigit\Method\MethodA4;
use BankAccount\Validation\CheckDigit\Method\MethodA5;
use BankAccount\Validation\CheckDigit\Method\MethodA6;
use BankAccount\Validation\CheckDigit\Method\MethodB5;
use BankAccount\Validation\CheckDigit\Method\MethodC5;
use BankAccount\Validation\CheckDigit\Method\MethodD7;
use BankAccount\Validation\CheckDigit\Method\MethodE0;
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
            '20', '21', '22', '24', '25', '26', '27', '28', '29', '30', '31', '32', '33', '34', '38', '40', '41',
            '42', '43', '44', '46', '47', '48', '49', '50', '51', '52', '53', '56', '57', '59', '60', '61', '63',
            '64', '65', '67', '68', '71', '74', '75', '76', '78', '88', '91', '92', '93', '94', '95', '96', '98',
            '99', 'A2', 'A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'B1', 'B2', 'B3', 'B5', 'B6', 'B7', 'B8', 'C0', 'C2',
            'C5', 'C7', 'C8', 'C9', 'D0', 'D2', 'D6', 'D7', 'D8', 'E0', 'E3', 'E4',
        ];
    }

    private static function create(string $code): ?CheckDigitMethod
    {
        return match ($code) {
            '00' => self::method00(),
            '01' => self::method01(),
            '02' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 2], RemainderOne::Invalid),
            '03' => new Modulus10([2, 1]),
            '04' => self::method04(),
            '05' => new Modulus10([7, 3, 1]),
            '06' => self::method06(),
            '07' => self::method07(),
            '08' => new Exempt(static fn (AccountNumber $number): bool => $number->toInt() < 60000, self::method00()),
            '09' => new NoCheck(),
            '10' => self::method10(),
            '11' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10], RemainderOne::CheckDigitNine),
            '13' => new Method13(),
            '16' => new Modulus11([2, 3, 4, 5, 6, 7], RemainderOne::RepeatedDigitOrCheckDigitZero),
            '17' => new Method17(),
            '18' => new Modulus10([3, 9, 7, 1]),
            '19' => self::method19(),
            '20' => self::method20(),
            '21' => new Method21(),
            '22' => new Modulus10([3, 1], ProductTransform::UnitDigit),
            '24' => new Method24(),
            '25' => new Method25(),
            '26' => new Method26(),
            '27' => new Conditional(
                static fn (AccountNumber $number): bool => $number->toInt() <= 999999999,
                self::method00(),
                new Method29(),
            ),
            '28' => new Modulus11([2, 3, 4, 5, 6, 7, 8], from: 1, to: 7, checkDigitPosition: 8),
            // Left to right 2, 0, 0, 0, 0, 1, 2, 1, 2 on positions 1 to 9.
            '29' => new Method29(),
            '30' => new Modulus10([2, 1, 2, 1, 0, 0, 0, 0, 2]),
            '31' => new Modulus11Remainder([9, 8, 7, 6, 5, 4, 3, 2, 1]),
            '32' => self::method32(),
            '33' => new Modulus11([2, 3, 4, 5, 6], from: 5),
            '34' => new Modulus11([2, 4, 8, 5, 10, 9, 7], from: 1, to: 7, checkDigitPosition: 8),
            '38' => new Modulus11([2, 4, 8, 5, 10, 9], from: 4),
            '40' => new Modulus11([2, 4, 8, 5, 10, 9, 7, 3, 6]),
            '41' => new Method41(),
            '42' => new Modulus11([2, 3, 4, 5, 6, 7, 8, 9], from: 2),
            '43' => new Modulus10([1, 2, 3, 4, 5, 6, 7, 8, 9]),
            '44' => new Modulus11([2, 4, 8, 5, 10], from: 5),
            '46' => new Modulus11([2, 3, 4, 5, 6], from: 3, to: 7, checkDigitPosition: 8),
            '47' => new Modulus11([2, 3, 4, 5, 6], from: 4, to: 8, checkDigitPosition: 9),
            '48' => new Modulus11([2, 3, 4, 5, 6, 7], from: 3, to: 8, checkDigitPosition: 9),
            '49' => new Variants(self::method00(), self::method01()),
            '50' => new Method50(),
            '51' => new Method51(),
            '52' => EserMethod::method52(),
            '53' => EserMethod::method53(),
            // Account numbers with fewer than 9 digits are not checked.
            '56' => new Method56(),
            '57' => new Method57(),
            '59' => new Exempt(static fn (AccountNumber $number): bool => $number->significantLength() < 9, self::method00()),
            '60' => new Modulus10([2, 1], ProductTransform::CrossSum, from: 3),
            '61' => new Method61(),
            '63' => new Method63(),
            // Left to right 9, 10, 5, 8, 4, 2 on positions 1 to 6.
            '64' => new Modulus11([2, 4, 8, 5, 10, 9], from: 1, to: 6, checkDigitPosition: 7),
            '65' => new Method61(9),
            '67' => new Modulus10([2, 1], ProductTransform::CrossSum, from: 1, to: 7, checkDigitPosition: 8),
            // Left to right 6, 5, 4, 3, 2, 1 on positions 2 to 7.
            '68' => new Method68(),
            '71' => new Modulus11([1, 2, 3, 4, 5, 6], RemainderOne::CheckDigitOne, from: 2, to: 7),
            '74' => new Method74(),
            '75' => new Method75(),
            '76' => new Method76(),
            // 8-digit account numbers contain no check digit.
            '78' => new Exempt(static fn (AccountNumber $number): bool => 8 === $number->significantLength(), self::method00()),
            // Positions 3 to 9 if position 3 is a 9, otherwise positions 4 to 9.
            '88' => new Conditional(
                static fn (AccountNumber $number): bool => 9 === $number->digit(3),
                new Modulus11([2, 3, 4, 5, 6, 7, 8], from: 3),
                new Modulus11([2, 3, 4, 5, 6, 7], from: 4),
            ),
            // Four variants with the check digit in position 7; left to right the weights of variant 3 are 10, 9, 8, 7,
            // 6, 5, 0 (check digit), 4, 3, 2 on positions 1 to 10.
            '91' => new Variants(
                new Modulus11([2, 3, 4, 5, 6, 7], from: 1, to: 6, checkDigitPosition: 7),
                new Modulus11([7, 6, 5, 4, 3, 2], from: 1, to: 6, checkDigitPosition: 7),
                new Modulus11([2, 3, 4, 0, 5, 6, 7, 8, 9, 10], from: 1, to: 10, checkDigitPosition: 7),
                new Modulus11([2, 4, 8, 5, 10, 9], from: 1, to: 6, checkDigitPosition: 7),
            ),
            '92' => new Modulus10([3, 7, 1], from: 4),
            '93' => new Method93(),
            '94' => new Modulus10([1, 2], ProductTransform::CrossSum),
            '95' => self::method95(),
            '96' => new Variants(self::method19(), self::method00(), new Ranges([[1300000, 99399999]])),
            // Left to right 3, 7, 1, 3, 7, 1, 3 on positions 3 to 9; method 32 if that fails.
            '98' => new Variants(new Modulus10([3, 1, 7], from: 3), self::method32()),
            '99' => Exempt::ranges([[396000000, 499999999]], self::method06()),
            'A2' => new Variants(self::method00(), self::method04()),
            'A3' => new Variants(self::method00(), self::method10()),
            'A4' => new MethodA4(),
            'A5' => new MethodA5(),
            'A6' => new MethodA6(),
            'A7' => new Variants(self::method00(), new Modulus10([2, 1])),
            // Method 02 for a 0 to 7 in position 1, method 00 for an 8 or 9.
            // Like method 51 for a 9 in position 3; otherwise method 06 on positions 4 to 9, then method 00 on them.
            'A8' => new Conditional(
                static fn (AccountNumber $number): bool => 9 === $number->digit(3),
                Method51::exception(),
                new Variants(new Modulus11([2, 3, 4, 5, 6, 7], from: 4), new Modulus10([2, 1], ProductTransform::CrossSum, from: 4)),
            ),
            'B1' => new Variants(new Modulus10([7, 3, 1]), self::method01(), self::method00()),
            'B2' => new Conditional(
                static fn (AccountNumber $number): bool => $number->digit(1) <= 7,
                new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 2], RemainderOne::Invalid),
                self::method00(),
            ),
            // Method 32 for a 0 to 8 in position 1, method 06 for a 9.
            'B3' => new Conditional(
                static fn (AccountNumber $number): bool => 9 !== $number->digit(1),
                self::method32(),
                self::method06(),
            ),
            // Method 20 for a 1 to 9 in position 1 or 02691 to 02699 in positions 1 to 5, method 53 for all others.
            'B5' => new MethodB5(),
            'B6' => new Conditional(
                static fn (AccountNumber $number): bool => 0 !== $number->digit(1) || str_starts_with($number->value, '0269') && '0' !== $number->value[4],
                self::method20(),
                EserMethod::method53(),
            ),
            // Method 01 for the given ranges (no second variant), method 09 for all others.
            'B7' => new Conditional(
                static fn (AccountNumber $number): bool => (new Ranges([[1000000, 5999999], [700000000, 899999999]]))->contains($number),
                self::method01(),
                new NoCheck(),
            ),
            // Account numbers with exactly two leading zeros: method 52, then method 20. All others: method 20.
            'B8' => new Variants(self::method20(), new Method29(), new Ranges([[5100000000, 5999999999], [9010000000, 9109999999]])),
            'C0' => new Conditional(
                static fn (AccountNumber $number): bool => 8 === $number->significantLength(),
                new Variants(EserMethod::method52(), self::method20()),
                self::method20(),
            ),
            'C2' => new Variants(new Modulus10([3, 1], ProductTransform::UnitDigit), self::method00(), self::method04()),
            'C5' => new MethodC5(),
            'C7' => new Variants(new Method63(), self::method06()),
            'C8' => new Variants(self::method00(), self::method04(), self::method07()),
            'C9' => new Variants(self::method00(), self::method07()),
            // Account numbers 5700000000 to 5799999999 are not checked, all others with method 20.
            'D0' => new Exempt(static fn (AccountNumber $number): bool => 10 === $number->significantLength() && '57' === $number->digits(1, 2), self::method20()),
            'D2' => new Variants(self::method95(), self::method00(), new Method68()),
            'D6' => new Variants(self::method07(), new Modulus10([2, 1]), self::method00()),
            'D7' => new MethodD7(),
            // Method 00 for 10-digit account numbers; 0010000000 to 0099999999 are not checked, all others invalid.
            'D8' => new Conditional(
                static fn (AccountNumber $number): bool => 10 === $number->significantLength(),
                self::method00(),
                new Ranges([[10000000, 99999999]]),
            ),
            'E0' => new MethodE0(),
            'E3' => new Variants(self::method00(), new Method21()),
            'E4' => new Variants(new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 2], RemainderOne::Invalid), self::method00()),
            default => null,
        };
    }

    private static function method00(): Modulus10
    {
        return new Modulus10([2, 1], ProductTransform::CrossSum);
    }

    private static function method01(): Modulus10
    {
        return new Modulus10([3, 7, 1]);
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

    private static function method10(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 10]);
    }

    private static function method95(): Exempt
    {
        return Exempt::ranges([
            [1, 1999999],
            [9000000, 25999999],
            [396000000, 499999999],
            [700000000, 799999999],
            [910000000, 989999999],
        ], self::method06());
    }

    private static function method19(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 1]);
    }

    private static function method20(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7, 8, 9, 3]);
    }

    private static function method32(): Modulus11
    {
        return new Modulus11([2, 3, 4, 5, 6, 7], from: 4);
    }
}
