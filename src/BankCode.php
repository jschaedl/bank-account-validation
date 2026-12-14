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

use BankAccount\Validation\Exception\InvalidBankCodeException;

/**
 * A German bank code (Bankleitzahl, BLZ).
 *
 * Spaces are removed, so the print format "100 100 10" is accepted as well.
 */
final class BankCode implements \Stringable
{
    private function __construct(
        public readonly string $value,
    ) {
    }

    /**
     * @throws InvalidBankCodeException
     */
    public static function fromString(string $value): self
    {
        $normalized = str_replace(' ', '', trim($value));

        if (1 !== preg_match('/^\d{8}$/', $normalized)) {
            throw InvalidBankCodeException::forValue($value);
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
