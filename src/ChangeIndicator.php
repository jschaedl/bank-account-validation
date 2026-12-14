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
 * Change indicator of a record compared to the previous Bundesbank release (field 11, "Änderungskennzeichen").
 */
enum ChangeIndicator: string
{
    case Added = 'A';
    case Deleted = 'D';
    case Unchanged = 'U';
    case Modified = 'M';
}
