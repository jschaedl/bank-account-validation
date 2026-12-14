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
 * One release of the Bundesbank bank code file.
 *
 * @phpstan-import-type BankRecordData from Bank
 *
 * @phpstan-type BankDataArray array{
 *     source: string,
 *     valid_from: ?string,
 *     valid_until: ?string,
 *     banks: array<array-key, BankRecordData>,
 * }
 */
final class BankData implements \Countable
{
    private const DATE_FORMAT = 'Y-m-d';

    /**
     * Banks keyed by bank code. PHP turns numeric string keys into integers, hence array-key.
     *
     * @var array<array-key, Bank>
     */
    private readonly array $banks;

    /**
     * @param iterable<Bank> $banks
     */
    public function __construct(
        iterable $banks,
        /** Where the data comes from, e.g. the name of the Bundesbank file. */
        public readonly string $source,
        public readonly ?\DateTimeImmutable $validFrom = null,
        public readonly ?\DateTimeImmutable $validUntil = null,
    ) {
        $indexed = [];

        foreach ($banks as $bank) {
            if (isset($indexed[$bank->bankCode->value])) {
                throw new \InvalidArgumentException(sprintf('Bank code "%s" occurs more than once.', $bank->bankCode->value));
            }

            $indexed[$bank->bankCode->value] = $bank;
        }

        $this->banks = $indexed;
    }

    public function find(BankCode $bankCode): ?Bank
    {
        return $this->banks[$bankCode->value] ?? null;
    }

    /**
     * @return list<Bank>
     */
    public function all(): array
    {
        return array_values($this->banks);
    }

    public function count(): int
    {
        return \count($this->banks);
    }

    /**
     * @return BankDataArray
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'valid_from' => $this->validFrom?->format(self::DATE_FORMAT),
            'valid_until' => $this->validUntil?->format(self::DATE_FORMAT),
            'banks' => array_map(static fn (Bank $bank): array => $bank->toArray(), $this->banks),
        ];
    }

    /**
     * @param BankDataArray $data
     */
    public static function fromArray(array $data): self
    {
        $banks = [];

        foreach ($data['banks'] as $bankCode => $bank) {
            $banks[] = Bank::fromArray((string) $bankCode, $bank);
        }

        return new self($banks, $data['source'], self::date($data['valid_from']), self::date($data['valid_until']));
    }

    private static function date(?string $value): ?\DateTimeImmutable
    {
        if (null === $value) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!'.self::DATE_FORMAT, $value);

        if (false === $date) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a valid date in the format YYYY-MM-DD.', $value));
        }

        return $date;
    }
}
