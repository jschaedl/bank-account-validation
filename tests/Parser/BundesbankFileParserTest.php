<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests\Parser;

use BankAccount\Validation\Bank;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\BankData;
use BankAccount\Validation\ChangeIndicator;
use BankAccount\Validation\Exception\ParseException;
use BankAccount\Validation\Office;
use BankAccount\Validation\Parser\BundesbankFileParser;
use BankAccount\Validation\Tests\Support\RecordLine;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BundesbankFileParser::class)]
#[CoversClass(ParseException::class)]
#[UsesClass(Bank::class)]
#[UsesClass(BankCode::class)]
#[UsesClass(BankData::class)]
#[UsesClass(Office::class)]
final class BundesbankFileParserTest extends TestCase
{
    private const FIXTURES = __DIR__.'/../Fixtures';

    public function test_it_parses_a_blz2_file(): void
    {
        $data = (new BundesbankFileParser())->parseFile(self::FIXTURES.'/BLZ2_2026120700001FMARKDEFF.TXT');

        self::assertSame('BLZ2_2026120700001FMARKDEFF.TXT', $data->source);
        self::assertSame('2026-12-07', $data->validFrom?->format('Y-m-d'));
        self::assertNull($data->validUntil);
        self::assertCount(4, $data);

        $bank = $data->find(BankCode::fromString('12030000'));
        self::assertNotNull($bank);
        self::assertSame('00', $bank->checkDigitMethod);
        self::assertSame('000000', $bank->ibanRule);
        self::assertSame('Testbank Nord', $bank->mainOffice->name);
        self::assertSame('TESTDEBBXXX', $bank->mainOffice->bic);
        self::assertFalse($bank->mainOffice->markedForDeletion);

        $main = $bank->mainOffice;
        self::assertSame('Testbank Berlin', $main->shortName);
        self::assertSame('10115', $main->postalCode);
        self::assertSame('Berlin', $main->city);
        self::assertSame('12345', $main->pan);
        self::assertSame(1, $main->recordNumber);
        self::assertSame(ChangeIndicator::Unchanged, $main->changeIndicator);
        self::assertNull($main->successorBankCode);

        self::assertCount(2, $bank->branches);
        [$potsdam, $ruegen] = $bank->branches;
        self::assertSame('Potsdam', $potsdam->city);
        self::assertNull($potsdam->bic);
        self::assertNull($potsdam->pan);
        self::assertSame('Bergen auf Rügen', $ruegen->city, 'ISO 8859-1 text is converted to UTF-8');
        self::assertSame(ChangeIndicator::Deleted, $ruegen->changeIndicator);
        self::assertTrue($ruegen->markedForDeletion);
        self::assertSame('45060000', $ruegen->successorBankCode?->value);

        $munich = $data->find(BankCode::fromString('45060000'));
        self::assertNotNull($munich);
        self::assertSame('Prüfbank Süd', $munich->mainOffice->name);
        self::assertSame('E4', $munich->checkDigitMethod);
        self::assertSame('004201', $munich->ibanRule);
        self::assertSame(ChangeIndicator::Modified, $munich->mainOffice->changeIndicator);

        $old = $data->find(BankCode::fromString('70080000'));
        self::assertNotNull($old);
        self::assertSame('ALTBDEKK', $old->mainOffice->bic, '8 character BICs are kept as they are');
        self::assertTrue($old->mainOffice->markedForDeletion);

        $clearing = $data->find(BankCode::fromString('80090000'));
        self::assertNotNull($clearing);
        self::assertNull($clearing->mainOffice->bic);
        self::assertSame('04109', $clearing->mainOffice->postalCode);
        self::assertSame(ChangeIndicator::Added, $clearing->mainOffice->changeIndicator);
    }

    public function test_it_parses_a_blz_file_without_iban_rules(): void
    {
        $data = (new BundesbankFileParser())->parseFile(self::FIXTURES.'/BLZ_2026120700001FMARKDEFF.TXT');

        self::assertCount(4, $data);

        foreach ($data->all() as $bank) {
            self::assertNull($bank->ibanRule);
        }
    }

    public function test_given_dates_take_precedence_over_the_file_name(): void
    {
        $data = (new BundesbankFileParser())->parseFile(
            self::FIXTURES.'/BLZ2_2026120700001FMARKDEFF.TXT',
            new \DateTimeImmutable('2026-12-01'),
            new \DateTimeImmutable('2027-03-07'),
        );

        self::assertSame('2026-12-01', $data->validFrom?->format('Y-m-d'));
        self::assertSame('2027-03-07', $data->validUntil?->format('Y-m-d'));
    }

