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
use BankAccount\Validation\CheckDigit\Conditional;
use BankAccount\Validation\CheckDigit\Exempt;
use BankAccount\Validation\CheckDigit\Method\EserMethod;
use BankAccount\Validation\CheckDigit\Method\Method13;
use BankAccount\Validation\CheckDigit\Method\Method17;
use BankAccount\Validation\CheckDigit\Method\Method21;
use BankAccount\Validation\CheckDigit\Method\Method24;
use BankAccount\Validation\CheckDigit\Method\Method25;
use BankAccount\Validation\CheckDigit\Method\Method26;
use BankAccount\Validation\CheckDigit\Method\Method41;
use BankAccount\Validation\CheckDigit\Method\Method50;
use BankAccount\Validation\CheckDigit\Method\Method61;
use BankAccount\Validation\CheckDigit\Method\Method63;
use BankAccount\Validation\CheckDigit\Method\Method76;
use BankAccount\Validation\CheckDigit\Method\MethodA5;
use BankAccount\Validation\CheckDigit\Method\MethodA6;
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\Modulus11Remainder;
use BankAccount\Validation\CheckDigit\NoCheck;
use BankAccount\Validation\CheckDigit\ProductTransform;
use BankAccount\Validation\CheckDigit\Ranges;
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
#[CoversClass(MethodA5::class)]
#[CoversClass(Method76::class)]
#[CoversClass(Method63::class)]
#[CoversClass(Method61::class)]
#[CoversClass(Method50::class)]
#[CoversClass(Method41::class)]
#[CoversClass(Method25::class)]
#[CoversClass(Method24::class)]
#[CoversClass(EserMethod::class)]
#[CoversClass(Method17::class)]
#[CoversClass(Method21::class)]
#[CoversClass(Method26::class)]
#[CoversClass(MethodA6::class)]
#[CoversClass(Modulus10::class)]
#[CoversClass(Modulus11::class)]
#[CoversClass(Modulus11Remainder::class)]
#[CoversClass(Ranges::class)]
#[CoversClass(Conditional::class)]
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
    public function test_methods_check_account_numbers(string $code, string $accountNumber, CheckResult $expected, string $bankCode = '12030000'): void
    {
        $result = (new CheckDigitMethods())->get($code)->check(AccountNumber::fromString($accountNumber), BankCode::fromString($bankCode));

        self::assertSame($expected, $result);
    }

    /**
     * Test account numbers from the Bundesbank document ("Bundesbank"), and examples computed with an independent
     * implementation for methods the document gives no test account numbers for ("computed").
     *
     * Methods 52, 53, B6 and C0 depend on the bank code; their test account numbers come with the bank code from the
     * Bundesbank document.
     *
     * @return iterable<string, array{0: string, 1: string, 2: CheckResult, 3?: string}>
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
        yield '13 computed 7340888752' => ['13', '7340888752', CheckResult::Valid];
        yield '13 computed 3726705791' => ['13', '3726705791', CheckResult::Valid];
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
        yield '24 Bundesbank 138301' => ['24', '138301', CheckResult::Valid];
        yield '24 Bundesbank 1306118605' => ['24', '1306118605', CheckResult::Valid];
        yield '24 Bundesbank 3307118608' => ['24', '3307118608', CheckResult::Valid];
        yield '24 Bundesbank 9307118603' => ['24', '9307118603', CheckResult::Valid];
        yield '25 Bundesbank 521382181' => ['25', '521382181', CheckResult::Valid];
        yield '31 Bundesbank 0263160165' => ['31', '0263160165', CheckResult::Valid];
        yield '31 Bundesbank 1000000524' => ['31', '1000000524', CheckResult::Valid];
        yield '31 Bundesbank 1000000583' => ['31', '1000000583', CheckResult::Valid];
        yield '41 Bundesbank 4013410024' => ['41', '4013410024', CheckResult::Valid];
        yield '41 Bundesbank 4016660195' => ['41', '4016660195', CheckResult::Valid];
        yield '41 Bundesbank 0166805317' => ['41', '0166805317', CheckResult::Valid];
        yield '41 Bundesbank 4019310079' => ['41', '4019310079', CheckResult::Valid];
        yield '41 Bundesbank 4019340829' => ['41', '4019340829', CheckResult::Valid];
        yield '41 Bundesbank 4019151002' => ['41', '4019151002', CheckResult::Valid];
        yield '41 Bundesbank 4019110008' => ['41', '4019110008', CheckResult::Valid];
        yield '50 Bundesbank 4000005001' => ['50', '4000005001', CheckResult::Valid];
        yield '50 Bundesbank 4444442001' => ['50', '4444442001', CheckResult::Valid];
        yield '52 Bundesbank 43001500 BLZ 13051172' => ['52', '43001500', CheckResult::Valid, '13051172'];
        yield '52 Bundesbank 48726458 BLZ 13051172' => ['52', '48726458', CheckResult::Valid, '13051172'];
        yield '52 Bundesbank 82335729 BLZ 13051172' => ['52', '82335729', CheckResult::Invalid, '13051172'];
        yield '52 Bundesbank 29837521 BLZ 13051172' => ['52', '29837521', CheckResult::Invalid, '13051172'];
        yield '53 Bundesbank 382432256 BLZ 16052072' => ['53', '382432256', CheckResult::Valid, '16052072'];
        yield '61 Bundesbank 2063099200' => ['61', '2063099200', CheckResult::Valid];
        yield '61 Bundesbank 0260760481' => ['61', '0260760481', CheckResult::Valid];
        yield '63 Bundesbank 0123456600' => ['63', '0123456600', CheckResult::Valid];
        yield '63 Bundesbank 0001234566' => ['63', '0001234566', CheckResult::Valid];
        yield '64 Bundesbank 1206473010' => ['64', '1206473010', CheckResult::Valid];
        yield '64 Bundesbank 5016511020' => ['64', '5016511020', CheckResult::Valid];
        yield '71 Bundesbank 7101234007' => ['71', '7101234007', CheckResult::Valid];
        yield '76 Bundesbank 0006543200' => ['76', '0006543200', CheckResult::Valid];
        yield '76 Bundesbank 9012345600' => ['76', '9012345600', CheckResult::Valid];
        yield '76 Bundesbank 7876543100' => ['76', '7876543100', CheckResult::Valid];
        yield '76 Bundesbank 0012345600' => ['76', '0012345600', CheckResult::Valid];
        yield '76 Bundesbank 0000123456' => ['76', '0000123456', CheckResult::Valid];
        yield '88 Bundesbank 2525259' => ['88', '2525259', CheckResult::Valid];
        yield '88 Bundesbank 1000500' => ['88', '1000500', CheckResult::Valid];
        yield '88 Bundesbank 90013000' => ['88', '90013000', CheckResult::Valid];
        yield '88 Bundesbank 92525253' => ['88', '92525253', CheckResult::Valid];
        yield '88 Bundesbank 99913003' => ['88', '99913003', CheckResult::Valid];
        yield '96 Bundesbank 0000254100' => ['96', '0000254100', CheckResult::Valid];
        yield '96 Bundesbank 9421000009' => ['96', '9421000009', CheckResult::Valid];
        yield '96 Bundesbank 0000000208' => ['96', '0000000208', CheckResult::Valid];
        yield '96 Bundesbank 0101115152' => ['96', '0101115152', CheckResult::Valid];
        yield '96 Bundesbank 0301204301' => ['96', '0301204301', CheckResult::Valid];
        yield '98 Bundesbank 9619439213' => ['98', '9619439213', CheckResult::Valid];
        yield '98 Bundesbank 3009800016' => ['98', '3009800016', CheckResult::Valid];
        yield '98 Bundesbank 9619509976' => ['98', '9619509976', CheckResult::Valid];
        yield '98 Bundesbank 5989800173' => ['98', '5989800173', CheckResult::Valid];
        yield '98 Bundesbank 9619319999' => ['98', '9619319999', CheckResult::Valid];
        yield '98 Bundesbank 6719430018' => ['98', '6719430018', CheckResult::Valid];
        yield '98 Bundesbank 9619608118' => ['98', '9619608118', CheckResult::Valid];
        yield 'A3 Bundesbank 1234567897' => ['A3', '1234567897', CheckResult::Valid];
        yield 'A3 Bundesbank 0123456782' => ['A3', '0123456782', CheckResult::Valid];
        yield 'A3 Bundesbank 9876543210' => ['A3', '9876543210', CheckResult::Valid];
        yield 'A3 Bundesbank 1234567890' => ['A3', '1234567890', CheckResult::Valid];
        yield 'A3 Bundesbank 0123456789' => ['A3', '0123456789', CheckResult::Valid];
        yield 'A3 Bundesbank 6543217890' => ['A3', '6543217890', CheckResult::Invalid];
        yield 'A3 Bundesbank 0543216789' => ['A3', '0543216789', CheckResult::Invalid];
        yield 'A5 Bundesbank 9941510001' => ['A5', '9941510001', CheckResult::Valid];
        yield 'A5 Bundesbank 9961230019' => ['A5', '9961230019', CheckResult::Valid];
        yield 'A5 Bundesbank 9380027210' => ['A5', '9380027210', CheckResult::Valid];
        yield 'A5 Bundesbank 9932290910' => ['A5', '9932290910', CheckResult::Valid];
        yield 'A5 Bundesbank 0000251437' => ['A5', '0000251437', CheckResult::Valid];
        yield 'A5 Bundesbank 0007948344' => ['A5', '0007948344', CheckResult::Valid];
        yield 'A5 Bundesbank 0000159590' => ['A5', '0000159590', CheckResult::Valid];
        yield 'A5 Bundesbank 0000051640' => ['A5', '0000051640', CheckResult::Valid];
        yield 'A5 Bundesbank 9941510002' => ['A5', '9941510002', CheckResult::Invalid];
        yield 'A5 Bundesbank 9961230020' => ['A5', '9961230020', CheckResult::Invalid];
        yield 'A5 Bundesbank 0000251438' => ['A5', '0000251438', CheckResult::Invalid];
        yield 'A5 Bundesbank 0007948345' => ['A5', '0007948345', CheckResult::Invalid];
        yield 'A7 Bundesbank 19010008' => ['A7', '19010008', CheckResult::Valid];
        yield 'A7 Bundesbank 19010438' => ['A7', '19010438', CheckResult::Valid];
        yield 'A7 Bundesbank 19010660' => ['A7', '19010660', CheckResult::Valid];
        yield 'A7 Bundesbank 19010876' => ['A7', '19010876', CheckResult::Valid];
        yield 'A7 Bundesbank 209010892' => ['A7', '209010892', CheckResult::Valid];
        yield 'A7 Bundesbank 209010893' => ['A7', '209010893', CheckResult::Invalid];
        yield 'B2 Bundesbank 0020012357' => ['B2', '0020012357', CheckResult::Valid];
        yield 'B2 Bundesbank 0080012345' => ['B2', '0080012345', CheckResult::Valid];
        yield 'B2 Bundesbank 0926801910' => ['B2', '0926801910', CheckResult::Valid];
        yield 'B2 Bundesbank 1002345674' => ['B2', '1002345674', CheckResult::Valid];
        yield 'B2 Bundesbank 8000990054' => ['B2', '8000990054', CheckResult::Valid];
        yield 'B2 Bundesbank 9000481805' => ['B2', '9000481805', CheckResult::Valid];
        yield 'B2 Bundesbank 0020012399' => ['B2', '0020012399', CheckResult::Invalid];
        yield 'B2 Bundesbank 0080012347' => ['B2', '0080012347', CheckResult::Invalid];
        yield 'B2 Bundesbank 0080012370' => ['B2', '0080012370', CheckResult::Invalid];
        yield 'B2 Bundesbank 0932100027' => ['B2', '0932100027', CheckResult::Invalid];
        yield 'B2 Bundesbank 3310123454' => ['B2', '3310123454', CheckResult::Invalid];
        yield 'B2 Bundesbank 8000990057' => ['B2', '8000990057', CheckResult::Invalid];
        yield 'B2 Bundesbank 8011000126' => ['B2', '8011000126', CheckResult::Invalid];
        yield 'B2 Bundesbank 9000481800' => ['B2', '9000481800', CheckResult::Invalid];
        yield 'B2 Bundesbank 9980480111' => ['B2', '9980480111', CheckResult::Invalid];
        yield 'B3 Bundesbank 1000000060' => ['B3', '1000000060', CheckResult::Valid];
        yield 'B3 Bundesbank 0000000140' => ['B3', '0000000140', CheckResult::Valid];
        yield 'B3 Bundesbank 0000000019' => ['B3', '0000000019', CheckResult::Valid];
        yield 'B3 Bundesbank 1002798417' => ['B3', '1002798417', CheckResult::Valid];
        yield 'B3 Bundesbank 8409915001' => ['B3', '8409915001', CheckResult::Valid];
        yield 'B3 Bundesbank 9635000101' => ['B3', '9635000101', CheckResult::Valid];
        yield 'B3 Bundesbank 9730200100' => ['B3', '9730200100', CheckResult::Valid];
        yield 'B3 Bundesbank 0002799899' => ['B3', '0002799899', CheckResult::Invalid];
        yield 'B3 Bundesbank 1000000111' => ['B3', '1000000111', CheckResult::Invalid];
        yield 'B3 Bundesbank 9635100101' => ['B3', '9635100101', CheckResult::Invalid];
        yield 'B3 Bundesbank 9730300100' => ['B3', '9730300100', CheckResult::Invalid];
        yield 'B6 Bundesbank 9110000000' => ['B6', '9110000000', CheckResult::Valid];
        yield 'B6 Bundesbank 0269876545' => ['B6', '0269876545', CheckResult::Valid];
        yield 'B6 Bundesbank 9111000000' => ['B6', '9111000000', CheckResult::Invalid];
        yield 'B6 Bundesbank 0269456780' => ['B6', '0269456780', CheckResult::Invalid];
        yield 'B6 Bundesbank 487310018 BLZ 80053782' => ['B6', '487310018', CheckResult::Valid, '80053782'];
        yield 'B6 Bundesbank 467310018 BLZ 80053762' => ['B6', '467310018', CheckResult::Invalid, '80053762'];
        yield 'B6 Bundesbank 477310018 BLZ 80053772' => ['B6', '477310018', CheckResult::Invalid, '80053772'];
        yield 'B7 Bundesbank 0700001529' => ['B7', '0700001529', CheckResult::Valid];
        yield 'B7 Bundesbank 0730000019' => ['B7', '0730000019', CheckResult::Valid];
        yield 'B7 Bundesbank 0001001008' => ['B7', '0001001008', CheckResult::Valid];
        yield 'B7 Bundesbank 0001057887' => ['B7', '0001057887', CheckResult::Valid];
        yield 'B7 Bundesbank 0001007222' => ['B7', '0001007222', CheckResult::Valid];
        yield 'B7 Bundesbank 0810011825' => ['B7', '0810011825', CheckResult::Valid];
        yield 'B7 Bundesbank 0800107653' => ['B7', '0800107653', CheckResult::Valid];
        yield 'B7 Bundesbank 0005922372' => ['B7', '0005922372', CheckResult::Valid];
        yield 'B7 Bundesbank 0001057886' => ['B7', '0001057886', CheckResult::Invalid];
        yield 'B7 Bundesbank 0003815570' => ['B7', '0003815570', CheckResult::Invalid];
        yield 'B7 Bundesbank 0005620516' => ['B7', '0005620516', CheckResult::Invalid];
        yield 'B7 Bundesbank 0740912243' => ['B7', '0740912243', CheckResult::Invalid];
        yield 'B7 Bundesbank 0893524479' => ['B7', '0893524479', CheckResult::Invalid];
        yield 'C0 Bundesbank 43001500 BLZ 13051172' => ['C0', '43001500', CheckResult::Valid, '13051172'];
        yield 'C0 Bundesbank 48726458 BLZ 13051172' => ['C0', '48726458', CheckResult::Valid, '13051172'];
        yield 'C0 Bundesbank 0082335729 BLZ 13051172' => ['C0', '0082335729', CheckResult::Valid, '13051172'];
        yield 'C0 Bundesbank 0734192657 BLZ 13051172' => ['C0', '0734192657', CheckResult::Valid, '13051172'];
        yield 'C0 Bundesbank 6932875274 BLZ 13051172' => ['C0', '6932875274', CheckResult::Valid, '13051172'];
        yield 'C0 Bundesbank 0132572975 BLZ 13051172' => ['C0', '0132572975', CheckResult::Invalid, '13051172'];
        yield 'C0 Bundesbank 3038752371 BLZ 13051172' => ['C0', '3038752371', CheckResult::Invalid, '13051172'];
        yield 'C7 Bundesbank 3500022' => ['C7', '3500022', CheckResult::Valid];
        yield 'C7 Bundesbank 38150900' => ['C7', '38150900', CheckResult::Valid];
        yield 'C7 Bundesbank 600103660' => ['C7', '600103660', CheckResult::Valid];
        yield 'C7 Bundesbank 39101181' => ['C7', '39101181', CheckResult::Valid];
        yield 'C7 Bundesbank 94012341' => ['C7', '94012341', CheckResult::Valid];
        yield 'C7 Bundesbank 5073321010' => ['C7', '5073321010', CheckResult::Valid];
        yield 'C7 Bundesbank 1234517892' => ['C7', '1234517892', CheckResult::Invalid];
        yield 'C7 Bundesbank 987614325' => ['C7', '987614325', CheckResult::Invalid];
        yield 'E3 Bundesbank 9290701' => ['E3', '9290701', CheckResult::Valid];
        yield 'E3 Bundesbank 539290858' => ['E3', '539290858', CheckResult::Valid];
        yield 'E3 Bundesbank 1501824' => ['E3', '1501824', CheckResult::Valid];
        yield 'E3 Bundesbank 1501832' => ['E3', '1501832', CheckResult::Valid];
        yield 'E3 Bundesbank 9290708' => ['E3', '9290708', CheckResult::Valid];
        yield 'E3 Bundesbank 539290854' => ['E3', '539290854', CheckResult::Valid];
        yield 'E3 Bundesbank 1501823' => ['E3', '1501823', CheckResult::Valid];
        yield 'E3 Bundesbank 1501831' => ['E3', '1501831', CheckResult::Valid];
        yield 'E3 Bundesbank 2345678909' => ['E3', '2345678909', CheckResult::Valid];
        yield 'E3 Bundesbank 5678901237' => ['E3', '5678901237', CheckResult::Valid];
        yield 'E3 Bundesbank 0123456789' => ['E3', '0123456789', CheckResult::Invalid];
        yield 'E3 Bundesbank 7414398260' => ['E3', '7414398260', CheckResult::Invalid];
        yield 'E4 Bundesbank 1501836' => ['E4', '1501836', CheckResult::Valid];
        yield 'E4 Bundesbank 9290702' => ['E4', '9290702', CheckResult::Valid];
        yield 'E4 Bundesbank 539290858' => ['E4', '539290858', CheckResult::Valid];
        yield 'E4 Bundesbank 1501824' => ['E4', '1501824', CheckResult::Valid];
        yield 'E4 Bundesbank 1501832' => ['E4', '1501832', CheckResult::Valid];
        yield 'E4 Bundesbank 9290701' => ['E4', '9290701', CheckResult::Valid];
        yield 'E4 Bundesbank 12345007' => ['E4', '12345007', CheckResult::Invalid];
        yield 'E4 Bundesbank 87654005' => ['E4', '87654005', CheckResult::Invalid];
        yield '24 computed 9687062586' => ['24', '9687062586', CheckResult::Invalid];
        yield '25 computed 0320822141' => ['25', '0320822141', CheckResult::Valid];
        yield '25 computed 0000956317' => ['25', '0000956317', CheckResult::Valid];
        yield '25 computed 0003068964' => ['25', '0003068964', CheckResult::Invalid];
        yield '31 computed 0054263434' => ['31', '0054263434', CheckResult::Invalid];
        yield '41 computed 0393187587' => ['41', '0393187587', CheckResult::Invalid];
        yield '50 computed 0621179860' => ['50', '0621179860', CheckResult::Invalid];
        yield '53 rejects 7 digits' => ['53', '0003297087', CheckResult::Invalid, '16052072'];
        yield '53 rejects 6 digits' => ['53', '0000618412', CheckResult::Invalid, '16052072'];
        yield '53 computed 0039710169 BLZ 16052072' => ['53', '0039710169', CheckResult::Invalid, '16052072'];
        yield '61 computed 0041093586' => ['61', '0041093586', CheckResult::Valid];
        yield '61 computed 0173440937' => ['61', '0173440937', CheckResult::Valid];
        yield '61 computed 0000084891' => ['61', '0000084891', CheckResult::Invalid];
        yield '63 computed 0000960569' => ['63', '0000960569', CheckResult::Valid];
        yield '63 computed 0316552976' => ['63', '0316552976', CheckResult::Valid];
        yield '63 computed 3660397374' => ['63', '3660397374', CheckResult::Invalid];
        yield '64 computed 7428167512' => ['64', '7428167512', CheckResult::Invalid];
        yield '71 computed 0294243409' => ['71', '0294243409', CheckResult::Valid];
        yield '71 computed 1551884377' => ['71', '1551884377', CheckResult::Valid];
        yield '71 computed 0093227198' => ['71', '0093227198', CheckResult::Invalid];
        yield '76 computed 2851937514' => ['76', '2851937514', CheckResult::Invalid];
        yield '88 computed 0048778986' => ['88', '0048778986', CheckResult::Invalid];
        yield '96 computed 6380969442' => ['96', '6380969442', CheckResult::Invalid];
        yield '98 computed 0045643878' => ['98', '0045643878', CheckResult::Invalid];
        yield 'A3 computed 0009741873' => ['A3', '0009741873', CheckResult::Invalid];
        yield 'A5 computed 0000497344' => ['A5', '0000497344', CheckResult::Invalid];
        yield 'A7 computed 7618056593' => ['A7', '7618056593', CheckResult::Invalid];
        yield 'B2 computed 0090146388' => ['B2', '0090146388', CheckResult::Invalid];
        yield 'B3 computed 0062134620' => ['B3', '0062134620', CheckResult::Invalid];
        yield 'B6 computed 0067155723' => ['B6', '0067155723', CheckResult::Invalid];
        yield 'B7 computed 0003332848' => ['B7', '0003332848', CheckResult::Invalid];
        yield 'C0 computed 0064053926 BLZ 13051172' => ['C0', '0064053926', CheckResult::Invalid, '13051172'];
        yield 'C7 computed 0092801572' => ['C7', '0092801572', CheckResult::Invalid];
        yield 'E3 computed 0000754646' => ['E3', '0000754646', CheckResult::Invalid];
        yield 'E4 computed 0184497570' => ['E4', '0184497570', CheckResult::Invalid];
        yield '96 computed 0009838969' => ['96', '0009838969', CheckResult::NotCheckable];
        yield 'B7 computed 0670092014' => ['B7', '0670092014', CheckResult::NotCheckable];
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: CheckResult, 3?: string}>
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
        yield '13 does not shift if positions 1 and 2 are not 0' => ['13', '6294919106', CheckResult::Invalid];
        yield '63 requires a 0 in position 1' => ['63', '8438570425', CheckResult::Invalid];
        yield '76 rejects account type 2' => ['76', '2845199088', CheckResult::Invalid];
        yield '76 remainder 10 is invalid' => ['76', '0430925918', CheckResult::Invalid];
        yield '25 remainder 1 with work digit 8' => ['25', '1818837080', CheckResult::Valid];
        yield '25 remainder 1 with work digit 5' => ['25', '1535757280', CheckResult::Invalid];
        yield '71 remainder 1 gives check digit 1' => ['71', '7594505051', CheckResult::Valid];
        yield 'A5 10 digits starting with 9 skip variant 2' => ['A5', '9858842996', CheckResult::Invalid];
        yield '52 rejects 9 digits' => ['52', '0123456789', CheckResult::Invalid, '13051172'];
        yield '52 rejects 7 digits' => ['52', '1000012', CheckResult::Invalid, '13051172'];
        yield '52 uses method 20 for 10 digits starting with 9' => ['52', '9311567318', CheckResult::Valid, '13051172'];
        yield 'C0 uses only method 20 without two leading zeros' => ['C0', '0185747833', CheckResult::Valid, '13051172'];
        yield 'B6 uses method 20 for 02691' => ['B6', '0269179879', CheckResult::Valid];
        yield 'B6 uses method 53 for 02690' => ['B6', '0269015981', CheckResult::Invalid];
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
