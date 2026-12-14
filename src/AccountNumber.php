<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation;

use BankAccount\Validation\Exception\InvalidAccountNumberException;

/**
 * A German account number (Kontonummer), padded with leading zeros to 10 digits.
 *
 * The Bundesbank numbers the positions from 1 (left) to 10 (right) after padding.
 * Spaces are removed, so print formats like "12 3456 78" are accepted as well.
 */
final class AccountNumber implements \Stringable
{
    public const LENGTH = 10;

    /**
     * @param string $value exactly 10 digits
     */
    private function __construct(
        public readonly string $value,
    ) {
    }

    /**
     * @throws InvalidAccountNumberException
     */
    public static function fromString(string $value): self
    {
        $normalized = str_replace(' ', '', trim($value));

        if (1 !== preg_match('/^\d{1,10}$/', $normalized) || '' === ltrim($normalized, '0')) {
            throw InvalidAccountNumberException::forValue($value);
        }

        return new self(str_pad($normalized, self::LENGTH, '0', STR_PAD_LEFT));
    }

    /**
     * Returns the digit at the given position (1 = leftmost, 10 = rightmost).
     */
    public function digit(int $position): int
    {
        if ($position < 1 || $position > self::LENGTH) {
            throw new \OutOfRangeException(sprintf('Position %d is outside of 1 to %d.', $position, self::LENGTH));
        }

        return (int) $this->value[$position - 1];
    }

    /**
     * Returns the digits from position $from to position $to as a string.
     */
    public function digits(int $from, int $to): string
    {
        return substr($this->value, $from - 1, $to - $from + 1);
    }

    /**
     * Returns the account number without leading zeros as an integer.
     */
    public function toInt(): int
    {
        return (int) $this->value;
    }

    /**
     * Returns the number of digits without leading zeros.
     */
    public function significantLength(): int
    {
        return \strlen(ltrim($this->value, '0'));
    }

    /**
     * Returns the account number shifted to the left by the given number of positions, filled with zeros on the right.
     * The leftmost digits are dropped.
     */
    public function shiftedLeft(int $positions): self
    {
        return new self(substr($this->value, $positions).str_repeat('0', $positions));
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