    public function test_it_ignores_line_endings_and_empty_lines(): void
    {
        $data = (new BundesbankFileParser())->parseLines([RecordLine::create().PHP_EOL, '', RecordLine::create(['bank_code' => '45060000'])."\r\n"], 'test');

        self::assertCount(2, $data);
    }

    public function test_it_throws_for_a_missing_file(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('does not exist or is not readable');

        (new BundesbankFileParser())->parseFile(self::FIXTURES.'/missing.txt');
    }

    public function test_it_throws_for_a_file_without_records(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('"empty" contains no records.');

        (new BundesbankFileParser())->parseLines(['', "\r\n"], 'empty');
    }

    /**
     * @param list<string> $lines
     */
    #[DataProvider('invalidFiles')]
    public function test_it_rejects_invalid_files(array $lines, string $message): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage($message);

        (new BundesbankFileParser())->parseLines($lines, 'test');
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function invalidFiles(): iterable
    {
        yield 'line too short' => [[substr(RecordLine::create(), 0, 167)], 'Line 1: expected 168 or 174 characters, got 167.'];
        yield 'line too long' => [[RecordLine::create().'X'], 'Line 1: expected 168 or 174 characters, got 169.'];
        yield 'mixed variants' => [[RecordLine::create(), RecordLine::create(['feature' => '2'], true)], 'Line 2: expected 168 characters like the first line, got 174.'];
        yield 'bank code' => [[RecordLine::create(['bank_code' => '1203000A'])], 'Line 1: invalid bank code "1203000A".'];
        yield 'feature' => [[RecordLine::create(['feature' => '3'])], 'Line 1: invalid feature "3".'];
        yield 'postal code' => [[RecordLine::create(['postal_code' => '1011'])], 'Line 1: invalid postal code "1011 ".'];
        yield 'PAN' => [[RecordLine::create(['pan' => '12A45'])], 'Line 1: invalid PAN "12A45".'];
        yield 'BIC' => [[RecordLine::create(['bic' => 'TEST'])], 'Line 1: invalid BIC "TEST".'];
        yield 'lowercase BIC' => [[RecordLine::create(['bic' => 'testdebbxxx'])], 'Line 1: invalid BIC "testdebbxxx".'];
        yield 'check-digit method' => [[RecordLine::create(['method' => 'F1'])], 'Line 1: invalid check-digit method "F1".'];
        yield 'record number' => [[RecordLine::create(['record_number' => '00001'])], 'Line 1: invalid record number "00001 ".'];
        yield 'change indicator' => [[RecordLine::create(['change' => 'X'])], 'Line 1: invalid change indicator "X".'];
        yield 'deletion flag' => [[RecordLine::create(['deletion' => '2'])], 'Line 1: invalid deletion flag "2".'];
        yield 'successor bank code' => [[RecordLine::create(['successor' => '4506000'])], 'Line 1: invalid successor bank code "4506000 ".'];
        yield 'IBAN rule' => [[RecordLine::create(['iban_rule' => '0042'], true)], 'Line 1: invalid IBAN rule "0042  ".'];
        yield 'two main offices' => [[RecordLine::create(), RecordLine::create()], 'Line 2: bank code 12030000 has more than one main office record.'];
        yield 'different methods' => [[RecordLine::create(), RecordLine::create(['feature' => '2', 'method' => '01'])], 'Line 2: check-digit method "01" differs from "00" in earlier records of bank code 12030000.'];
        yield 'different IBAN rules' => [[RecordLine::create([], true), RecordLine::create(['feature' => '2', 'iban_rule' => '004201'], true)], 'Line 2: IBAN rule "004201" differs from "000000" in earlier records of bank code 12030000.'];
        yield 'no main office' => [[RecordLine::create(['feature' => '2'])], 'Bank code 12030000 has no main office record.'];
    }

    #[DataProvider('fileNames')]
    public function test_it_reads_the_start_of_validity_from_bundesbank_file_names(string $fileName, ?string $expected): void
    {
        self::assertSame($expected, BundesbankFileParser::validFromFileName($fileName)?->format('Y-m-d'));
    }

    /**
     * @return iterable<string, array{string, ?string}>
     */
    public static function fileNames(): iterable
    {
        yield 'BLZ2 file' => ['BLZ2_2026120700001FMARKDEFF.TXT', '2026-12-07'];
        yield 'BLZ file with path' => ['/data/BLZ_2026090700001FMARKDEFF.TXT', '2026-09-07'];
        yield 'lowercase' => ['blz2_20260608.txt', '2026-06-08'];
        yield 'public download' => ['blz-aktuell-txt-data.txt', null];
        yield 'impossible date' => ['BLZ_2026134000001FMARKDEFF.TXT', null];
    }
}
