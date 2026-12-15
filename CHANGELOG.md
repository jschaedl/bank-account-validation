# CHANGELOG

## [Version 1.0.0](https://github.com/jschaedl/bank-account-validation/releases/tag/v1.0.0)

Released on December 15th 2026

The first release.

### Added

* Validation of German account numbers against their bank code with all 144 check-digit methods of the Bundesbank
  document "Prüfzifferberechnungsmethoden" (Stand: Juni 2018), including the methods added or changed since 2014.
  `BankAccountValidator::validate()` returns a `ValidationResult` with violations, the bank and a `CheckResult` that
  distinguishes valid, invalid and not checkable account numbers, in
  https://github.com/jschaedl/bank-account-validation/pull/4, https://github.com/jschaedl/bank-account-validation/pull/5,
  https://github.com/jschaedl/bank-account-validation/pull/6 and https://github.com/jschaedl/bank-account-validation/pull/8.
* Bank lookup by bank code or BIC with `BankDirectory`, including branches, deletions and successor bank codes, in
  https://github.com/jschaedl/bank-account-validation/pull/2 and https://github.com/jschaedl/bank-account-validation/pull/3.
* A parser for the Bundesbank bank code file (the "BLZ" and the "BLZ2" variant), loaders for the file and for generated
  PHP data, and the `bank-data-generate` script that converts the file into PHP data, in
  https://github.com/jschaedl/bank-account-validation/pull/2.
* A comparison with the older library Bav on more than a million generated account numbers, documented in
  `docs/bav-comparison.md`, in https://github.com/jschaedl/bank-account-validation/pull/7 and
  https://github.com/jschaedl/bank-account-validation/pull/8.
