<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests\Loader;

use BankAccount\Validation\Bank;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\BankData;
use BankAccount\Validation\Exception\InvalidBankDataException;
use BankAccount\Validation\Loader\BundesbankFileLoader;
use BankAccount\Validation\Loader\PhpBankDataLoader;
use BankAccount\Validation\Office;
use BankAccount\Validation\Parser\BundesbankFileParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpBankDataLoader::class)]
#[CoversClass(BundesbankFileLoader::class)]
#[UsesClass(Bank::class)]
#[UsesClass(BankCode::class)]
#[UsesClass(BankData::class)]
#[UsesClass(BundesbankFileParser::class)]
#[UsesClass(Office::class)]
final class PhpBankDataLoaderTest extends TestCase
{
    private const FIXTURE = __DIR__.'/../Fixtures/BLZ2_2026120700001FMARKDEFF.TXT';

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->files);
    }

    public function test_it_loads_data_written_as_php(): void
    {
        $expected = (new BundesbankFileLoader(self::FIXTURE))->load();
        $filename = $this->write('<?php return '.var_export($expected->toArray(), true).';');

        self::assertEquals($expected, (new PhpBankDataLoader($filename))->load());
    }

    public function test_it_loads_each_file_only_once(): void
    {
        $filename = $this->write('<?php return '.var_export((new BundesbankFileLoader(self::FIXTURE))->load()->toArray(), true).';');

        self::assertSame((new PhpBankDataLoader($filename))->load(), (new PhpBankDataLoader($filename))->load());
    }

    public function test_it_throws_for_a_missing_file(): void
    {
        $this->expectException(InvalidBankDataException::class);
        $this->expectExceptionMessage('does not exist or is not readable');

        (new PhpBankDataLoader(__DIR__.'/missing.php'))->load();
    }

    public function test_it_throws_for_a_file_without_bank_data(): void
    {
        $filename = $this->write("<?php return ['foo' => 'bar'];");

        $this->expectException(InvalidBankDataException::class);
        $this->expectExceptionMessage('does not return bank data');

        (new PhpBankDataLoader($filename))->load();
    }

    public function test_the_bundesbank_file_loader_parses_only_once(): void
    {
        $loader = new BundesbankFileLoader(self::FIXTURE);

        self::assertSame($loader->load(), $loader->load());
        self::assertSame('2026-12-07', $loader->load()->validFrom?->format('Y-m-d'));
    }

    private function write(string $content): string
    {
        $filename = tempnam(sys_get_temp_dir(), 'bank-data-');
        self::assertIsString($filename);
        file_put_contents($filename, $content);

        return $this->files[] = $filename;
    }
}
