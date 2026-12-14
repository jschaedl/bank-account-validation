<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Parser;

use BankAccount\Validation\Bank;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\BankData;
use BankAccount\Validation\ChangeIndicator;
use BankAccount\Validation\Exception\ParseException;
use BankAccount\Validation\Office;

/**
 * Parses the fixed-width TXT version of the Deutsche Bundesbank bank code file (Bankleitzahlendatei).
 *
 * Two variants exist: the "BLZ" file with 168 characters per line, and the "BLZ2" file, which adds
 * the IBAN rule as a 6 character field (174 characters per line). The file is encoded in ISO 8859-1;
 * text fields are converted to UTF-8.
 *
 * If no validity start is given, it is taken from Bundesbank file names like "BLZ2_2026120700001FMARKDEFF.TXT".
 */
final class BundesbankFileParser
{
    private const LENGTH_WITHOUT_IBAN_RULE = 168;
    private const LENGTH_WITH_IBAN_RULE = 174;

    /**
     * Field positions as [offset, length], 0-based.
     */
    private const BANK_CODE = [0, 8];
    private const FEATURE = [8, 1];
    private const NAME = [9, 58];
    private const POSTAL_CODE = [67, 5];
    private const CITY = [72, 35];
    private const SHORT_NAME = [107, 27];
    private const PAN = [134, 5];
    private const BIC = [139, 11];
    private const CHECK_DIGIT_METHOD = [150, 2];
    private const RECORD_NUMBER = [152, 6];
    private const CHANGE_INDICATOR = [158, 1];
    private const MARKED_FOR_DELETION = [159, 1];
    private const SUCCESSOR_BANK_CODE = [160, 8];
    private const IBAN_RULE = [168, 6];

    private const FEATURE_MAIN_OFFICE = '1';
    private const FEATURE_BRANCH = '2';
    private const NO_SUCCESSOR = '00000000';

    /**
     * @throws ParseException
     */
    public function parseFile(string $filename, ?\DateTimeImmutable $validFrom = null, ?\DateTimeImmutable $validUntil = null): BankData
    {
        if (!is_file($filename) || !is_readable($filename)) {
            throw ParseException::forFile(sprintf('The file "%s" does not exist or is not readable.', $filename));
        }

        $lines = file($filename, FILE_IGNORE_NEW_LINES);

        if (false === $lines) {
            throw ParseException::forFile(sprintf('The file "%s" could not be read.', $filename));
        }

        return $this->parseLines($lines, basename($filename), $validFrom ?? self::validFromFileName($filename), $validUntil);
    }

