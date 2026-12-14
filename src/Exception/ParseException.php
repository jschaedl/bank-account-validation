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

final class ParseException extends \RuntimeException
{
    public static function atLine(int $lineNumber, string $reason): self
    {
        return new self(sprintf('Line %d: %s', $lineNumber, $reason));
    }

    public static function forFile(string $reason): self
    {
        return new self($reason);
    }
}
