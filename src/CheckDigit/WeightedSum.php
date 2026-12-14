<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\CheckDigit;

use BankAccount\Validation\AccountNumber;

final class WeightedSum
{
    /**
     * Multiplies the digits from position $to down to position $from (i.e. from right to left) with the weights,
     * starting again with the first weight once all weights are used, and adds the products.
     *
     * @param non-empty-list<int> $weights
     */
    public static function calculate(AccountNumber $accountNumber, array $weights, int $from = 1, int $to = 9, ProductTransform $transform = ProductTransform::None): int
    {
        $sum = 0;
        $count = \count($weights);

        for ($position = $to, $i = 0; $position >= $from; --$position, ++$i) {
            $sum += $transform->apply($accountNumber->digit($position) * $weights[$i % $count]);
        }

        return $sum;
    }

    public static function crossSum(int $number): int
    {
        return array_sum(array_map(intval(...), str_split((string) abs($number))));
    }
}
