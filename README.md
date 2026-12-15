# bank-account-validation

## Purpose

A small library for validating German bank account numbers with the check-digit methods ("Prüfzifferberechnungsmethoden")
and for looking up bank data by bank code (Bankleitzahl), based on the data provided by the Deutsche Bundesbank.
See https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/pruefzifferberechnung for more
information.

[![.github/workflows/ci.yaml](https://github.com/jschaedl/bank-account-validation/actions/workflows/ci.yaml/badge.svg?branch=1.x)](https://github.com/jschaedl/bank-account-validation/actions/workflows/ci.yaml)
[![PHP Version](https://img.shields.io/badge/version-PHP%208.2%2B-lightblue.svg)](https://img.shields.io/badge/version-PHP%208.2%2B-lightblue.svg)
[![Latest Stable Version](https://poser.pugx.org/jschaedl/bank-account-validation/v/stable)](https://packagist.org/packages/jschaedl/bank-account-validation)
[![Latest Unstable Version](https://poser.pugx.org/jschaedl/bank-account-validation/v/unstable)](https://packagist.org/packages/jschaedl/bank-account-validation)
[![Total Downloads](https://poser.pugx.org/jschaedl/bank-account-validation/downloads)](https://packagist.org/packages/jschaedl/bank-account-validation)
[![License](https://poser.pugx.org/jschaedl/bank-account-validation/license)](https://packagist.org/packages/jschaedl/bank-account-validation)

## Development status

This library is ready to use. The account number validation should be fine, but there is no warranty. **Please use it
at your own risk.** A correct check digit only means that an account number is plausible, not that the account exists.

---

## Features

* all 144 check-digit methods of the Bundesbank document (00 to E4), including the methods added or changed since 2014
* bank lookup by bank code or BIC, including branches, deletions and successor bank codes
* reads the Bundesbank bank code file directly or a generated PHP file that loads fast with OPcache
* results distinguish valid, invalid and not checkable account numbers
* simple to use object-oriented api
* no dependencies

---

## Installation

To install `jschaedl/bank-account-validation` via [composer](https://getcomposer.org/) use

```sh
$ composer require jschaedl/bank-account-validation
```

You can see this library on [Packagist](https://packagist.org/packages/jschaedl/bank-account-validation).

---

## Bank Data

The library does not ship the Bundesbank data. Download the bank code file (TXT) from the
[Deutsche Bundesbank](https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen/download-bankleitzahlen-602592)
and either load it directly or convert it into a PHP file, which loads faster with OPcache:

```sh
$ vendor/bin/bank-data-generate --valid-until=2027-03-07 path/to/blz.txt > var/bank_data.php
```

`--valid-from` is read from Bundesbank file names like `BLZ2_2026120700001FMARKDEFF.TXT`; pass it explicitly for other
file names. Both the "BLZ" variant and the "BLZ2" variant with IBAN rules are supported.

The Bundesbank publishes a new file every quarter, valid from early March, June, September and December. The public
download page offers the file that is currently valid; the next file is available three to four weeks in advance only on
the Bundesbank's NExt platform, which requires registration. Regenerate the data for each new file: bank codes are added
and deleted, and banks can change their check-digit method. The validity period is available as `$directory->data()->validFrom` and `validUntil` (`null` if
unknown).

## Bank Account Validation

```php
<?php

use BankAccount\Validation\BankAccountValidator;
use BankAccount\Validation\BankDirectory;
use BankAccount\Validation\Loader\PhpBankDataLoader;
use BankAccount\Validation\Violation;

$directory = new BankDirectory(new PhpBankDataLoader('var/bank_data.php'));
$validator = new BankAccountValidator($directory);

$validator->isValid('100 100 10', '12 3456 78'); // false

$result = $validator->validate('10010010', '1234567');
$result->isValid(); // false
$result->violations; // [Violation::InvalidCheckDigit]
$result->hasViolation(Violation::InvalidCheckDigit); // true
$result->checkResult; // CheckResult::Invalid
$result->bank; // the Bank, if the bank code is known
```

Possible violations are `InvalidBankCode`, `UnknownBankCode`, `InvalidAccountNumber`, `InvalidCheckDigit` and
`UnsupportedCheckDigitMethod`. The last one only occurs if the Bundesbank introduces a new check-digit method.

Some methods do not check certain account numbers, e.g. method 09 or the number ranges excluded by method 95. The
Bundesbank says to treat them as correct, so they are valid, with `$result->checkResult` set to
`CheckResult::NotCheckable`.

Bank codes marked for deletion are still validated; check `$result->bank->mainOffice->markedForDeletion` and
`successorBankCode` if you want to warn about them.

The methods are implemented from the Bundesbank document "Prüfzifferberechnungsmethoden" (Stand: Juni 2018) and pass
all of its test account numbers. They were also compared with the older library [Bav](https://github.com/jschaedl/Bav)
on more than a million generated account numbers; every difference is explained in
[docs/bav-comparison.md](https://github.com/jschaedl/bank-account-validation/blob/1.x/docs/bav-comparison.md). In a few
places the document can be read in more than one way (methods 08, 16, 17, 25, 45, 68, 78, 89 and B4); the same file
lists how this library reads them and the questions for the Bundesbank about them.

## Bank Information

```php
<?php

use BankAccount\Validation\BankDirectory;
use BankAccount\Validation\Loader\BundesbankFileLoader;
use BankAccount\Validation\Loader\PhpBankDataLoader;

$directory = new BankDirectory(new PhpBankDataLoader('var/bank_data.php'));
// or: new BankDirectory(new BundesbankFileLoader('path/to/blz.txt'));

$bank = $directory->get('100 100 10'); // throws UnknownBankCodeException if the bank code does not exist
$bank->bankCode->value; // '10010010'
$bank->checkDigitMethod; // '24'
$bank->ibanRule; // null for "BLZ" files, e.g. '000000' for "BLZ2" files
$bank->mainOffice->name; // 'Postbank Ndl der Deutsche Bank'
$bank->mainOffice->bic; // 'PBNKDEFFXXX'
$bank->mainOffice->city; // 'Berlin'
$bank->mainOffice->markedForDeletion; // false
$bank->mainOffice->successorBankCode; // null, or the BankCode to use once this one is deleted
$bank->branches; // list of Office objects with the same fields

$directory->find('99999999'); // null
$directory->has('10010010'); // true
$directory->findByBic('PBNKDEFF'); // all banks with this BIC
```

IBAN generation from bank code and account number using the Bundesbank IBAN rules is planned for a later 1.x release.
For IBAN validation in general, see [`jschaedl/iban-validation`](https://github.com/jschaedl/iban-validation).

---

## How to contribute

If you want to fix some bugs or want to enhance some functionality, please fork the `1.x` branch and create your own
development branch. Then fix the bug you found or add your enhancements and make a pull request. Please commit your
changes in tiny steps and add a detailed description on every commit.

All pull requests must be accompanied by following coding style and static code analysis rules and passing unit tests.
You can run all checks and tests by executing:

```sh
$ make it
```

To check that the current Bundesbank file loads and that every check-digit method it uses is supported, run:

```sh
$ make tests-bundesbank
```

See [docs/PLAN.md](https://github.com/jschaedl/bank-account-validation/blob/1.x/docs/PLAN.md) for the roadmap and
[CHANGELOG.md](CHANGELOG.md) for the changes.

---

## Author

[Jan Schädlich](https://www.linkedin.com/in/janschaedlich)

[Contributors](https://github.com/jschaedl/bank-account-validation/graphs/contributors)

## License

MIT License
