<?php

/*
 * This file is part of the bank-account-validation library.
 *
 * (c) Jan Schädlich <mail@janschaedlich.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace BankAccount\Validation\Tests\CheckDigit;

use BankAccount\Validation\AccountNumber;
use BankAccount\Validation\BankCode;
use BankAccount\Validation\CheckDigit\CheckDigitMethods;
use BankAccount\Validation\CheckDigit\CheckResult;
use BankAccount\Validation\CheckDigit\Exempt;
use BankAccount\Validation\CheckDigit\Method\Method13;
use BankAccount\Validation\CheckDigit\Method\Method17;
use BankAccount\Validation\CheckDigit\Method\Method21;
use BankAccount\Validation\CheckDigit\Method\Method26;
use BankAccount\Validation\CheckDigit\Method\MethodA6;
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\NoCheck;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\Variants;
use BankAccount\Validation\CheckDigit\WeightedSum;
use BankAccount\Validation\Exception\UnsupportedCheckDigitMethodException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CheckDigitMethods::class)]
#[CoversClass(CheckResult::class)]
#[CoversClass(Exempt::class)]
#[CoversClass(Method13::class)]
#[CoversClass(Method17::class)]
#[CoversClass(Method21::class)]
#[CoversClass(Method26::class)]
#[CoversClass(MethodA6::class)]
#[CoversClass(Modulus10::class)]
#[CoversClass(Modulus11::class)]
#[CoversClass(NoCheck::class)]
#[CoversClass(ProductTransform::class)]
#[CoversClass(Variants::class)]
#[CoversClass(WeightedSum::class)]
#[CoversClass(UnsupportedCheckDigitMethodException::class)]
#[UsesClass(AccountNumber::class)]
#[UsesClass(BankCode::class)]
final class CheckDigitMethodsTest extends TestCase
{
    #[DataProvider('accountNumbers')]
    #[DataProvider('edgeCases')]
    public function test_methods_check_account_numbers(string $code, string $accountNumber, CheckResult $expected): void
    {
        $result = (new CheckDigitMethods())->get($code)->check(AccountNumber::fromString($accountNumber), BankCode::fromString('12030000'));

        self::assertSame($expected, $result);
    }

    /**
     * Test account numbers from the Bundesbank document ("Bundesbank"), and examples computed with an independent
     * implementation for methods the document gives no test account numbers for ("computed").
     *
     * @return iterable<string, array{string, string, CheckResult}>
     */
    public static function accountNumbers(): iterable
    {
        yield '00 Bundesbank 9290701' => ['00', '9290701', CheckResult::Valid];
        yield '00 Bundesbank 539290858' => ['00', '539290858', CheckResult::Valid];
        yield '00 Bundesbank 1501824' => ['00', '1501824', CheckResult::Valid];
        yield '00 Bundesbank 1501832' => ['00', '1501832', CheckResult::Valid];
        yield '00 computed 1635320117' => ['00', '1635320117', CheckResult::Invalid];
        yield '00 computed 0003863168' => ['00', '0003863168', CheckResult::Invalid];
        yield '01 computed 5367509012' => ['01', '5367509012', CheckResult::Valid];
        yield '01 computed 8081319729' => ['01', '8081319729', CheckResult::Valid];
        yield '01 computed 0186976106' => ['01', '0186976106', CheckResult::Valid];
        yield '01 computed 1635320117' => ['01', '1635320117', CheckResult::Invalid];
        yield '01 computed 0003863168' => ['01', '0003863168', CheckResult::Invalid];
        yield '02 computed 6974681813' => ['02', '6974681813', CheckResult::Valid];
        yield '02 computed 8827875369' => ['02', '8827875369', CheckResult::Valid];
        yield '02 computed 0369448324' => ['02', '0369448324', CheckResult::Valid];
        yield '02 computed 1635320117' => ['02', '1635320117', CheckResult::Invalid];
        yield '02 computed 0003863168' => ['02', '0003863168', CheckResult::Invalid];
        yield '03 computed 1413288225' => ['03', '1413288225', CheckResult::Valid];
        yield '03 computed 2196172008' => ['03', '2196172008', CheckResult::Valid];
        yield '03 computed 0000263351' => ['03', '0000263351', CheckResult::Valid];
        yield '03 computed 1635320117' => ['03', '1635320117', CheckResult::Invalid];
        yield '03 computed 0003863168' => ['03', '0003863168', CheckResult::Invalid];
        yield '04 computed 8827875369' => ['04', '8827875369', CheckResult::Valid];
        yield '04 computed 9388592076' => ['04', '9388592076', CheckResult::Valid];
        yield '04 computed 0913070798' => ['04', '0913070798', CheckResult::Valid];
        yield '04 computed 1635320117' => ['04', '1635320117', CheckResult::Invalid];
        yield '04 computed 0003863168' => ['04', '0003863168', CheckResult::Invalid];
        yield '05 computed 2837117533' => ['05', '2837117533', CheckResult::Valid];
        yield '05 computed 3960816234' => ['05', '3960816234', CheckResult::Valid];
        yield '05 computed 0050194717' => ['05', '0050194717', CheckResult::Valid];
        yield '05 computed 1635320117' => ['05', '1635320117', CheckResult::Invalid];
        yield '05 computed 0003863168' => ['05', '0003863168', CheckResult::Invalid];
        yield '06 Bundesbank 94012341' => ['06', '94012341', CheckResult::Valid];
        yield '06 Bundesbank 5073321010' => ['06', '5073321010', CheckResult::Valid];
        yield '06 computed 1635320117' => ['06', '1635320117', CheckResult::Invalid];
        yield '06 computed 0003863168' => ['06', '0003863168', CheckResult::Invalid];
        yield '07 computed 7604528023' => ['07', '7604528023', CheckResult::Valid];
        yield '07 computed 7114855257' => ['07', '7114855257', CheckResult::Valid];
        yield '07 computed 0369448324' => ['07', '0369448324', CheckResult::Valid];
        yield '07 computed 1635320117' => ['07', '1635320117', CheckResult::Invalid];
        yield '07 computed 0003863168' => ['07', '0003863168', CheckResult::Invalid];
        yield '08 computed 8193325860' => ['08', '8193325860', CheckResult::Valid];
        yield '08 computed 7597523237' => ['08', '7597523237', CheckResult::Valid];
        yield '08 computed 0186976106' => ['08', '0186976106', CheckResult::Valid];
        yield '08 computed 0000055733' => ['08', '0000055733', CheckResult::NotCheckable];
        yield '08 computed 0000024436' => ['08', '0000024436', CheckResult::NotCheckable];
        yield '08 computed 1635320117' => ['08', '1635320117', CheckResult::Invalid];
        yield '08 computed 0003863168' => ['08', '0003863168', CheckResult::Invalid];
        yield '09 computed 1635320117' => ['09', '1635320117', CheckResult::NotCheckable];
        yield '09 computed 0003863168' => ['09', '0003863168', CheckResult::NotCheckable];
        yield '10 Bundesbank 12345008' => ['10', '12345008', CheckResult::Valid];
        yield '10 Bundesbank 87654008' => ['10', '87654008', CheckResult::Valid];
        yield '10 computed 1635320117' => ['10', '1635320117', CheckResult::Invalid];
        yield '10 computed 0003863168' => ['10', '0003863168', CheckResult::Invalid];
        yield '11 computed 7604528023' => ['11', '7604528023', CheckResult::Valid];
        yield '11 computed 7114855257' => ['11', '7114855257', CheckResult::Valid];
        yield '11 computed 0007947819' => ['11', '0007947819', CheckResult::Valid];
        yield '11 computed 1635320117' => ['11', '1635320117', CheckResult::Invalid];
        yield '11 computed 0003863168' => ['11', '0003863168', CheckResult::Invalid];
        yield '13 computed 6974681813' => ['13', '6974681813', CheckResult::Valid];
        yield '13 computed 4672074961' => ['13', '4672074961', CheckResult::Valid];
        yield '13 computed 0048658148' => ['13', '0048658148', CheckResult::Valid];
        yield '13 computed 1635320117' => ['13', '1635320117', CheckResult::Invalid];
        yield '13 computed 0003863168' => ['13', '0003863168', CheckResult::Invalid];
        yield '16 computed 8827875369' => ['16', '8827875369', CheckResult::Valid];
        yield '16 computed 9388592076' => ['16', '9388592076', CheckResult::Valid];
        yield '16 computed 0913070798' => ['16', '0913070798', CheckResult::Valid];
        yield '16 computed 1635320117' => ['16', '1635320117', CheckResult::Invalid];
        yield '16 computed 0003863168' => ['16', '0003863168', CheckResult::Invalid];
        yield '17 Bundesbank 0446786040' => ['17', '0446786040', CheckResult::Valid];
        yield '17 computed 1635320117' => ['17', '1635320117', CheckResult::Invalid];
        yield '17 computed 0003863168' => ['17', '0003863168', CheckResult::Invalid];
        yield '18 computed 4672074961' => ['18', '4672074961', CheckResult::Valid];
        yield '18 computed 7784078401' => ['18', '7784078401', CheckResult::Valid];
        yield '18 computed 0599096334' => ['18', '0599096334', CheckResult::Valid];
        yield '18 computed 1635320117' => ['18', '1635320117', CheckResult::Invalid];
        yield '18 computed 0003863168' => ['18', '0003863168', CheckResult::Invalid];
        yield '19 Bundesbank 0240334000' => ['19', '0240334000', CheckResult::Valid];
        yield '19 Bundesbank 0200520016' => ['19', '0200520016', CheckResult::Valid];
        yield '19 computed 6974681813' => ['19', '6974681813', CheckResult::Invalid];
        yield '19 computed 0003863168' => ['19', '0003863168', CheckResult::Invalid];
        yield '20 computed 3960816234' => ['20', '3960816234', CheckResult::Valid];
        yield '20 computed 5367509012' => ['20', '5367509012', CheckResult::Valid];
        yield '20 computed 0369448324' => ['20', '0369448324', CheckResult::Valid];
        yield '20 computed 1635320117' => ['20', '1635320117', CheckResult::Invalid];
        yield '20 computed 0003863168' => ['20', '0003863168', CheckResult::Invalid];
        yield '21 computed 1635320117' => ['21', '1635320117', CheckResult::Valid];
        yield '21 computed 5367509012' => ['21', '5367509012', CheckResult::Valid];
        yield '21 computed 0008442219' => ['21', '0008442219', CheckResult::Valid];
        yield '21 computed 6974681813' => ['21', '6974681813', CheckResult::Invalid];
        yield '21 computed 0003863168' => ['21', '0003863168', CheckResult::Invalid];
        yield '22 computed 5367509012' => ['22', '5367509012', CheckResult::Valid];
        yield '22 computed 5582256876' => ['22', '5582256876', CheckResult::Valid];
        yield '22 computed 0000263351' => ['22', '0000263351', CheckResult::Valid];
        yield '22 computed 1635320117' => ['22', '1635320117', CheckResult::Invalid];
        yield '22 computed 0003863168' => ['22', '0003863168', CheckResult::Invalid];
        yield '26 Bundesbank 0520309001' => ['26', '0520309001', CheckResult::Valid];
        yield '26 Bundesbank 1111118111' => ['26', '1111118111', CheckResult::Valid];
        yield '26 Bundesbank 0005501024' => ['26', '0005501024', CheckResult::Valid];
        yield '26 computed 1635320117' => ['26', '1635320117', CheckResult::Invalid];
        yield '26 computed 0003863168' => ['26', '0003863168', CheckResult::Invalid];
        yield '28 Bundesbank 19999000' => ['28', '19999000', CheckResult::Valid];
        yield '28 Bundesbank 9130000201' => ['28', '9130000201', CheckResult::Valid];
        yield '28 computed 1635320117' => ['28', '1635320117', CheckResult::Invalid];
        yield '28 computed 0003863168' => ['28', '0003863168', CheckResult::Invalid];
        yield '30 computed 1729251473' => ['30', '1729251473', CheckResult::Valid];
        yield '30 computed 4837640280' => ['30', '4837640280', CheckResult::Valid];
        yield '30 computed 0913070798' => ['30', '0913070798', CheckResult::Valid];
        yield '30 computed 1635320117' => ['30', '1635320117', CheckResult::Invalid];
        yield '30 computed 0003863168' => ['30', '0003863168', CheckResult::Invalid];
        yield '32 Bundesbank 9141405' => ['32', '9141405', CheckResult::Valid];
        yield '32 Bundesbank 1709107983' => ['32', '1709107983', CheckResult::Valid];
        yield '32 Bundesbank 0122116979' => ['32', '0122116979', CheckResult::Valid];
        yield '32 Bundesbank 0121114867' => ['32', '0121114867', CheckResult::Valid];
        yield '32 Bundesbank 9030101192' => ['32', '9030101192', CheckResult::Valid];
        yield '32 Bundesbank 9245500460' => ['32', '9245500460', CheckResult::Valid];
        yield '32 computed 1635320117' => ['32', '1635320117', CheckResult::Invalid];
        yield '32 computed 0003863168' => ['32', '0003863168', CheckResult::Invalid];
        yield '33 Bundesbank 48658' => ['33', '48658', CheckResult::Valid];
        yield '33 Bundesbank 84956' => ['33', '84956', CheckResult::Valid];
        yield '33 computed 1635320117' => ['33', '1635320117', CheckResult::Invalid];
        yield '33 computed 0003863168' => ['33', '0003863168', CheckResult::Invalid];
        yield '34 Bundesbank 9913000700' => ['34', '9913000700', CheckResult::Valid];
        yield '34 Bundesbank 9914001000' => ['34', '9914001000', CheckResult::Valid];
        yield '34 computed 1635320117' => ['34', '1635320117', CheckResult::Invalid];
        yield '34 computed 0000263351' => ['34', '0000263351', CheckResult::Invalid];
        yield '38 Bundesbank 191919' => ['38', '191919', CheckResult::Valid];
        yield '38 Bundesbank 1100660' => ['38', '1100660', CheckResult::Valid];
        yield '38 computed 1635320117' => ['38', '1635320117', CheckResult::Invalid];
        yield '38 computed 0003863168' => ['38', '0003863168', CheckResult::Invalid];
        yield '40 Bundesbank 1258345' => ['40', '1258345', CheckResult::Valid];
        yield '40 Bundesbank 3231963' => ['40', '3231963', CheckResult::Valid];
        yield '40 computed 6974681813' => ['40', '6974681813', CheckResult::Invalid];
        yield '40 computed 0003863168' => ['40', '0003863168', CheckResult::Invalid];
        yield '42 Bundesbank 59498' => ['42', '59498', CheckResult::Valid];
        yield '42 Bundesbank 59510' => ['42', '59510', CheckResult::Valid];
        yield '42 computed 1635320117' => ['42', '1635320117', CheckResult::Invalid];
        yield '42 computed 0003863168' => ['42', '0003863168', CheckResult::Invalid];
        yield '43 Bundesbank 6135244' => ['43', '6135244', CheckResult::Valid];
        yield '43 Bundesbank 9516893476' => ['43', '9516893476', CheckResult::Valid];
        yield '43 computed 1635320117' => ['43', '1635320117', CheckResult::Invalid];
        yield '43 computed 0003863168' => ['43', '0003863168', CheckResult::Invalid];
        yield '44 Bundesbank 889006' => ['44', '889006', CheckResult::Valid];
        yield '44 Bundesbank 2618040504' => ['44', '2618040504', CheckResult::Valid];
        yield '44 computed 1635320117' => ['44', '1635320117', CheckResult::Invalid];
        yield '44 computed 0003863168' => ['44', '0003863168', CheckResult::Invalid];
        yield '46 Bundesbank 0235468612' => ['46', '0235468612', CheckResult::Valid];
        yield '46 Bundesbank 0837890901' => ['46', '0837890901', CheckResult::Valid];
        yield '46 Bundesbank 1041447600' => ['46', '1041447600', CheckResult::Valid];
        yield '46 computed 1635320117' => ['46', '1635320117', CheckResult::Invalid];
        yield '46 computed 0003863168' => ['46', '0003863168', CheckResult::Invalid];
        yield '47 Bundesbank 1018000' => ['47', '1018000', CheckResult::Valid];
        yield '47 Bundesbank 1003554450' => ['47', '1003554450', CheckResult::Valid];
        yield '47 computed 1635320117' => ['47', '1635320117', CheckResult::Invalid];
        yield '47 computed 0000263351' => ['47', '0000263351', CheckResult::Invalid];
        yield '48 computed 1635320117' => ['48', '1635320117', CheckResult::Valid];
        yield '48 computed 4837640280' => ['48', '4837640280', CheckResult::Valid];
        yield '48 computed 0003863168' => ['48', '0003863168', CheckResult::Valid];
        yield '48 computed 6974681813' => ['48', '6974681813', CheckResult::Invalid];
        yield '48 computed 0017883761' => ['48', '0017883761', CheckResult::Invalid];
        yield '49 computed 5367509012' => ['49', '5367509012', CheckResult::Valid];
        yield '49 computed 8193325860' => ['49', '8193325860', CheckResult::Valid];
        yield '49 computed 0186976106' => ['49', '0186976106', CheckResult::Valid];
        yield '49 computed 1635320117' => ['49', '1635320117', CheckResult::Invalid];
        yield '49 computed 0003863168' => ['49', '0003863168', CheckResult::Invalid];
        yield '59 computed 8193325860' => ['59', '8193325860', CheckResult::Valid];
        yield '59 computed 7597523237' => ['59', '7597523237', CheckResult::Valid];
        yield '59 computed 0186976106' => ['59', '0186976106', CheckResult::Valid];
        yield '59 computed 0003863168' => ['59', '0003863168', CheckResult::NotCheckable];
        yield '59 computed 0017883761' => ['59', '0017883761', CheckResult::NotCheckable];
        yield '59 computed 1635320117' => ['59', '1635320117', CheckResult::Invalid];
        yield '59 computed 0913070798' => ['59', '0913070798', CheckResult::Invalid];
        yield '60 computed 4194945607' => ['60', '4194945607', CheckResult::Valid];
        yield '60 computed 9388592076' => ['60', '9388592076', CheckResult::Valid];
        yield '60 computed 0011970605' => ['60', '0011970605', CheckResult::Valid];
        yield '60 computed 1635320117' => ['60', '1635320117', CheckResult::Invalid];
        yield '60 computed 0003863168' => ['60', '0003863168', CheckResult::Invalid];
        yield '67 computed 7605620958' => ['67', '7605620958', CheckResult::Valid];
        yield '67 computed 8581941574' => ['67', '8581941574', CheckResult::Valid];
        yield '67 computed 0002523965' => ['67', '0002523965', CheckResult::Valid];
        yield '67 computed 1635320117' => ['67', '1635320117', CheckResult::Invalid];
        yield '67 computed 0003863168' => ['67', '0003863168', CheckResult::Invalid];
        yield '78 Bundesbank 7581499' => ['78', '7581499', CheckResult::Valid];
        yield '78 Bundesbank 9999999981' => ['78', '9999999981', CheckResult::Valid];
        yield '78 computed 0017883761' => ['78', '0017883761', CheckResult::NotCheckable];
        yield '78 computed 0056591468' => ['78', '0056591468', CheckResult::NotCheckable];
        yield '78 computed 1635320117' => ['78', '1635320117', CheckResult::Invalid];
        yield '78 computed 0003863168' => ['78', '0003863168', CheckResult::Invalid];
        yield '92 computed 5582256876' => ['92', '5582256876', CheckResult::Valid];
        yield '92 computed 7714896801' => ['92', '7714896801', CheckResult::Valid];
        yield '92 computed 0048658148' => ['92', '0048658148', CheckResult::Valid];
        yield '92 computed 1635320117' => ['92', '1635320117', CheckResult::Invalid];
        yield '92 computed 0003863168' => ['92', '0003863168', CheckResult::Invalid];
        yield '94 Bundesbank 6782533003' => ['94', '6782533003', CheckResult::Valid];
        yield '94 computed 1635320117' => ['94', '1635320117', CheckResult::Invalid];
        yield '94 computed 0003863168' => ['94', '0003863168', CheckResult::Invalid];
        yield '95 Bundesbank 0068007003' => ['95', '0068007003', CheckResult::Valid];
        yield '95 Bundesbank 0847321750' => ['95', '0847321750', CheckResult::Valid];
        yield '95 Bundesbank 6450060494' => ['95', '6450060494', CheckResult::Valid];
        yield '95 Bundesbank 6454000003' => ['95', '6454000003', CheckResult::Valid];
        yield '95 computed 0017883761' => ['95', '0017883761', CheckResult::NotCheckable];
        yield '95 computed 0000263351' => ['95', '0000263351', CheckResult::NotCheckable];
        yield '95 computed 1635320117' => ['95', '1635320117', CheckResult::Invalid];
        yield '95 computed 0003863168' => ['95', '0003863168', CheckResult::Invalid];
        yield '99 Bundesbank 0068007003' => ['99', '0068007003', CheckResult::Valid];
        yield '99 Bundesbank 0847321750' => ['99', '0847321750', CheckResult::Valid];
        yield '99 computed 0397990185' => ['99', '0397990185', CheckResult::NotCheckable];
        yield '99 computed 0470433530' => ['99', '0470433530', CheckResult::NotCheckable];
        yield '99 computed 1635320117' => ['99', '1635320117', CheckResult::Invalid];
        yield '99 computed 0003863168' => ['99', '0003863168', CheckResult::Invalid];
        yield 'A2 Bundesbank 3456789019' => ['A2', '3456789019', CheckResult::Valid];
        yield 'A2 Bundesbank 5678901231' => ['A2', '5678901231', CheckResult::Valid];
        yield 'A2 Bundesbank 6789012348' => ['A2', '6789012348', CheckResult::Valid];
        yield 'A2 Bundesbank 3456789012' => ['A2', '3456789012', CheckResult::Valid];
        yield 'A2 Bundesbank 1234567890' => ['A2', '1234567890', CheckResult::Invalid];
        yield 'A2 Bundesbank 0123456789' => ['A2', '0123456789', CheckResult::Invalid];
        yield 'A2 computed 1635320117' => ['A2', '1635320117', CheckResult::Invalid];
        yield 'A2 computed 0003863168' => ['A2', '0003863168', CheckResult::Invalid];
        yield 'A6 Bundesbank 800048548' => ['A6', '800048548', CheckResult::Valid];
        yield 'A6 Bundesbank 0855000014' => ['A6', '0855000014', CheckResult::Valid];
        yield 'A6 Bundesbank 17' => ['A6', '17', CheckResult::Valid];
        yield 'A6 Bundesbank 55300030' => ['A6', '55300030', CheckResult::Valid];
        yield 'A6 Bundesbank 150178033' => ['A6', '150178033', CheckResult::Valid];
        yield 'A6 Bundesbank 600003555' => ['A6', '600003555', CheckResult::Valid];
        yield 'A6 Bundesbank 900291823' => ['A6', '900291823', CheckResult::Valid];
        yield 'A6 Bundesbank 860000817' => ['A6', '860000817', CheckResult::Invalid];
        yield 'A6 Bundesbank 810033652' => ['A6', '810033652', CheckResult::Invalid];
        yield 'A6 Bundesbank 305888' => ['A6', '305888', CheckResult::Invalid];
        yield 'A6 Bundesbank 200071280' => ['A6', '200071280', CheckResult::Invalid];
        yield 'A6 computed 1635320117' => ['A6', '1635320117', CheckResult::Invalid];
        yield 'A6 computed 0003863168' => ['A6', '0003863168', CheckResult::Invalid];
        yield 'C9 Bundesbank 3456789019' => ['C9', '3456789019', CheckResult::Valid];
        yield 'C9 Bundesbank 5678901231' => ['C9', '5678901231', CheckResult::Valid];
        yield 'C9 Bundesbank 0123456789' => ['C9', '0123456789', CheckResult::Valid];
        yield 'C9 Bundesbank 1234567890' => ['C9', '1234567890', CheckResult::Invalid];
        yield 'C9 Bundesbank 9012345678' => ['C9', '9012345678', CheckResult::Invalid];
        yield 'C9 computed 1635320117' => ['C9', '1635320117', CheckResult::Invalid];
        yield 'C9 computed 0003863168' => ['C9', '0003863168', CheckResult::Invalid];
    }

    /**
     * @return iterable<string, array{string, string, CheckResult}>
     */
    public static function edgeCases(): iterable
    {
        // 0001234650 gives the remainder 1 with the weights 2, 3, 4, 5, 6, 7 and 2 to 10.
        yield '06 remainder 1 gives check digit 0' => ['06', '0001234650', CheckResult::Valid];
        yield '10 remainder 1 gives check digit 0' => ['10', '0001234650', CheckResult::Valid];
        yield '11 remainder 1 gives check digit 9' => ['11', '0001234659', CheckResult::Valid];
        yield '11 remainder 1 rejects check digit 0' => ['11', '0001234650', CheckResult::Invalid];
        yield '16 remainder 1 accepts a repeated digit' => ['16', '0001234655', CheckResult::Valid];
        yield '16 remainder 1 accepts check digit 0' => ['16', '0001234650', CheckResult::Valid];
        yield '06 does not accept the repeated digit' => ['06', '0001234655', CheckResult::Invalid];

        // Method 02 rejects every check digit if the remainder is 1.
        foreach (range(0, 9) as $digit) {
            yield "02 remainder 1 with check digit {$digit}" => ['02', '000123465'.$digit, CheckResult::Invalid];
        }

        yield '13 valid only after adding the sub-account number 00' => ['13', '0001000009', CheckResult::Valid];
        yield '26 shifts account numbers starting with 00' => ['26', '0010000009', CheckResult::Valid];

        yield '08 below 60000 is not checked' => ['08', '59999', CheckResult::NotCheckable];
        yield '08 from 60000 is checked' => ['08', '60000', CheckResult::Invalid];
        yield '59 below 9 digits is not checked' => ['59', '99999999', CheckResult::NotCheckable];
        yield '59 from 9 digits is checked' => ['59', '100000000', CheckResult::Invalid];
        yield '78 8 digits are not checked' => ['78', '12345678', CheckResult::NotCheckable];
        yield '78 9 digits are checked' => ['78', '123456789', CheckResult::Invalid];
        yield '95 first range start' => ['95', '1', CheckResult::NotCheckable];
        yield '95 first range end' => ['95', '1999999', CheckResult::NotCheckable];
        yield '95 last range end' => ['95', '0989999999', CheckResult::NotCheckable];
        yield '95 after last range is checked' => ['95', '0990000000', CheckResult::Valid];
        yield '95 after last range with wrong check digit' => ['95', '0990000001', CheckResult::Invalid];
        yield '99 range start' => ['99', '0396000000', CheckResult::NotCheckable];
        yield '99 before range' => ['99', '0395999999', CheckResult::Invalid];
        yield '09 never checks' => ['09', '1234567890', CheckResult::NotCheckable];
    }

    public function test_it_creates_every_supported_method(): void
    {
        $methods = new CheckDigitMethods();

        foreach (CheckDigitMethods::supportedCodes() as $code) {
            self::assertTrue($methods->has($code), $code);
            self::assertSame($methods->get($code), $methods->get($code), 'methods are created once');
        }
    }

    public function test_it_throws_for_unsupported_methods(): void
    {
        self::assertFalse((new CheckDigitMethods())->has('E9'));

        $this->expectException(UnsupportedCheckDigitMethodException::class);
        $this->expectExceptionMessage('The check-digit method "E9" is not supported.');

        (new CheckDigitMethods())->get('E9');
    }

    public function test_product_transforms(): void
    {
        self::assertSame(16, ProductTransform::None->apply(16));
        self::assertSame(7, ProductTransform::CrossSum->apply(16));
        self::assertSame(6, ProductTransform::UnitDigit->apply(16));
        self::assertSame(1, WeightedSum::crossSum(10));
    }
}
