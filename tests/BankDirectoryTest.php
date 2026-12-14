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

use BankAccount\Validation\Bank;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\BankData;
use BankAccount\Validation\BankDirectory;
use BankAccount\Validation\Exception\InvalidBankCodeException;
use BankAccount\Validation\Exception\ParseException;
use BankAccount\Validation\Exception\UnknownBankCodeException;
use BankAccount\Validation\Loader\BankDataLoaderInterface;
use BankAccount\Validation\Loader\BundesbankFileLoader;
use BankAccount\Validation\Office;
use BankAccount\Validation\Parser\BundesbankFileParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BankDirectory::class)]
#[CoversClass(UnknownBankCodeException::class)]
#[UsesClass(Bank::class)]
#[UsesClass(BankCode::class)]
#[UsesClass(BankData::class)]
#[UsesClass(BundesbankFileLoader::class)]
#[UsesClass(BundesbankFileParser::class)]
#[UsesClass(InvalidBankCodeException::class)]
#[UsesClass(Office::class)]
#[UsesClass(ParseException::class)]
final class BankDirectoryTest extends TestCase
{
    private BankDirectory $directory;

    protected function setUp(): void
    {
        $this->directory = new BankDirectory(new BundesbankFileLoader(__DIR__.'/Fixtures/BLZ2_2026120700001FMARKDEFF.TXT'));
    }

    public function test_it_finds_banks(): void
    {
        self::assertSame('Testbank Nord', $this->directory->find('12030000')?->mainOffice->name);
        self::assertSame('Testbank Nord', $this->directory->find('120 300 00')?->mainOffice->name);
        self::assertSame('Testbank Nord', $this->directory->find(BankCode::fromString('12030000'))?->mainOffice->name);
        self::assertNull($this->directory->find('99999999'));
    }

    public function test_it_gets_banks(): void
    {
        self::assertSame('Prüfbank Süd', $this->directory->get('45060000')->mainOffice->name);
    }

    public function test_get_throws_for_unknown_bank_codes(): void
    {
        $this->expectException(UnknownBankCodeException::class);
        $this->expectExceptionMessage('The bank code 99999999 is unknown.');

        $this->directory->get('99999999');
    }

    public function test_find_throws_for_invalid_bank_codes(): void
    {
        $this->expectException(InvalidBankCodeException::class);

        $this->directory->find('1203');
    }

    public function test_it_checks_whether_bank_codes_exist(): void
    {
        self::assertTrue($this->directory->has('12030000'));
        self::assertFalse($this->directory->has('99999999'));
        self::assertFalse($this->directory->has('not a bank code'));
    }

    public function test_it_finds_banks_by_bic(): void
    {
        $bankCodes = static fn (array $banks): array => array_map(static fn (Bank $bank): string => $bank->bankCode->value, $banks);

        self::assertSame(['12030000'], $bankCodes($this->directory->findByBic('TESTDEBBXXX')));
        self::assertSame(['12030000'], $bankCodes($this->directory->findByBic('testdebb')), '8 characters and lowercase');
        self::assertSame(['70080000'], $bankCodes($this->directory->findByBic('ALTBDEKKXXX')), 'matches 8 character BICs in the data');
        self::assertSame([], $this->directory->findByBic('NONEDEFFXXX'));
    }

    public function test_it_loads_the_data_only_once(): void
    {
        $loader = new class implements BankDataLoaderInterface {
            public int $calls = 0;

            public function load(): BankData
            {
                ++$this->calls;

                return new BankData([], 'test');
            }
        };

        $directory = new BankDirectory($loader);
        $directory->find('12030000');
        $directory->has('45060000');
        $directory->data();

        self::assertSame(1, $loader->calls);
    }
}
