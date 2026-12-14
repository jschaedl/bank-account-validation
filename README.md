# bank-account-validation

A PHP library for validating German bank account numbers with the Deutsche Bundesbank check-digit methods and for
looking up bank data by bank code (Bankleitzahl).

**Status:** work in progress, not released yet. See [docs/PLAN.md](docs/PLAN.md) for the plan.

## Requirements

PHP 8.2 to 8.6.

## Bank data

The library does not ship the Bundesbank data yet. Download the bank code file (TXT) from the
[Deutsche Bundesbank](https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen/download-bankleitzahlen-602592)
and either load it directly or convert it into a PHP file once per release, which loads faster with OPcache:

```sh
vendor/bin/bank-data-generate --valid-until=2027-03-07 path/to/blz.txt > var/bank_data.php
```

`--valid-from` is read from Bundesbank file names like `BLZ2_2026120700001FMARKDEFF.TXT`; pass it explicitly for other
file names. Both the "BLZ" variant and the "BLZ2" variant with IBAN rules are supported.

## Usage

```php
use BankAccount\Validation\BankDirectory;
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

$validator->isValid('100 100 10', '12 3456 78');   // bool

$result = $validator->validate('10010010', '1234567');
$result->isValid();                                // false
$result->violations;                               // [Violation::InvalidCheckDigit]
$result->checkResult;                              // CheckResult::Invalid
$result->bank;                                     // the Bank, if the bank code is known
```

Possible violations: `InvalidBankCode`, `UnknownBankCode`, `InvalidAccountNumber`, `InvalidCheckDigit` and
`UnsupportedCheckDigitMethod`. The library implements every check-digit method used in the current Bundesbank file
(97 methods in total); the last violation only occurs if a future Bundesbank file introduces a new method.

Some methods do not check certain account numbers, e.g. method 09 or the number ranges excluded by method 95. The
Bundesbank says to treat them as correct, so they are valid, with `$result->checkResult` set to
`CheckResult::NotCheckable`.

## Development

```sh
make it        # install tools and run all checks
make tests     # run the test suite
make tests-bundesbank  # download the current Bundesbank file and check that it loads
make analyze   # run PHPStan
make cs-fix    # fix the coding style
```

## License

MIT, see [LICENSE](LICENSE).
