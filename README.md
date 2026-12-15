# bank-account-validation

[![CI](https://github.com/jschaedl/bank-account-validation/actions/workflows/ci.yaml/badge.svg?branch=1.x)](https://github.com/jschaedl/bank-account-validation/actions/workflows/ci.yaml)
[![Latest Stable Version](https://poser.pugx.org/jschaedl/bank-account-validation/v/stable)](https://packagist.org/packages/jschaedl/bank-account-validation)
[![License](https://poser.pugx.org/jschaedl/bank-account-validation/license)](https://packagist.org/packages/jschaedl/bank-account-validation)

A PHP library for validating German bank account numbers with the Deutsche Bundesbank check-digit methods
("Prüfzifferberechnungsmethoden") and for looking up bank data by bank code (Bankleitzahl).

## Features

* All 144 check-digit methods of the Bundesbank document (00 to E4), including the methods added or changed since 2014
* Bank lookup by bank code or BIC: name, BIC, postcode, city, check-digit method, branches, deletions and successor
  bank codes
* Reads the Bundesbank bank code file directly, or a generated PHP file that loads fast with OPcache
* Results distinguish valid, invalid and not checkable account numbers
* No dependencies

The library is ready to use, but there is no warranty: **use it at your own risk.** A correct check digit only means
that an account number is plausible, not that the account exists.

## Installation

```sh
composer require jschaedl/bank-account-validation
```

PHP 8.2 to 8.6 is supported.

## Bank data

The library does not ship the Bundesbank data. Download the bank code file (TXT) from the
[Deutsche Bundesbank](https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen/download-bankleitzahlen-602592)
and either load it directly or convert it into a PHP file, which loads faster with OPcache:

```sh
vendor/bin/bank-data-generate --valid-until=2027-03-07 path/to/blz.txt > var/bank_data.php
```

`--valid-from` is read from Bundesbank file names like `BLZ2_2026120700001FMARKDEFF.TXT`; pass it explicitly for other
file names. Both the "BLZ" variant and the "BLZ2" variant with IBAN rules are supported.

The Bundesbank publishes a new file every quarter (valid from early March, June, September and December), usually a few
weeks in advance. Regenerate the data for each new file: bank codes are added and deleted, and banks can change their
check-digit method. The validity period is available as `$directory->data()->validFrom` and `validUntil` (`null` if
unknown).

## Looking up banks

```php
use BankAccount\Validation\BankDirectory;
use BankAccount\Validation\Loader\BundesbankFileLoader;
use BankAccount\Validation\Loader\PhpBankDataLoader;

$directory = new BankDirectory(new PhpBankDataLoader('var/bank_data.php'));
// or: new BankDirectory(new BundesbankFileLoader('path/to/blz.txt'));

$bank = $directory->get('100 100 10');     // throws UnknownBankCodeException if the bank code does not exist

$bank->bankCode->value;                    // "10010010"
$bank->checkDigitMethod;                   // "24"
$bank->ibanRule;                           // null for "BLZ" files, e.g. "000000" for "BLZ2" files

$bank->mainOffice->name;                   // "Postbank Ndl der Deutsche Bank"
$bank->mainOffice->bic;                    // "PBNKDEFFXXX"
$bank->mainOffice->city;                   // "Berlin"
$bank->mainOffice->markedForDeletion;      // false
$bank->mainOffice->successorBankCode;      // null, or the BankCode to use once this one is deleted
$bank->branches;                           // list of Office objects with the same fields

$directory->find('99999999');              // null
$directory->has('10010010');               // true
$directory->findByBic('PBNKDEFF');         // all banks with this BIC
```

## Validating account numbers

```php
use BankAccount\Validation\BankAccountValidator;
use BankAccount\Validation\Violation;

$validator = new BankAccountValidator($directory);

$validator->isValid('100 100 10', '12 3456 78');     // bool

$result = $validator->validate('10010010', '1234567');
$result->isValid();                                  // false
$result->violations;                                 // [Violation::InvalidCheckDigit]
$result->hasViolation(Violation::InvalidCheckDigit); // true
$result->checkResult;                                // CheckResult::Invalid
$result->bank;                                       // the Bank, if the bank code is known
```

Possible violations: `InvalidBankCode`, `UnknownBankCode`, `InvalidAccountNumber`, `InvalidCheckDigit` and
`UnsupportedCheckDigitMethod`. The last one only occurs if the Bundesbank introduces a new check-digit method.

Some methods do not check certain account numbers, e.g. method 09 or the number ranges excluded by method 95. The
Bundesbank says to treat them as correct, so they are valid, with `$result->checkResult` set to
`CheckResult::NotCheckable`.

Bank codes marked for deletion are still validated; check `$result->bank->mainOffice->markedForDeletion` and
`successorBankCode` if you want to warn about them.

## Accuracy

The methods are implemented from the Bundesbank document "Prüfzifferberechnungsmethoden" (Stand: Juni 2018) and pass
all of its test account numbers. They were also compared with the older library
[Bav](https://github.com/jschaedl/Bav) on more than a million generated account numbers; every difference is explained
in [docs/bav-comparison.md](https://github.com/jschaedl/bank-account-validation/blob/1.x/docs/bav-comparison.md).

In a few places the document can be read in more than one way (methods 08, 16, 17, 25, 45, 68, 78, 89 and B4). The
same file lists how this library reads them and the questions for the Bundesbank about them.

## Not included yet

* IBAN generation from bank code and account number using the Bundesbank IBAN rules is planned for a later 1.x release.
* For IBAN validation in general, see [`jschaedl/iban-validation`](https://github.com/jschaedl/iban-validation).

## Development

```sh
make it                # install tools and run all checks
make tests             # run the test suite
make tests-bundesbank  # download the current Bundesbank file and check that it loads
make analyze           # run PHPStan
make cs-fix            # fix the coding style
```

See [docs/PLAN.md](https://github.com/jschaedl/bank-account-validation/blob/1.x/docs/PLAN.md) for the roadmap and
[CHANGELOG.md](CHANGELOG.md) for the changes.

## License

MIT, see [LICENSE](LICENSE).
