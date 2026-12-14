# Comparison with Bav (M4)

Date: 14 Dec 2026. Library state: PR #6 (all 89 methods in use) plus the fix for methods 52 and 53 from this
comparison.

## Setup

- Bav 1.5 (`jschaedl/bav` from Packagist), used as a black box through its documented API in `php:7.4-cli`. Its source
  was not read (see the clean-room rule in [PLAN.md](PLAN.md)).
- Bank code file: the public Bundesbank TXT file valid from 7 Dec 2026, loaded by both libraries.
- 1,051,800 bank code and account number pairs, 300 per bank code for all 3,506 bank codes: 150 random numbers with
  1 to 10 digits, and 15 random bases with all ten final digits, so that every method also gets valid numbers.
- Results: "valid" and "not checkable" in this library count as valid, because the Bundesbank says to treat numbers
  that cannot be checked as correct.
- The comparison scripts are not part of this repository.

## Result

1,046,346 pairs (99.5 %) agree. 70 of the 89 methods in use agree on every pair. The differences:

### Fixed in this library

| Method | Difference | Resolution |
|--------|------------|------------|
| 52, 53 (and B6, which uses 53) | This library padded shorter account numbers and checked them; Bav rejects them | The document defines 52 for 8-digit and 53 for 9-digit account numbers; in a shorter number, the check digit position is only a padding zero. Other lengths are now invalid (except 10 digits starting with 9, which use method 20). |

### Bav is outdated or wrong, this library follows the document

| Method | Pairs | Explanation |
|--------|------:|-------------|
| 74, B1, C2 | 83 | Changed by the Bundesbank after Bav's last update (January 2014). Checked against the Bundesbank test numbers. |
| E3, E4 | 600 | Added after 2014; Bav has no class for them. |
| 95, D2 | 17 | Account numbers 0910000000 to 0989999999: the document says they cannot be checked and are to be treated as correct. Bav rejects them. D2 variant 1 uses the exceptions of 95. |
| C5 | 38 | Account numbers outside every range defined in the document. The document says they are invalid; Bav accepts them. |
| 06, 09, 10, 28, 32 | 4,200 | Bav fails to look up 14 bank codes ("Start and end should be defined for bankId=…", naming a different bank code). This is a problem in Bav's file reader, not a check-digit difference; the same methods agree on all other bank codes. |

### Open interpretations

The document is not explicit here. This library's current behaviour is listed first.

| Method | Pairs | This library | Bav | Note |
|--------|------:|--------------|-----|------|
| 08 | 336 | Account numbers below 60000 are not checkable (valid) | Invalid | The document only says the calculation starts at account number 60000. |
| 68, 78 | 41 | 9-digit numbers 400000000 to 499999999 (68) and 8-digit numbers (78) are not checkable (valid) | Invalid | The document says they cannot be checked "because these numbers do not contain a check digit", which implies they are real account numbers. |
| 16 | 5 | Remainder 1: valid if the check digit is 0 (as in method 06) or positions 9 and 10 are identical | Valid only if positions 9 and 10 are identical | The document says the number is correct "regardless of the actual result" if the digits are identical, which reads as an additional case. |
| 17 | 127 | Base number 000000 (account numbers with up to two digits): sum 0 − 1 = −1 leaves remainder 10, check digit 0 | Invalid | Edge case without real account numbers. |
| 25 | 7 | 10-digit numbers: the first position is ignored | 10-digit numbers: the weights continue with 2 for the first position | The document describes 9-digit account numbers only. Both readings go beyond it; treating 10-digit numbers as invalid would be a third option. |

These are candidates for a question to the Bundesbank.
