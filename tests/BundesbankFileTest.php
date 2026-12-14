<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests;

use BankAccount\Validation\BankData;
use BankAccount\Validation\CheckDigit\CheckDigitMethods;
use BankAccount\Validation\Parser\BundesbankFileParser;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Checks a real Bundesbank file. The file is not part of this repository; run with
 * BUNDESBANK_FILE=path/to/blz.txt make tests.
 */
#[CoversNothing]
#[Group('bundesbank-file')]
final class BundesbankFileTest extends TestCase
{
    private static ?BankData $data = null;
    private static int $lines = 0;

    public static function setUpBeforeClass(): void
    {
        $filename = getenv('BUNDESBANK_FILE');

        if (false === $filename || '' === $filename) {
            return;
        }

        self::$lines = \count(array_filter((array) file($filename, FILE_IGNORE_NEW_LINES), static fn (string $line): bool => '' !== trim($line)));
        self::$data = (new BundesbankFileParser())->parseFile($filename);
    }

    protected function setUp(): void
    {
        if (null === self::$data) {
            self::markTestSkipped('Set BUNDESBANK_FILE to the path of a Bundesbank TXT file to run this test.');
        }
    }

    public function test_every_line_is_loaded(): void
    {
        $records = 0;

        foreach (self::data()->all() as $bank) {
            $records += 1 + \count($bank->branches);
        }

        self::assertSame(self::$lines, $records);
    }

    public function test_every_successor_bank_code_exists(): void
    {
        $missing = [];

        foreach (self::data()->all() as $bank) {
            foreach ([$bank->mainOffice, ...$bank->branches] as $office) {
                if (null !== $office->successorBankCode && null === self::data()->find($office->successorBankCode)) {
                    $missing[] = $bank->bankCode->value.' -> '.$office->successorBankCode->value;
                }
            }
        }

        self::assertSame([], $missing);
    }

    public function test_texts_are_valid_utf8(): void
    {
        foreach (self::data()->all() as $bank) {
            foreach ([$bank->mainOffice, ...$bank->branches] as $office) {
                self::assertTrue(mb_check_encoding($office->name.$office->shortName.$office->city, 'UTF-8'), $bank->bankCode->value);
            }
        }
    }

    public function test_every_check_digit_method_in_use_is_supported(): void
    {
        $unsupported = [];

        foreach (self::data()->all() as $bank) {
            if (!\in_array($bank->checkDigitMethod, CheckDigitMethods::supportedCodes(), true)) {
                $unsupported[$bank->checkDigitMethod] = ($unsupported[$bank->checkDigitMethod] ?? 0) + 1;
            }
        }

        ksort($unsupported);

        // Until milestone M2 is complete, report the missing methods instead of failing.
        if ([] !== $unsupported) {
            self::markTestIncomplete(sprintf(
                '%d methods in use are not supported yet (method: bank codes): %s',
                \count($unsupported),
                implode(', ', array_map(static fn (string $code, int $count): string => "{$code}: {$count}", array_keys($unsupported), $unsupported)),
            ));
        }

        $this->addToAssertionCount(1);
    }

    private static function data(): BankData
    {
        \assert(null !== self::$data);

        return self::$data;
    }
}
