<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Loader;

use BankAccount\Validation\BankData;
use BankAccount\Validation\Parser\BundesbankFileParser;

/**
 * Loads bank data directly from a Bundesbank TXT file (BLZ or BLZ2 variant).
 *
 * Parsing takes a moment, so for production use generate a PHP file with bin/bank-data-generate
 * and load it with the PhpBankDataLoader instead.
 */
final class BundesbankFileLoader implements BankDataLoaderInterface
{
    private ?BankData $data = null;

    public function __construct(
        private readonly string $filename,
        private readonly ?\DateTimeImmutable $validFrom = null,
        private readonly ?\DateTimeImmutable $validUntil = null,
        private readonly BundesbankFileParser $parser = new BundesbankFileParser(),
    ) {
    }

    public function load(): BankData
    {
        return $this->data ??= $this->parser->parseFile($this->filename, $this->validFrom, $this->validUntil);
    }
}