    /**
     * Returns the start of validity encoded in Bundesbank file names like "BLZ2_2026120700001FMARKDEFF.TXT", if any.
     */
    public static function validFromFileName(string $filename): ?\DateTimeImmutable
    {
        if (1 !== preg_match('/^BLZ2?_(\d{8})/i', basename($filename), $matches)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Ymd', $matches[1]);

        return false !== $date && $date->format('Ymd') === $matches[1] ? $date : null;
    }

    /**
     * @param iterable<string> $lines lines of the file, ISO 8859-1 encoded, with or without line endings
     *
     * @throws ParseException
     */
    public function parseLines(iterable $lines, string $source, ?\DateTimeImmutable $validFrom = null, ?\DateTimeImmutable $validUntil = null): BankData
    {
        /** @var array<string, array{method: string, ibanRule: ?string, mainOffice: ?Office, branches: list<Office>}> $groups */
        $groups = [];
        $expectedLength = null;
        $lineNumber = 0;

        foreach ($lines as $line) {
            ++$lineNumber;
            $line = rtrim($line, "\r\n");

            if ('' === $line) {
                continue;
            }

            $length = \strlen($line);

            if (self::LENGTH_WITHOUT_IBAN_RULE !== $length && self::LENGTH_WITH_IBAN_RULE !== $length) {
                throw ParseException::atLine($lineNumber, sprintf('expected %d or %d characters, got %d.', self::LENGTH_WITHOUT_IBAN_RULE, self::LENGTH_WITH_IBAN_RULE, $length));
            }

            $expectedLength ??= $length;

            if ($expectedLength !== $length) {
                throw ParseException::atLine($lineNumber, sprintf('expected %d characters like the first line, got %d.', $expectedLength, $length));
            }

            $bankCode = $this->match($line, self::BANK_CODE, '/^\d{8}$/', 'bank code', $lineNumber);
            $feature = $this->match($line, self::FEATURE, '/^[12]$/', 'feature', $lineNumber);
            $method = $this->match($line, self::CHECK_DIGIT_METHOD, '/^[0-9A-E]\d$/', 'check-digit method', $lineNumber);
            $ibanRule = self::LENGTH_WITH_IBAN_RULE === $length
                ? $this->match($line, self::IBAN_RULE, '/^\d{6}$/', 'IBAN rule', $lineNumber)
                : null;

            $office = $this->office($line, $lineNumber);

            if (!isset($groups[$bankCode])) {
                $groups[$bankCode] = ['method' => $method, 'ibanRule' => $ibanRule, 'mainOffice' => null, 'branches' => []];
            } elseif ($groups[$bankCode]['method'] !== $method) {
                throw ParseException::atLine($lineNumber, sprintf('check-digit method "%s" differs from "%s" in earlier records of bank code %s.', $method, $groups[$bankCode]['method'], $bankCode));
            } elseif ($groups[$bankCode]['ibanRule'] !== $ibanRule) {
                throw ParseException::atLine($lineNumber, sprintf('IBAN rule "%s" differs from "%s" in earlier records of bank code %s.', $ibanRule, $groups[$bankCode]['ibanRule'], $bankCode));
            }

            if (self::FEATURE_MAIN_OFFICE === $feature) {
                if (null !== $groups[$bankCode]['mainOffice']) {
                    throw ParseException::atLine($lineNumber, sprintf('bank code %s has more than one main office record.', $bankCode));
                }

                $groups[$bankCode]['mainOffice'] = $office;
            } else {
                \assert(self::FEATURE_BRANCH === $feature);
                $groups[$bankCode]['branches'][] = $office;
            }
        }

        if ([] === $groups) {
            throw ParseException::forFile(sprintf('"%s" contains no records.', $source));
        }

        $banks = [];

        foreach ($groups as $bankCode => $group) {
            if (null === $group['mainOffice']) {
                throw ParseException::forFile(sprintf('Bank code %s has no main office record.', $bankCode));
            }

            $banks[] = new Bank(BankCode::fromString((string) $bankCode), $group['method'], $group['ibanRule'], $group['mainOffice'], $group['branches']);
        }

        return new BankData($banks, $source, $validFrom, $validUntil);
    }

    private function office(string $line, int $lineNumber): Office
    {
        $pan = $this->field($line, self::PAN);
        $bic = $this->field($line, self::BIC);
        $successor = $this->match($line, self::SUCCESSOR_BANK_CODE, '/^\d{8}$/', 'successor bank code', $lineNumber);

        if ('' !== $pan && 1 !== preg_match('/^\d{5}$/', $pan)) {
            throw ParseException::atLine($lineNumber, sprintf('invalid PAN "%s".', $pan));
        }

        if ('' !== $bic && 1 !== preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic)) {
            throw ParseException::atLine($lineNumber, sprintf('invalid BIC "%s".', $bic));
        }

        return new Office(
            $this->text($line, self::NAME),
            $this->text($line, self::SHORT_NAME),
            $this->match($line, self::POSTAL_CODE, '/^\d{5}$/', 'postal code', $lineNumber),
            $this->text($line, self::CITY),
            '' === $pan ? null : $pan,
            '' === $bic ? null : $bic,
            (int) $this->match($line, self::RECORD_NUMBER, '/^\d{6}$/', 'record number', $lineNumber),
            ChangeIndicator::from($this->match($line, self::CHANGE_INDICATOR, '/^[ADUM]$/', 'change indicator', $lineNumber)),
            '1' === $this->match($line, self::MARKED_FOR_DELETION, '/^[01]$/', 'deletion flag', $lineNumber),
            self::NO_SUCCESSOR === $successor ? null : BankCode::fromString($successor),
        );
    }

    /**
     * @param array{int, int} $position
     */
    private function field(string $line, array $position): string
    {
        return trim(substr($line, $position[0], $position[1]));
    }

    /**
     * Returns a text field converted from ISO 8859-1 to UTF-8.
     *
     * @param array{int, int} $position
     */
    private function text(string $line, array $position): string
    {
        return (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn (array $match): string => \chr(0xC0 | (\ord($match[0]) >> 6)).\chr(0x80 | (\ord($match[0]) & 0x3F)),
            $this->field($line, $position),
        );
    }

    /**
     * @param array{int, int}  $position
     * @param non-empty-string $pattern
     */
    private function match(string $line, array $position, string $pattern, string $label, int $lineNumber): string
    {
        $value = substr($line, $position[0], $position[1]);

        if (1 !== preg_match($pattern, $value)) {
            throw ParseException::atLine($lineNumber, sprintf('invalid %s "%s".', $label, $value));
        }

        return $value;
    }
}
