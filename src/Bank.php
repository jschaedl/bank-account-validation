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

/**
 * All records of one bank code: the main office (feature 1) and its branches (feature 2).
 *
 * @phpstan-import-type OfficeData from Office
 *
 * @phpstan-type BankRecordData array{
 *     check_digit_method: string,
 *     iban_rule: ?string,
 *     main_office: OfficeData,
 *     branches: list<OfficeData>,
 * }
 */
final class Bank
{
    /**
     * @param list<Office> $branches
     */
    public function __construct(
        public readonly BankCode $bankCode,
        /** Check-digit method code, e.g. "00" or "E4" (field 9). */
        public readonly string $checkDigitMethod,
        /**
         * IBAN rule (4 digits rule number, 2 digits version), e.g. "000000" or "004201".
         * Only the BLZ2 files contain this field, so it is null for data from other files.
         */
        public readonly ?string $ibanRule,
        public readonly Office $mainOffice,
        public readonly array $branches = [],
    ) {
    }

    public function name(): string
    {
        return $this->mainOffice->name;
    }

    public function bic(): ?string
    {
        return $this->mainOffice->bic;
    }

    public function isMarkedForDeletion(): bool
    {
        return $this->mainOffice->markedForDeletion;
    }

    /**
     * @return BankRecordData
     */
    public function toArray(): array
    {
        return [
            'check_digit_method' => $this->checkDigitMethod,
            'iban_rule' => $this->ibanRule,
            'main_office' => $this->mainOffice->toArray(),
            'branches' => array_map(static fn (Office $branch): array => $branch->toArray(), $this->branches),
        ];
    }

    /**
     * @param BankRecordData $data
     */
    public static function fromArray(string $bankCode, array $data): self
    {
        return new self(
            BankCode::fromString($bankCode),
            $data['check_digit_method'],
            $data['iban_rule'],
            Office::fromArray($data['main_office']),
            array_map(Office::fromArray(...), $data['branches']),
        );
    }
}
