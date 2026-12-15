# Plan: bank-account-validation

Status: 15 Dec 2026. M0 to M4 done: all 144 methods of the Bundesbank document are implemented and compared with Bav
(see [bav-comparison.md](bav-comparison.md)). M5 in progress: README, CHANGELOG and release workflow are
ready; 1.0.0 is tagged once the questions to the Bundesbank are answered or a deadline has passed.
M6 is set up: the "Bundesbank file" workflow checks the public download page daily and opens a pull request when the
file changes. The public page only offers the currently valid file, so the first update is expected on 7 Mar 2027, when
the next file takes effect. Until the data is bundled, the pull request only updates the summary in
`.github/bundesbank-file.json`; once the Bundesbank allows redistribution, it also carries the regenerated data.

M4 was done before M3: the comparison with Bav checks the methods real bank codes use first.

## Goal and scope

A modern PHP library for German bank accounts:

1. **Account check-digit validation**: checks a German account number against its bank code (Bankleitzahl, BLZ) using the
   Bundesbank check-digit methods ("Prüfzifferberechnungsmethoden").
2. **Bank code lookup**: bank code → bank name, BIC, postcode, city and check-digit method, including deletions and
   successor bank codes.
3. **Later (1.x)**: IBAN generation from bank code and account number using the Bundesbank IBAN rules (the extra field in
   the "BLZ2" files). The rules are complex, so this comes after 1.0.0.

The library is independent of [`jschaedl/iban-validation`](https://github.com/jschaedl/iban-validation), which stays
country-neutral and based on the SWIFT IBAN registry. An optional German account check for `DE` IBANs can be added there
later.

## Sources

- Check-digit methods: Deutsche Bundesbank, "Prüfzifferberechnungsmethoden zur Prüfung von Kontonummern auf ihre
  Richtigkeit" (Stand: Juni 2018),
  <https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/pruefzifferberechnung>.
  Also watch the Bundesbank for change notices published separately from the PDF.
- Bank code file (Bankleitzahlendatei), published quarterly as TXT, CSV and XML,
  <https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen/download-bankleitzahlen-602592>.
  Development uses the public download. The current file is valid from 7 Dec 2026 to 7 Mar 2027.
  The public TXT file is the "BLZ" variant (168 characters per line) without IBAN rules; the "BLZ2" variant with IBAN
  rules (174 characters) is needed for M7.

## Clean-room rule

The older library [`jschaedl/Bav`](https://github.com/jschaedl/Bav) is GPL-licensed and was written with other authors.
To keep this library MIT-licensed:

- Implement only from the Bundesbank documents. Do not read Bav's source while writing this library.
- Use Bav only as a black box. A separate comparison script, which is not part of this repository, runs the same bank
  code and account number pairs through both libraries and reports the differences. Bav needs PHP 5.3–7, so the script
  runs in a Docker container (e.g. `php:7.4-cli`).

Known differences to expect: Bav's check-digit methods were last changed in January 2014. Since then the Bundesbank
added E2, E3 and E4 and changed 45, 66, 74, 87, 90, B1 and C2. In the 7 Dec 2026 file, 54 rows use one of these
methods: 74 (32), C2 (10), E3 (9), B1 (2) and E4 (1).

## Architecture

Follows the conventions of `iban-validation`:

- `BankAccountValidator::validate(bankCode, accountNumber)` returns a result object with violations: unknown bank code,
  deleted bank code, invalid account number format, wrong check digit, and "no check possible" (method 09).
- `CheckDigitMethod` interface with one class per method (`Method00` … `MethodE4`). About 150 methods, most of them
  variations of a few base algorithms (weighted modulus 10 and 11, cross sums, combinations with fallback methods).
  Shared base classes keep the method classes small.
- `BankDataLoaderInterface` with a default loader that reads generated PHP data, like `PhpRegistryLoader` in
  `iban-validation`. Each data release has a validity period, so the next release can be loaded in advance.
- A generator script (`bundesbank.php`, like `swift.php`) turns a Bundesbank TXT file into the PHP data.

## Milestones

| #  | Content | Done when | Status |
|----|---------|-----------|--------|
| M0 | Repository skeleton: PHP 8.2–8.6, phive tools (PHPStan, PHP-CS-Fixer, PHPUnit 11), CI matrix, Makefile, `.gitattributes`, README, this plan | CI green | ✅ Done (#1) |
| M1 | Bank data: parser for the fixed-width BLZ/BLZ2 format, generator, loader, lookup API | All rows of the 7 Dec 2026 file load; field-format checks pass | ✅ Done (#2, #3) |
| M2 | Base algorithms and the 89 methods currently in use, most-used first (00, 88, 63, 06, 09, 32 …) | Each method passes the Bundesbank test account numbers | ✅ Done (#4, #5, #6) |
| M3 | All remaining methods, including E2 and the unused methods changed since 2014 (45, 66, 87, 90) | Every method in the Bundesbank document is covered | ✅ Done (#8) |
| M4 | Black-box comparison with Bav using generated account numbers for every bank code | Every difference is explained by a method changed since 2014 | ✅ Done (#7, #8) |
| M5 | Documentation, CHANGELOG, release 1.0.0 | Published on Packagist | 🚧 Docs and release process ready (#9); waiting for the 1.0.0 tag |
| M6 | Quarterly update automation: a GitHub Action checks the Bundesbank page for a new file and opens a PR with the file summary (and regenerated data once bundled) | First real update arrives as a PR (next file takes effect 7 Mar 2027) | 🚧 Workflow running daily (#10); waiting for the first PR |
| M7 | IBAN generation using the IBAN rules from the BLZ2 file (1.x) | Rules implemented as described in the Bundesbank IBAN rules document | Open |

Rough estimate at 8–12 hours per week: M0–M1 one to two weeks, M2–M4 four to six weeks, M5–M6 one week. M7 follows
separately.

## Tests

- Bundesbank test account numbers (valid and invalid) for every method that provides them.
- Black-box comparison with Bav (M4) for the methods that have not changed since 2014.
- Hand-checked edge cases for the changed methods in use: 74, C2, E3, B1 and E4.
- A consistency test for every new data release: field formats, successor bank codes exist, every method used is
  implemented.

## Decisions

- **Licence**: MIT.
- **Bundled data**: M1 ships the generator and loader. Bundesbank data is only bundled in a release once the Bundesbank
  has confirmed that redistribution is allowed. Until then, users generate the data from their own downloaded file.
- **Data source for development**: the public Bundesbank download.
- **Branching**: development happens on `1.x`, changes arrive via pull requests.
