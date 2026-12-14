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

interface BankDataLoaderInterface
{
    public function load(): BankData;
}
