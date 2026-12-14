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
use BankAccount\Validation\ChangeIndicator;
use BankAccount\Validation\Office;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BankData::class)]
#[CoversClass(Bank::class)]
#[CoversClass(Office::class)]
#[UsesClass(BankCode::class)]
final class BankDataTest extends TestCase
{
    public function test_it_finds_banks_by_bank_code(): void
    {
        $data = new BankData([self::bank('12030000'), self::bank('45060000')], 'test');

        self::assertCount(2, $data);
        self::assertSame('45060000', $data->find(BankCode::fromString('45060000'))?->bankCode->value);
        self::assertNull($data->find(BankCode::fromString('99999999')));
        self::assertSame(['12030000', '45060000'], array_map(static fn (Bank $bank): string => $bank->bankCode->value, $data->all()));
    }

    public function test_it_rejects_duplicate_bank_codes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Bank code "12030000" occurs more than once.');

        new BankData([self::bank('12030000'), self::bank('12030000')], 'test');
    }

    public function test_it_converts_to_an_array_and_back(): void
    {
        $branch = new Office('Testbank Nord', 'Testbank Rügen', '18528', 'Bergen auf Rügen', null, null, 3, ChangeIndicator::Deleted, true, BankCode::fromString('45060000'));
        $data = new BankData(
            [new Bank(BankCode::fromString('12030000'), 'E4', '004201', self::office(), [$branch]), self::bank('45060000')],
            'BLZ2_2026120700001FMARKDEFF.TXT',
            new \DateTimeImmutable('2026-12-07'),
            new \DateTimeImmutable('2027-03-07'),
        );

        $array = $data->toArray();

        self::assertSame('2026-12-07', $array['valid_from']);
        self::assertSame('2027-03-07', $array['valid_until']);
        self::assertEquals($data, BankData::fromArray($array));
        self::assertSame($array, BankData::fromArray($array)->toArray());
    }

    public function test_it_rejects_invalid_dates(): void
    {
        $array = (new BankData([self::bank('12030000')], 'test'))->toArray();
        $array['valid_from'] = '07.12.2026';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"07.12.2026" is not a valid date in the format YYYY-MM-DD.');

        BankData::fromArray($array);
    }

    private static function bank(string $bankCode): Bank
    {
        return new Bank(BankCode::fromString($bankCode), '00', null, self::office());
    }

    private static function office(): Office
    {
        return new Office('Testbank Nord', 'Testbank Berlin', '10115', 'Berlin', '12345', 'TESTDEBBXXX', 1, ChangeIndicator::Unchanged, false, null);
    }
}
