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

These are open questions to the Bundesbank, see [Questions for the Bundesbank](#questions-for-the-bundesbank).

## Methods no bank code uses (M3)

The 47 methods added in M3 are not used by any bank code, so they were compared by giving 47 bank codes in a copy of
the file one of these methods each: 188,000 pairs, 4,000 per method. The Bundesbank test numbers of these methods were
also run through Bav.

- 32 methods agree on every pair.
- Bav has no class for 14, 70, 72 and E2. 14, 70 and 72 have no Bundesbank test numbers either; they were checked
  against a separate implementation written for this purpose (80,000 numbers, no differences). E2 passes all
  Bundesbank test numbers.
- **Bav is outdated, confirmed by the Bundesbank test numbers**, which Bav fails:
  - 45 (prefix 48 added in 2018) and 66 (no check for a 9 in position 2, 2014).
  - 84: Bav behaves exactly like the version before June 2013 (no method C, exception only for 99 in positions 3 and
    4) on all 4,000 pairs.
  - 87 (method D, 2015) and 90 (method G, 2014): without these methods, this library agrees with Bav on every pair.
  - C6 (constants for first digits 4 and 8) and D1 (constant for first digit 7).
- **Bav contradicts the document:**
  - 97: remainder 10 gives the check digit 0 according to the document; Bav rejects these numbers (31 pairs).
  - E1: the document defines E1 for 9-digit account numbers; Bav accepts some 10-digit numbers (49 pairs).
- **Open interpretations already listed above:**
  - 89: 1- to 6-digit and 10-digit numbers "contain no check digit" (not checkable here, invalid in Bav), as in 68 and 78.
  - C1 variant 1 uses method 17 and shows the same base number 000000 difference.
- Method B4 lists the weights 2 to 10 but says to calculate "according to method 02", which uses 2 to 9, 2. This
  library uses the listed weights. The Bundesbank test numbers do not distinguish the two readings (position 1 is 0 in
  all of them), and Bav agrees with the listed weights on all 4,000 pairs.

## Questions for the Bundesbank

Status: draft, not sent yet. The questions cover the open interpretations above and confirm the length rules this
library applies. The example account numbers come from the comparison. The text is in German, ready to send to the
contact given on the Bundesbank's check-digit page; the table after it lists the library's current behaviour for each
question, to be updated once the answers arrive.

> Betreff: Fragen zur Auslegung einzelner Prüfzifferberechnungsmethoden
>
> Sehr geehrte Damen und Herren,
>
> bei der Umsetzung der Prüfzifferberechnungsmethoden (Stand: Juni 2018) in einer Open-Source-Bibliothek sind wir auf
> einige Stellen gestoßen, die wir nicht eindeutig auslegen können. Für eine kurze Klärung wären wir Ihnen dankbar.
>
> 1. **Methode 08:** Die Berechnung erfolgt „erst ab der Kontonummer 60 000". Sind Kontonummern unter 60 000
>    (z. B. 4289) als richtig anzusehen, weil keine Prüfung stattfindet, oder sind sie falsch?
>
> 2. **Methoden 45, 68, 78 und 89:** Bestimmte Kontonummern „enthalten keine Prüfziffer" bzw. sind „nicht prüfbar, da
>    diese Nummern keine Prüfziffer enthalten" (z. B. 4890001112 bei Methode 45, 0407230108 bei Methode 68,
>    18454653 bei Methode 78, 1234567890 bei Methode 89). Sind diese Kontonummern wie bei Methode 09 als richtig
>    anzusehen?
>
> 3. **Methode 16:** Ergibt sich nach der Division der Rest 1 und sind die Ziffern an 9. und 10. Stelle nicht
>    identisch: Ist die Kontonummer dann richtig, wenn die Prüfziffer 0 ist (wie bei Verfahren 06), oder ist sie in
>    diesem Fall immer falsch? Beispiel: 0000839060.
>
> 4. **Methode 17 (auch Methode C1, Variante 1):** Ist die Stammnummer (Stellen 2 bis 7) 000000, ergibt sich nach
>    Abzug von 1 der Wert −1. Wie ist in diesem Fall die Prüfziffer zu ermitteln, bzw. sind solche Kontonummern
>    (z. B. 0000000009) falsch?
>
> 5. **Methode 25:** Die Beschreibung geht von 9-stelligen Kontonummern aus. Wie sind 10-stellige Kontonummern zu
>    behandeln: als falsch, unter Nichtberücksichtigung der 1. Stelle, oder mit fortgesetzter Gewichtung (Gewicht 2
>    für die 1. Stelle)? Beispiel: 2352070722 bzw. 2352070729.
>
> 6. **Methode B4, Variante 2:** Angegeben ist die Gewichtung 2, 3, 4, 5, 6, 7, 8, 9, 10, zugleich soll nach der
>    Methode 02 gerechnet werden, deren Gewichtung 2, 3, 4, 5, 6, 7, 8, 9, 2 lautet. Welche Gewichtung gilt für die
>    1. Stelle? Die Testkontonummern unterscheiden die beiden Lesarten nicht, da sie an der 1. Stelle eine 0 haben.
>    Beispiel: 1000039595 ist nur mit der Gewichtung 10 richtig.
>
> 7. **Kontonummernlängen:** Wir behandeln folgende Kontonummern als falsch, weil sie nicht der in der Methode
>    genannten Länge entsprechen. Ist das so richtig?
>    - Methode 52: Kontonummern, die nicht 8-stellig sind (außer 10-stelligen mit führender 9)
>    - Methode 53: Kontonummern, die nicht 9-stellig sind (außer 10-stelligen mit führender 9)
>    - Methode 58: Kontonummern mit weniger als 6 Stellen
>    - Methode 97: Kontonummern mit weniger als 5 Stellen
>    - Methode E1: 10-stellige Kontonummern
>
> 8. **Aktualität:** Ist das Dokument mit Stand Juni 2018 weiterhin die aktuelle Fassung, oder gibt es spätere
>    Änderungen oder neue Methoden, die separat veröffentlicht wurden?
>
> Vielen Dank im Voraus.
>
> Mit freundlichen Grüßen

| Question | Method | Current behaviour of this library |
|----------|--------|-----------------------------------|
| 1 | 08 | Below 60000: not checkable (valid) |
| 2 | 45, 68, 78, 89 | Numbers without a check digit: not checkable (valid) |
| 3 | 16 | Remainder 1: valid with check digit 0 or a repeated digit |
| 4 | 17, C1 | Base number 000000: remainder 10, check digit 0 |
| 5 | 25 | 10-digit numbers: position 1 ignored |
| 6 | B4 | Weights 2 to 10 as listed |
| 7 | 52, 53, E1, 58, 97 | Other lengths invalid |
| 8 | all | Based on the June 2018 document |
