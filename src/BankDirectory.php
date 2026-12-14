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
use BankAccount\Validation\Exception\UnknownBankCodeException;
use BankAccount\Validation\Loader\BankDataLoaderInterface;

/**
 * Looks up banks by bank code or BIC. The data is loaded on first use.
 */
final class BankDirectory
{
    private ?BankData $data = null;

    public function __construct(
        private readonly BankDataLoaderInterface $loader,
    ) {
    }

    /**
     * @throws InvalidBankCodeException if the bank code is not formally valid
     */
    public function find(BankCode|string $bankCode): ?Bank
    {
        return $this->data()->find($this->bankCode($bankCode));
    }

    /**
     * @throws InvalidBankCodeException if the bank code is not formally valid
     * @throws UnknownBankCodeException if the bank code does not exist
     */
    public function get(BankCode|string $bankCode): Bank
    {
        $bankCode = $this->bankCode($bankCode);

        return $this->data()->find($bankCode) ?? throw UnknownBankCodeException::forBankCode($bankCode);
    }

    public function has(BankCode|string $bankCode): bool
    {
        try {
            return null !== $this->find($bankCode);
        } catch (InvalidBankCodeException) {
            return false;
        }
    }

    /**
     * Returns all banks whose main office or one of its branches has the given BIC.
     * BICs with 8 characters are treated like the same BIC with the branch code "XXX".
     *
     * @return list<Bank>
     */
    public function findByBic(string $bic): array
    {
        $bic = self::normalizeBic($bic);

        return array_values(array_filter(
            $this->data()->all(),
            static function (Bank $bank) use ($bic): bool {
                foreach ([$bank->mainOffice, ...$bank->branches] as $office) {
                    if (null !== $office->bic && self::normalizeBic($office->bic) === $bic) {
                        return true;
                    }
                }

                return false;
            },
        ));
    }

    public function data(): BankData
    {
        return $this->data ??= $this->loader->load();
    }

    private function bankCode(BankCode|string $bankCode): BankCode
    {
        return $bankCode instanceof BankCode ? $bankCode : BankCode::fromString($bankCode);
    }

    private static function normalizeBic(string $bic): string
    {
        $bic = strtoupper(str_replace(' ', '', trim($bic)));

        return 8 === \strlen($bic) ? $bic.'XXX' : $bic;
    }
}
