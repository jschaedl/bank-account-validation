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
 * One record of the Bundesbank bank code file: the main office of a bank code or one of its branches.
 *
 * @phpstan-type OfficeData array{
 *     name: string,
 *     short_name: string,
 *     postal_code: string,
 *     city: string,
 *     pan: ?string,
 *     bic: ?string,
 *     record_number: int,
 *     change_indicator: string,
 *     marked_for_deletion: bool,
 *     successor_bank_code: ?string,
 * }
 */
final class Office
{
    public function __construct(
        public readonly string $name,
        public readonly string $shortName,
        public readonly string $postalCode,
        public readonly string $city,
        /** Primary Institution Number (PAN) for card payments, if any. */
        public readonly ?string $pan,
        public readonly ?string $bic,
        /** Record number in the Bundesbank file (field 10), stable across releases. */
        public readonly int $recordNumber,
        public readonly ChangeIndicator $changeIndicator,
        /** Whether the Bundesbank announced the deletion of this record (field 12). */
        public readonly bool $markedForDeletion,
        /** Bank code to use instead once the record is deleted (field 13), if any. */
        public readonly ?BankCode $successorBankCode,
    ) {
    }

    /**
     * @return OfficeData
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'short_name' => $this->shortName,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'pan' => $this->pan,
            'bic' => $this->bic,
            'record_number' => $this->recordNumber,
            'change_indicator' => $this->changeIndicator->value,
            'marked_for_deletion' => $this->markedForDeletion,
            'successor_bank_code' => $this->successorBankCode?->value,
        ];
    }

    /**
     * @param OfficeData $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['name'],
            $data['short_name'],
            $data['postal_code'],
            $data['city'],
            $data['pan'],
            $data['bic'],
            $data['record_number'],
            ChangeIndicator::from($data['change_indicator']),
            $data['marked_for_deletion'],
            null === $data['successor_bank_code'] ? null : BankCode::fromString($data['successor_bank_code']),
        );
    }
}
