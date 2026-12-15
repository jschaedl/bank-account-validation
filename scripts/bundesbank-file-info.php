<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/*
 * Summarizes a Bundesbank bank code file, or compares two summaries. Used by the "Bundesbank file" workflow, which
 * records the summary of the current public file in .github/bundesbank-file.json and opens a pull request when it
 * changes.
 *
 *   php scripts/bundesbank-file-info.php summary <download page HTML> <bank code file>   prints the summary as JSON
 *   php scripts/bundesbank-file-info.php compare <old summary JSON> <new summary JSON>  prints the changes as Markdown
 */

use BankAccount\Validation\Bank;
use BankAccount\Validation\CheckDigit\CheckDigitMethods;
use BankAccount\Validation\Parser\BundesbankFileParser;

require \dirname(__DIR__).'/vendor/autoload.php';

/**
 * @return array{validFrom: string, validUntil: string}
 */
function validity(string $pageHtml): array
{
    // The download page states the validity of the current file, e.g. "gültig vom 07.12.2026 bis 07.03.2027".
    if (1 !== preg_match('/gültig vom (\d{2})\.(\d{2})\.(\d{4}) bis (\d{2})\.(\d{2})\.(\d{4})/u', $pageHtml, $match)) {
        throw new RuntimeException('The validity period was not found on the Bundesbank download page.');
    }

    return [
        'validFrom' => \sprintf('%s-%s-%s', $match[3], $match[2], $match[1]),
        'validUntil' => \sprintf('%s-%s-%s', $match[6], $match[5], $match[4]),
    ];
}

/**
 * @return array<string, mixed>
 */
function summary(string $pageFile, string $bankCodeFile): array
{
    $page = file_get_contents($pageFile);
    $hash = hash_file('sha256', $bankCodeFile);

    if (false === $page || false === $hash) {
        throw new RuntimeException('The input files could not be read.');
    }

    $validity = validity($page);
    $data = (new BundesbankFileParser())->parseFile(
        $bankCodeFile,
        new DateTimeImmutable($validity['validFrom']),
        new DateTimeImmutable($validity['validUntil']),
    );

    $records = 0;
    $changes = ['A' => 0, 'D' => 0, 'M' => 0, 'U' => 0];
    $methods = [];

    foreach ($data->all() as $bank) {
        $methods[$bank->checkDigitMethod] = true;

        foreach (offices($bank) as $office) {
            ++$records;
            ++$changes[$office->changeIndicator->value];
        }
    }

    $methods = array_map(strval(...), array_keys($methods));
    sort($methods);

    return [
        ...$validity,
        'sha256' => $hash,
        'records' => $records,
        'bankCodes' => \count($data),
        'changes' => [
            'added' => $changes['A'],
            'deleted' => $changes['D'],
            'modified' => $changes['M'],
            'unchanged' => $changes['U'],
        ],
        'checkDigitMethods' => $methods,
        'unsupportedCheckDigitMethods' => array_values(array_diff($methods, CheckDigitMethods::supportedCodes())),
    ];
}

/**
 * @return list<BankAccount\Validation\Office>
 */
function offices(Bank $bank): array
{
    return [$bank->mainOffice, ...$bank->branches];
}

/**
 * @return array<string, mixed>
 */
function readSummary(string $file): array
{
    $json = file_get_contents($file);
    $summary = false === $json ? null : json_decode($json, true);

    if (!is_array($summary)) {
        throw new RuntimeException(\sprintf('"%s" is not a summary.', $file));
    }

    $result = [];

    foreach ($summary as $key => $value) {
        $result[(string) $key] = $value;
    }

    return $result;
}

/**
 * @param array<string, mixed> $old
 * @param array<string, mixed> $new
 */
function compare(array $old, array $new): string
{
    $list = static fn (mixed $value): array => is_array($value) ? array_map(static fn (mixed $item): string => is_scalar($item) ? (string) $item : '', $value) : [];
    $number = static fn (mixed $value): string => is_int($value) ? number_format($value, 0, '.', ',') : '?';
    $text = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '?';
    /** @var array<string, mixed> $changes */
    $changes = is_array($new['changes'] ?? null) ? $new['changes'] : [];

    $oldMethods = $list($old['checkDigitMethods'] ?? null);
    $newMethods = $list($new['checkDigitMethods'] ?? null);
    $added = array_values(array_diff($newMethods, $oldMethods));
    $removed = array_values(array_diff($oldMethods, $newMethods));
    // E.g. " (+E5, −B1)", so that a method that is replaced by another one is visible even if the count stays the same.
    $methodChanges = [...array_map(static fn (string $method): string => '+'.$method, $added), ...array_map(static fn (string $method): string => '−'.$method, $removed)];
    $methodChanges = [] === $methodChanges ? '' : ' ('.implode(', ', $methodChanges).')';

    $lines = [
        \sprintf('The Bundesbank published a new bank code file, valid from %s to %s.', $text($new['validFrom'] ?? null), $text($new['validUntil'] ?? null)),
        '',
        '| | Previous file | New file |',
        '|---|---|---|',
        \sprintf('| Valid from | %s | %s |', $text($old['validFrom'] ?? null), $text($new['validFrom'] ?? null)),
        \sprintf('| Records | %s | %s |', $number($old['records'] ?? null), $number($new['records'] ?? null)),
        \sprintf('| Bank codes | %s | %s |', $number($old['bankCodes'] ?? null), $number($new['bankCodes'] ?? null)),
        \sprintf('| Check-digit methods in use | %s | %s |', \count($oldMethods), \count($newMethods).$methodChanges),
        '',
        \sprintf(
            'Records in the new file by change indicator: %s added, %s marked for deletion, %s modified, %s unchanged.',
            $number($changes['added'] ?? null),
            $number($changes['deleted'] ?? null),
            $number($changes['modified'] ?? null),
            $number($changes['unchanged'] ?? null),
        ),
        '',
    ];

    $unsupported = $list($new['unsupportedCheckDigitMethods'] ?? null);

    $lines[] = [] === $added ? 'No check-digit method is used for the first time.' : 'Check-digit methods used for the first time: '.implode(', ', $added).'.';
    $lines[] = [] === $removed ? 'No check-digit method is no longer used.' : 'Check-digit methods no longer used: '.implode(', ', $removed).'.';
    $lines[] = [] === $unsupported
        ? 'All check-digit methods in use are supported.'
        : '**Not supported yet: '.implode(', ', $unsupported).'.** Account numbers of these banks get the violation `UnsupportedCheckDigitMethod`.';

    return implode("\n", $lines)."\n";
}

$arguments = array_map(
    static fn (mixed $argument): string => is_scalar($argument) ? (string) $argument : '',
    array_slice(is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [], 1),
);

try {
    $output = match ([$arguments[0] ?? null, \count($arguments)]) {
        ['summary', 3] => json_encode(summary($arguments[1], $arguments[2]), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR)."\n",
        ['compare', 3] => compare(readSummary($arguments[1]), readSummary($arguments[2])),
        default => throw new InvalidArgumentException("Usage:\n  bundesbank-file-info.php summary <page.html> <blz.txt>\n  bundesbank-file-info.php compare <old.json> <new.json>"),
    };
} catch (Exception $exception) {
    fwrite(\STDERR, $exception->getMessage()."\n");
    exit(1);
}

echo $output;
