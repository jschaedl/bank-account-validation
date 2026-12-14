<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Exception;

use BankAccount\Validation\BankCode;

final class UnknownBankCodeException extends \RuntimeException
{
    public static function forBankCode(BankCode $bankCode): self
    {
        return new self(sprintf('The bank code %s is unknown.', $bankCode->value));
    }
}
