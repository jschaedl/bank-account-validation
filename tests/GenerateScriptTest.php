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

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class GenerateScriptTest extends TestCase
{
    private const SCRIPT = __DIR__.'/../bin/bank-data-generate';
    private const FIXTURE = __DIR__.'/Fixtures/BLZ2_2026120700001FMARKDEFF.TXT';

    public function test_it_generates_php_data(): void
    {
        [$exitCode, $output, $errors] = self::runScript(['--valid-until=2027-03-07', self::FIXTURE]);

        self::assertSame(0, $exitCode, $errors);
        self::assertSame('', $errors);
        self::assertStringStartsWith("<?php\n\n// Generated from BLZ2_2026120700001FMARKDEFF.TXT by bin/bank-data-generate. Do not edit.", $output);

        $data = eval('?>'.$output);
        self::assertIsArray($data);
        self::assertSame('2026-12-07', $data['valid_from']);
        self::assertSame('2027-03-07', $data['valid_until']);
        self::assertIsArray($data['banks']);
        self::assertCount(4, $data['banks']);
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidArguments')]
    public function test_it_fails_with_a_message(array $arguments, string $message): void
    {
        [$exitCode, $output, $errors] = self::runScript($arguments);

        self::assertSame(1, $exitCode);
        self::assertSame('', $output);
        self::assertStringContainsString($message, $errors);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function invalidArguments(): iterable
    {
        yield 'no file' => [[], 'Usage: bank-data-generate'];
        yield 'two files' => [[self::FIXTURE, self::FIXTURE], 'Usage: bank-data-generate'];
        yield 'unknown option' => [['--foo', self::FIXTURE], 'Usage: bank-data-generate'];
        yield 'invalid date' => [['--valid-from=2026-13-01', self::FIXTURE], '--valid-from must be a date in the format YYYY-MM-DD, got "2026-13-01".'];
        yield 'end before start' => [['--valid-until=2026-12-01', self::FIXTURE], '--valid-until must be after --valid-from.'];
        yield 'missing file' => [[__DIR__.'/missing.txt'], 'does not exist or is not readable'];
    }

    /**
     * @param list<string> $arguments
     *
     * @return array{int, string, string}
     */
    private static function runScript(array $arguments): array
    {
        $process = proc_open([\PHP_BINARY, self::SCRIPT, ...$arguments], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);

        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output, $errors];
    }
}
