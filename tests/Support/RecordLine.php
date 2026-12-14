<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests\Support;

/**
 * Builds synthetic records in the fixed-width format of the Bundesbank bank code file.
 * Text values are given in UTF-8 and written in ISO 8859-1, like the real file.
 */
final class RecordLine
{
    private const FIELDS = [
        'bank_code' => 8,
        'feature' => 1,
        'name' => 58,
        'postal_code' => 5,
        'city' => 35,
        'short_name' => 27,
        'pan' => 5,
        'bic' => 11,
        'method' => 2,
        'record_number' => 6,
        'change' => 1,
        'deletion' => 1,
        'successor' => 8,
        'iban_rule' => 6,
    ];

    private const DEFAULTS = [
        'bank_code' => '12030000',
        'feature' => '1',
        'name' => 'Testbank Nord',
        'postal_code' => '10115',
        'city' => 'Berlin',
        'short_name' => 'Testbank Berlin',
        'pan' => '',
        'bic' => 'TESTDEBBXXX',
        'method' => '00',
        'record_number' => '000001',
        'change' => 'U',
        'deletion' => '0',
        'successor' => '00000000',
        'iban_rule' => '000000',
    ];

    /**
     * @param array<string, string> $values
     */
    public static function create(array $values = [], bool $withIbanRule = false): string
    {
        $values += self::DEFAULTS;
        $line = '';

        foreach (self::FIELDS as $field => $length) {
            if ('iban_rule' === $field && !$withIbanRule) {
                break;
            }

            $value = self::toLatin1($values[$field]);
            $line .= substr(str_pad($value, $length), 0, $length);
        }

        return $line;
    }

    private static function toLatin1(string $value): string
    {
        return (string) preg_replace_callback(
            '/[\xC2\xC3][\x80-\xBF]/',
            static fn (array $match): string => \chr(((\ord($match[0][0]) & 0x03) << 6) | (\ord($match[0][1]) & 0x3F)),
            $value,
        );
    }
}
