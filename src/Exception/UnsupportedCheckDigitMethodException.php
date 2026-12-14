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

final class UnsupportedCheckDigitMethodException extends \RuntimeException
{
    public static function forCode(string $code): self
    {
        return new self(sprintf('The check-digit method "%s" is not supported.', $code));
    }
}
