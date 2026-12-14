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
use BankAccount\Validation\CheckDigit\Method\Method29;
use BankAccount\Validation\CheckDigit\Method\Method41;
use BankAccount\Validation\CheckDigit\Method\Method50;
use BankAccount\Validation\CheckDigit\Method\Method51;
use BankAccount\Validation\CheckDigit\Method\Method56;
use BankAccount\Validation\CheckDigit\Method\Method57;
use BankAccount\Validation\CheckDigit\Method\Method61;
use BankAccount\Validation\CheckDigit\Method\Method63;
use BankAccount\Validation\CheckDigit\Method\Method68;
use BankAccount\Validation\CheckDigit\Method\Method74;
use BankAccount\Validation\CheckDigit\Method\Method75;
use BankAccount\Validation\CheckDigit\Method\Method76;
use BankAccount\Validation\CheckDigit\Method\Method93;
use BankAccount\Validation\CheckDigit\Method\MethodA4;
use BankAccount\Validation\CheckDigit\Method\MethodA5;
use BankAccount\Validation\CheckDigit\Method\MethodA6;
use BankAccount\Validation\CheckDigit\Method\MethodB5;
use BankAccount\Validation\CheckDigit\Method\MethodC5;
use BankAccount\Validation\CheckDigit\Method\MethodD7;
use BankAccount\Validation\CheckDigit\Method\MethodE0;
use BankAccount\Validation\CheckDigit\Modulus10;
use BankAccount\Validation\CheckDigit\Modulus11;
use BankAccount\Validation\CheckDigit\Modulus11Remainder;
use BankAccount\Validation\CheckDigit\Modulus7;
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
#[CoversClass(MethodE0::class)]
#[CoversClass(MethodD7::class)]
#[CoversClass(MethodC5::class)]
#[CoversClass(MethodB5::class)]
#[CoversClass(MethodA4::class)]
#[CoversClass(Method93::class)]
#[CoversClass(Method75::class)]
#[CoversClass(Method74::class)]
#[CoversClass(Method68::class)]
#[CoversClass(Method57::class)]
#[CoversClass(Method56::class)]
#[CoversClass(Method51::class)]
#[CoversClass(Method29::class)]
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
#[CoversClass(Modulus7::class)]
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
        yield '27 Bundesbank 2847169488' => ['27', '2847169488', CheckResult::Valid];
        yield '29 Bundesbank 3145863029' => ['29', '3145863029', CheckResult::Valid];
        yield '51 Bundesbank 0001156071' => ['51', '0001156071', CheckResult::Valid];
        yield '51 Bundesbank 0001156136' => ['51', '0001156136', CheckResult::Valid];
        yield '51 Bundesbank 0001156078' => ['51', '0001156078', CheckResult::Valid];
        yield '51 Bundesbank 0001234567' => ['51', '0001234567', CheckResult::Valid];
        yield '51 Bundesbank 340968' => ['51', '340968', CheckResult::Valid];
        yield '51 Bundesbank 201178' => ['51', '201178', CheckResult::Valid];
        yield '51 Bundesbank 1009588' => ['51', '1009588', CheckResult::Valid];
        yield '51 Bundesbank 0000156071' => ['51', '0000156071', CheckResult::Valid];
        yield '51 Bundesbank 101356073' => ['51', '101356073', CheckResult::Valid];
        yield '51 Bundesbank 0199100002' => ['51', '0199100002', CheckResult::Valid];
        yield '51 Bundesbank 0099100010' => ['51', '0099100010', CheckResult::Valid];
        yield '51 Bundesbank 2599100002' => ['51', '2599100002', CheckResult::Valid];
        yield '51 Bundesbank 0199100004' => ['51', '0199100004', CheckResult::Valid];
        yield '51 Bundesbank 2599100003' => ['51', '2599100003', CheckResult::Valid];
        yield '51 Bundesbank 3199204090' => ['51', '3199204090', CheckResult::Valid];
        yield '51 Bundesbank 0123412345' => ['51', '0123412345', CheckResult::Invalid];
        yield '51 Bundesbank 67493647' => ['51', '67493647', CheckResult::Invalid];
        yield '51 Bundesbank 0099345678' => ['51', '0099345678', CheckResult::Invalid];
        yield '51 Bundesbank 0099100110' => ['51', '0099100110', CheckResult::Invalid];
        yield '51 Bundesbank 0199100040' => ['51', '0199100040', CheckResult::Invalid];
        yield '56 Bundesbank 0290545005' => ['56', '0290545005', CheckResult::Valid];
        yield '56 Bundesbank 9718304037' => ['56', '9718304037', CheckResult::Valid];
        yield '57 Bundesbank 7500021766' => ['57', '7500021766', CheckResult::Valid];
        yield '57 Bundesbank 9400001734' => ['57', '9400001734', CheckResult::Valid];
        yield '57 Bundesbank 7800028282' => ['57', '7800028282', CheckResult::Valid];
        yield '57 Bundesbank 8100244186' => ['57', '8100244186', CheckResult::Valid];
        yield '57 Bundesbank 3251080371' => ['57', '3251080371', CheckResult::Valid];
        yield '57 Bundesbank 3891234567' => ['57', '3891234567', CheckResult::Valid];
        yield '57 Bundesbank 7777778800' => ['57', '7777778800', CheckResult::NotCheckable];
        yield '57 Bundesbank 5001050352' => ['57', '5001050352', CheckResult::NotCheckable];
        yield '57 Bundesbank 5045090090' => ['57', '5045090090', CheckResult::NotCheckable];
        yield '57 Bundesbank 1909700805' => ['57', '1909700805', CheckResult::Valid];
        yield '57 Bundesbank 9322111030' => ['57', '9322111030', CheckResult::Valid];
        yield '57 Bundesbank 7400060823' => ['57', '7400060823', CheckResult::Valid];
        yield '57 Bundesbank 0185125434' => ['57', '0185125434', CheckResult::Valid];
        yield '57 Bundesbank 5302707782' => ['57', '5302707782', CheckResult::Invalid];
        yield '57 Bundesbank 6412121212' => ['57', '6412121212', CheckResult::Invalid];
        yield '57 Bundesbank 1813499124' => ['57', '1813499124', CheckResult::Invalid];
        yield '57 Bundesbank 2206735010' => ['57', '2206735010', CheckResult::Invalid];
        yield '65 Bundesbank 1234567400' => ['65', '1234567400', CheckResult::Valid];
        yield '65 Bundesbank 1234567590' => ['65', '1234567590', CheckResult::Valid];
        yield '68 Bundesbank 8889654328' => ['68', '8889654328', CheckResult::Valid];
        yield '68 Bundesbank 987654324' => ['68', '987654324', CheckResult::Valid];
        yield '68 Bundesbank 987654328' => ['68', '987654328', CheckResult::Valid];
        yield '68 Bundesbank 400000000' => ['68', '400000000', CheckResult::NotCheckable];
        yield '74 Bundesbank 1016' => ['74', '1016', CheckResult::Valid];
        yield '74 Bundesbank 26260' => ['74', '26260', CheckResult::Valid];
        yield '74 Bundesbank 242243' => ['74', '242243', CheckResult::Valid];
        yield '74 Bundesbank 242248' => ['74', '242248', CheckResult::Valid];
        yield '74 Bundesbank 18002113' => ['74', '18002113', CheckResult::Valid];
        yield '74 Bundesbank 1821200043' => ['74', '1821200043', CheckResult::Valid];
        yield '74 Bundesbank 1015' => ['74', '1015', CheckResult::Valid];
        yield '74 Bundesbank 26263' => ['74', '26263', CheckResult::Valid];
        yield '74 Bundesbank 242241' => ['74', '242241', CheckResult::Valid];
        yield '74 Bundesbank 18002116' => ['74', '18002116', CheckResult::Valid];
        yield '74 Bundesbank 1821200047' => ['74', '1821200047', CheckResult::Valid];
        yield '74 Bundesbank 3456789012' => ['74', '3456789012', CheckResult::Valid];
        yield '74 Bundesbank 239314' => ['74', '239314', CheckResult::Valid];
        yield '74 Bundesbank 239319' => ['74', '239319', CheckResult::Valid];
        yield '74 Bundesbank 1011' => ['74', '1011', CheckResult::Invalid];
        yield '74 Bundesbank 26265' => ['74', '26265', CheckResult::Invalid];
        yield '74 Bundesbank 18002118' => ['74', '18002118', CheckResult::Invalid];
        yield '74 Bundesbank 6160000024' => ['74', '6160000024', CheckResult::Invalid];
        yield '74 Bundesbank 242249' => ['74', '242249', CheckResult::Invalid];
        yield '74 Bundesbank 1234567890' => ['74', '1234567890', CheckResult::Invalid];
        yield '91 Bundesbank 2974118000' => ['91', '2974118000', CheckResult::Valid];
        yield '91 Bundesbank 5281741000' => ['91', '5281741000', CheckResult::Valid];
        yield '91 Bundesbank 9952810000' => ['91', '9952810000', CheckResult::Valid];
        yield '91 Bundesbank 2974117000' => ['91', '2974117000', CheckResult::Valid];
        yield '91 Bundesbank 5281770000' => ['91', '5281770000', CheckResult::Valid];
        yield '91 Bundesbank 9952812000' => ['91', '9952812000', CheckResult::Valid];
        yield '91 Bundesbank 8840019000' => ['91', '8840019000', CheckResult::Valid];
        yield '91 Bundesbank 8840050000' => ['91', '8840050000', CheckResult::Valid];
        yield '91 Bundesbank 8840087000' => ['91', '8840087000', CheckResult::Valid];
        yield '91 Bundesbank 8840045000' => ['91', '8840045000', CheckResult::Valid];
        yield '91 Bundesbank 8840012000' => ['91', '8840012000', CheckResult::Valid];
        yield '91 Bundesbank 8840055000' => ['91', '8840055000', CheckResult::Valid];
        yield '91 Bundesbank 8840080000' => ['91', '8840080000', CheckResult::Valid];
        yield '91 Bundesbank 8840010000' => ['91', '8840010000', CheckResult::Invalid];
        yield '91 Bundesbank 8840057000' => ['91', '8840057000', CheckResult::Invalid];
        yield '93 Bundesbank 6714790000' => ['93', '6714790000', CheckResult::Valid];
        yield '93 Bundesbank 0000671479' => ['93', '0000671479', CheckResult::Valid];
        yield '93 Bundesbank 1277830000' => ['93', '1277830000', CheckResult::Valid];
        yield '93 Bundesbank 0000127783' => ['93', '0000127783', CheckResult::Valid];
        yield '93 Bundesbank 1277910000' => ['93', '1277910000', CheckResult::Valid];
        yield '93 Bundesbank 0000127791' => ['93', '0000127791', CheckResult::Valid];
        yield '93 Bundesbank 3067540000' => ['93', '3067540000', CheckResult::Valid];
        yield '93 Bundesbank 0000306754' => ['93', '0000306754', CheckResult::Valid];
        yield 'A4 Bundesbank 0004711173' => ['A4', '0004711173', CheckResult::Valid];
        yield 'A4 Bundesbank 0007093330' => ['A4', '0007093330', CheckResult::Valid];
        yield 'A4 Bundesbank 0004711172' => ['A4', '0004711172', CheckResult::Valid];
        yield 'A4 Bundesbank 0007093335' => ['A4', '0007093335', CheckResult::Valid];
        yield 'A4 Bundesbank 1199503010' => ['A4', '1199503010', CheckResult::Valid];
        yield 'A4 Bundesbank 8499421235' => ['A4', '8499421235', CheckResult::Valid];
        yield 'A4 Bundesbank 0000862342' => ['A4', '0000862342', CheckResult::Valid];
        yield 'A4 Bundesbank 8997710000' => ['A4', '8997710000', CheckResult::Valid];
        yield 'A4 Bundesbank 0664040000' => ['A4', '0664040000', CheckResult::Valid];
        yield 'A4 Bundesbank 0000905844' => ['A4', '0000905844', CheckResult::Valid];
        yield 'A4 Bundesbank 5030101099' => ['A4', '5030101099', CheckResult::Valid];
        yield 'A4 Bundesbank 0001123458' => ['A4', '0001123458', CheckResult::Valid];
        yield 'A4 Bundesbank 1299503117' => ['A4', '1299503117', CheckResult::Valid];
        yield 'A4 Bundesbank 0000399443' => ['A4', '0000399443', CheckResult::Invalid];
        yield 'A4 Bundesbank 0000553313' => ['A4', '0000553313', CheckResult::Invalid];
        yield 'A8 Bundesbank 7436661' => ['A8', '7436661', CheckResult::Valid];
        yield 'A8 Bundesbank 7436670' => ['A8', '7436670', CheckResult::Valid];
        yield 'A8 Bundesbank 1359100' => ['A8', '1359100', CheckResult::Valid];
        yield 'A8 Bundesbank 7436660' => ['A8', '7436660', CheckResult::Valid];
        yield 'A8 Bundesbank 7436678' => ['A8', '7436678', CheckResult::Valid];
        yield 'A8 Bundesbank 0003503398' => ['A8', '0003503398', CheckResult::Valid];
        yield 'A8 Bundesbank 0001340967' => ['A8', '0001340967', CheckResult::Valid];
        yield 'A8 Bundesbank 0199100002' => ['A8', '0199100002', CheckResult::Valid];
        yield 'A8 Bundesbank 0099100010' => ['A8', '0099100010', CheckResult::Valid];
        yield 'A8 Bundesbank 2599100002' => ['A8', '2599100002', CheckResult::Valid];
        yield 'A8 Bundesbank 0199100004' => ['A8', '0199100004', CheckResult::Valid];
        yield 'A8 Bundesbank 2599100003' => ['A8', '2599100003', CheckResult::Valid];
        yield 'A8 Bundesbank 3199204090' => ['A8', '3199204090', CheckResult::Valid];
        yield 'A8 Bundesbank 7436666' => ['A8', '7436666', CheckResult::Invalid];
        yield 'A8 Bundesbank 7436677' => ['A8', '7436677', CheckResult::Invalid];
        yield 'A8 Bundesbank 0003503391' => ['A8', '0003503391', CheckResult::Invalid];
        yield 'A8 Bundesbank 0001340966' => ['A8', '0001340966', CheckResult::Invalid];
        yield 'A8 Bundesbank 0099345678' => ['A8', '0099345678', CheckResult::Invalid];
        yield 'A8 Bundesbank 0099100110' => ['A8', '0099100110', CheckResult::Invalid];
        yield 'A8 Bundesbank 0199100040' => ['A8', '0199100040', CheckResult::Invalid];
        yield 'B1 Bundesbank 1434253150' => ['B1', '1434253150', CheckResult::Valid];
        yield 'B1 Bundesbank 2746315471' => ['B1', '2746315471', CheckResult::Valid];
        yield 'B1 Bundesbank 7414398260' => ['B1', '7414398260', CheckResult::Valid];
        yield 'B1 Bundesbank 8347251693' => ['B1', '8347251693', CheckResult::Valid];
        yield 'B1 Bundesbank 1501824' => ['B1', '1501824', CheckResult::Valid];
        yield 'B1 Bundesbank 1501832' => ['B1', '1501832', CheckResult::Valid];
        yield 'B1 Bundesbank 539290858' => ['B1', '539290858', CheckResult::Valid];
        yield 'B1 Bundesbank 7414398268' => ['B1', '7414398268', CheckResult::Valid];
        yield 'B1 Bundesbank 8347251699' => ['B1', '8347251699', CheckResult::Valid];
        yield 'B1 Bundesbank 0123456789' => ['B1', '0123456789', CheckResult::Invalid];
        yield 'B1 Bundesbank 2345678901' => ['B1', '2345678901', CheckResult::Invalid];
        yield 'B1 Bundesbank 5678901234' => ['B1', '5678901234', CheckResult::Invalid];
        yield 'B5 Bundesbank 0159006955' => ['B5', '0159006955', CheckResult::Valid];
        yield 'B5 Bundesbank 2000123451' => ['B5', '2000123451', CheckResult::Valid];
        yield 'B5 Bundesbank 1151043216' => ['B5', '1151043216', CheckResult::Valid];
        yield 'B5 Bundesbank 9000939033' => ['B5', '9000939033', CheckResult::Valid];
        yield 'B5 Bundesbank 0123456782' => ['B5', '0123456782', CheckResult::Valid];
        yield 'B5 Bundesbank 0130098767' => ['B5', '0130098767', CheckResult::Valid];
        yield 'B5 Bundesbank 1045000252' => ['B5', '1045000252', CheckResult::Valid];
        yield 'B5 Bundesbank 8347251693' => ['B5', '8347251693', CheckResult::Invalid];
        yield 'B5 Bundesbank 9000293707' => ['B5', '9000293707', CheckResult::Invalid];
        yield 'B5 Bundesbank 0159004165' => ['B5', '0159004165', CheckResult::Invalid];
        yield 'B5 Bundesbank 0023456787' => ['B5', '0023456787', CheckResult::Invalid];
        yield 'B5 Bundesbank 0056789018' => ['B5', '0056789018', CheckResult::Invalid];
        yield 'B5 Bundesbank 3045000333' => ['B5', '3045000333', CheckResult::Invalid];
        yield 'B8 Bundesbank 0734192657' => ['B8', '0734192657', CheckResult::Valid];
        yield 'B8 Bundesbank 6932875274' => ['B8', '6932875274', CheckResult::Valid];
        yield 'B8 Bundesbank 3145863029' => ['B8', '3145863029', CheckResult::Valid];
        yield 'B8 Bundesbank 2938692523' => ['B8', '2938692523', CheckResult::Valid];
        yield 'B8 Bundesbank 0132572975' => ['B8', '0132572975', CheckResult::Invalid];
        yield 'B8 Bundesbank 9000412340' => ['B8', '9000412340', CheckResult::Invalid];
        yield 'B8 Bundesbank 9310305011' => ['B8', '9310305011', CheckResult::Invalid];
        yield 'B8 Bundesbank 5432198760' => ['B8', '5432198760', CheckResult::NotCheckable];
        yield 'B8 Bundesbank 9070873333' => ['B8', '9070873333', CheckResult::NotCheckable];
        yield 'C2 Bundesbank 2394871426' => ['C2', '2394871426', CheckResult::Valid];
        yield 'C2 Bundesbank 4218461950' => ['C2', '4218461950', CheckResult::Valid];
        yield 'C2 Bundesbank 7352569148' => ['C2', '7352569148', CheckResult::Valid];
        yield 'C2 Bundesbank 5127485166' => ['C2', '5127485166', CheckResult::Valid];
        yield 'C2 Bundesbank 8738142564' => ['C2', '8738142564', CheckResult::Valid];
        yield 'C2 Bundesbank 0076543216' => ['C2', '0076543216', CheckResult::Valid];
        yield 'C2 Bundesbank 3456789012' => ['C2', '3456789012', CheckResult::Valid];
        yield 'C2 Bundesbank 9024675138' => ['C2', '9024675138', CheckResult::Valid];
        yield 'C2 Bundesbank 0328705282' => ['C2', '0328705282', CheckResult::Invalid];
        yield 'C2 Bundesbank 7352569145' => ['C2', '7352569145', CheckResult::Invalid];
        yield 'C2 Bundesbank 9024675131' => ['C2', '9024675131', CheckResult::Invalid];
        yield 'C5 Bundesbank 0000301168' => ['C5', '0000301168', CheckResult::Valid];
        yield 'C5 Bundesbank 0000302554' => ['C5', '0000302554', CheckResult::Valid];
        yield 'C5 Bundesbank 0300020050' => ['C5', '0300020050', CheckResult::Valid];
        yield 'C5 Bundesbank 0300566000' => ['C5', '0300566000', CheckResult::Valid];
        yield 'C5 Bundesbank 1000061378' => ['C5', '1000061378', CheckResult::Valid];
        yield 'C5 Bundesbank 1000061412' => ['C5', '1000061412', CheckResult::Valid];
        yield 'C5 Bundesbank 4450164064' => ['C5', '4450164064', CheckResult::Valid];
        yield 'C5 Bundesbank 4863476104' => ['C5', '4863476104', CheckResult::Valid];
        yield 'C5 Bundesbank 5000000028' => ['C5', '5000000028', CheckResult::Valid];
        yield 'C5 Bundesbank 5000000391' => ['C5', '5000000391', CheckResult::Valid];
        yield 'C5 Bundesbank 6450008149' => ['C5', '6450008149', CheckResult::Valid];
        yield 'C5 Bundesbank 6800001016' => ['C5', '6800001016', CheckResult::Valid];
        yield 'C5 Bundesbank 9000100012' => ['C5', '9000100012', CheckResult::Valid];
        yield 'C5 Bundesbank 9000210017' => ['C5', '9000210017', CheckResult::Valid];
        yield 'C5 Bundesbank 3060188103' => ['C5', '3060188103', CheckResult::Valid];
        yield 'C5 Bundesbank 3070402023' => ['C5', '3070402023', CheckResult::Valid];
        yield 'C5 Bundesbank 0000302589' => ['C5', '0000302589', CheckResult::Invalid];
        yield 'C5 Bundesbank 0000507336' => ['C5', '0000507336', CheckResult::Invalid];
        yield 'C5 Bundesbank 0302555000' => ['C5', '0302555000', CheckResult::Invalid];
        yield 'C5 Bundesbank 0302589000' => ['C5', '0302589000', CheckResult::Invalid];
        yield 'C5 Bundesbank 1000061457' => ['C5', '1000061457', CheckResult::Invalid];
        yield 'C5 Bundesbank 1000061498' => ['C5', '1000061498', CheckResult::Invalid];
        yield 'C5 Bundesbank 4864446015' => ['C5', '4864446015', CheckResult::Invalid];
        yield 'C5 Bundesbank 4865038012' => ['C5', '4865038012', CheckResult::Invalid];
        yield 'C5 Bundesbank 5000001028' => ['C5', '5000001028', CheckResult::Invalid];
        yield 'C5 Bundesbank 5000001075' => ['C5', '5000001075', CheckResult::Invalid];
        yield 'C5 Bundesbank 6450008150' => ['C5', '6450008150', CheckResult::Invalid];
        yield 'C5 Bundesbank 6542812818' => ['C5', '6542812818', CheckResult::Invalid];
        yield 'C5 Bundesbank 9000110012' => ['C5', '9000110012', CheckResult::Invalid];
        yield 'C5 Bundesbank 9000300310' => ['C5', '9000300310', CheckResult::Invalid];
        yield 'C5 Bundesbank 3081000783' => ['C5', '3081000783', CheckResult::Invalid];
        yield 'C5 Bundesbank 3081308871' => ['C5', '3081308871', CheckResult::Invalid];
        yield 'C8 Bundesbank 3456789019' => ['C8', '3456789019', CheckResult::Valid];
        yield 'C8 Bundesbank 5678901231' => ['C8', '5678901231', CheckResult::Valid];
        yield 'C8 Bundesbank 3456789012' => ['C8', '3456789012', CheckResult::Valid];
        yield 'C8 Bundesbank 0022007130' => ['C8', '0022007130', CheckResult::Valid];
        yield 'C8 Bundesbank 0123456789' => ['C8', '0123456789', CheckResult::Valid];
        yield 'C8 Bundesbank 0552071285' => ['C8', '0552071285', CheckResult::Valid];
        yield 'C8 Bundesbank 1234567890' => ['C8', '1234567890', CheckResult::Invalid];
        yield 'C8 Bundesbank 9012345678' => ['C8', '9012345678', CheckResult::Invalid];
        yield 'D0 Bundesbank 6100272324' => ['D0', '6100272324', CheckResult::Valid];
        yield 'D0 Bundesbank 6100273479' => ['D0', '6100273479', CheckResult::Valid];
        yield 'D0 Bundesbank 6100272885' => ['D0', '6100272885', CheckResult::Invalid];
        yield 'D0 Bundesbank 6100273377' => ['D0', '6100273377', CheckResult::Invalid];
        yield 'D0 Bundesbank 6100274012' => ['D0', '6100274012', CheckResult::Invalid];
        yield 'D2 Bundesbank 189912137' => ['D2', '189912137', CheckResult::Valid];
        yield 'D2 Bundesbank 235308215' => ['D2', '235308215', CheckResult::Valid];
        yield 'D2 Bundesbank 4455667784' => ['D2', '4455667784', CheckResult::Valid];
        yield 'D2 Bundesbank 1234567897' => ['D2', '1234567897', CheckResult::Valid];
        yield 'D2 Bundesbank 51181008' => ['D2', '51181008', CheckResult::Valid];
        yield 'D2 Bundesbank 71214205' => ['D2', '71214205', CheckResult::Valid];
        yield 'D2 Bundesbank 6414241' => ['D2', '6414241', CheckResult::Invalid];
        yield 'D2 Bundesbank 179751314' => ['D2', '179751314', CheckResult::Invalid];
        yield 'D6 Bundesbank 3409' => ['D6', '3409', CheckResult::Valid];
        yield 'D6 Bundesbank 585327' => ['D6', '585327', CheckResult::Valid];
        yield 'D6 Bundesbank 1650513' => ['D6', '1650513', CheckResult::Valid];
        yield 'D6 Bundesbank 3601671056' => ['D6', '3601671056', CheckResult::Valid];
        yield 'D6 Bundesbank 4402001046' => ['D6', '4402001046', CheckResult::Valid];
        yield 'D6 Bundesbank 6100268241' => ['D6', '6100268241', CheckResult::Valid];
        yield 'D6 Bundesbank 7001000681' => ['D6', '7001000681', CheckResult::Valid];
        yield 'D6 Bundesbank 9000111105' => ['D6', '9000111105', CheckResult::Valid];
        yield 'D6 Bundesbank 9001291005' => ['D6', '9001291005', CheckResult::Valid];
        yield 'D6 Bundesbank 7004017653' => ['D6', '7004017653', CheckResult::Invalid];
        yield 'D6 Bundesbank 9002720007' => ['D6', '9002720007', CheckResult::Invalid];
        yield 'D6 Bundesbank 9017483524' => ['D6', '9017483524', CheckResult::Invalid];
        yield 'D7 Bundesbank 0500018205' => ['D7', '0500018205', CheckResult::Valid];
        yield 'D7 Bundesbank 0230103715' => ['D7', '0230103715', CheckResult::Valid];
        yield 'D7 Bundesbank 0301000434' => ['D7', '0301000434', CheckResult::Valid];
        yield 'D7 Bundesbank 0330035104' => ['D7', '0330035104', CheckResult::Valid];
        yield 'D7 Bundesbank 0420001202' => ['D7', '0420001202', CheckResult::Valid];
        yield 'D7 Bundesbank 0134637709' => ['D7', '0134637709', CheckResult::Valid];
        yield 'D7 Bundesbank 0201005939' => ['D7', '0201005939', CheckResult::Valid];
        yield 'D7 Bundesbank 0602006999' => ['D7', '0602006999', CheckResult::Valid];
        yield 'D7 Bundesbank 0501006102' => ['D7', '0501006102', CheckResult::Invalid];
        yield 'D7 Bundesbank 0231307867' => ['D7', '0231307867', CheckResult::Invalid];
        yield 'D7 Bundesbank 0301005331' => ['D7', '0301005331', CheckResult::Invalid];
        yield 'D7 Bundesbank 0330034104' => ['D7', '0330034104', CheckResult::Invalid];
        yield 'D7 Bundesbank 0420001302' => ['D7', '0420001302', CheckResult::Invalid];
        yield 'D7 Bundesbank 0135638809' => ['D7', '0135638809', CheckResult::Invalid];
        yield 'D7 Bundesbank 0202005939' => ['D7', '0202005939', CheckResult::Invalid];
        yield 'D7 Bundesbank 0601006977' => ['D7', '0601006977', CheckResult::Invalid];
        yield 'D8 Bundesbank 1403414848' => ['D8', '1403414848', CheckResult::Valid];
        yield 'D8 Bundesbank 6800000439' => ['D8', '6800000439', CheckResult::Valid];
        yield 'D8 Bundesbank 6899999954' => ['D8', '6899999954', CheckResult::Valid];
        yield 'D8 Bundesbank 3012084101' => ['D8', '3012084101', CheckResult::Invalid];
        yield 'D8 Bundesbank 1062813622' => ['D8', '1062813622', CheckResult::Invalid];
        yield 'D8 Bundesbank 0000260986' => ['D8', '0000260986', CheckResult::Invalid];
        yield 'E0 Bundesbank 1234568013' => ['E0', '1234568013', CheckResult::Valid];
        yield 'E0 Bundesbank 1534568010' => ['E0', '1534568010', CheckResult::Valid];
        yield 'E0 Bundesbank 2610015' => ['E0', '2610015', CheckResult::Valid];
        yield 'E0 Bundesbank 8741013011' => ['E0', '8741013011', CheckResult::Valid];
        yield 'E0 Bundesbank 1234769013' => ['E0', '1234769013', CheckResult::Invalid];
        yield 'E0 Bundesbank 2710014' => ['E0', '2710014', CheckResult::Invalid];
        yield 'E0 Bundesbank 9741015011' => ['E0', '9741015011', CheckResult::Invalid];
        yield '75 computed 0000302497' => ['75', '0000302497', CheckResult::Valid];
        yield '75 computed 0246934068' => ['75', '0246934068', CheckResult::Valid];
        yield '75 computed 0928104874' => ['75', '0928104874', CheckResult::Valid];
        yield '27 computed 4425077874' => ['27', '4425077874', CheckResult::Invalid];
        yield '29 computed 6388343274' => ['29', '6388343274', CheckResult::Invalid];
        yield '56 computed 5972057513' => ['56', '5972057513', CheckResult::Invalid];
        yield '65 computed 1729513617' => ['65', '1729513617', CheckResult::Invalid];
        yield '68 computed 2083486417' => ['68', '2083486417', CheckResult::Invalid];
        yield '75 computed 3259984553' => ['75', '3259984553', CheckResult::Invalid];
        yield '93 computed 7306434339' => ['93', '7306434339', CheckResult::Invalid];
        yield 'D7 computed 6529114043' => ['D7', '6529114043', CheckResult::Invalid];
        yield 'E0 computed 8208362106' => ['E0', '8208362106', CheckResult::Invalid];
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
        yield '27 uses method 00 below 1000000000' => ['27', '0917447245', CheckResult::Valid];
        yield '27 uses method 29 from 1000000000' => ['27', '1194965011', CheckResult::Valid];
        yield '56 result 10 gives 7 for 10 digits starting with 9' => ['56', '9101832737', CheckResult::Valid];
        yield '56 result 10 is invalid otherwise' => ['56', '8077190890', CheckResult::Invalid];
        yield '57 starting with 00 is invalid' => ['57', '0012345678', CheckResult::Invalid];
        yield '68 10 digits need a 9 in position 4' => ['68', '1703648003', CheckResult::Invalid];
        yield '68 valid only without positions 3 and 4' => ['68', '0178427525', CheckResult::Valid];
        yield '68 variant 2 with only zeros left' => ['68', '0010000000', CheckResult::Valid];
        yield '68 below 6 digits is invalid' => ['68', '12345', CheckResult::Invalid];
        yield '74 rejects a single digit' => ['74', '7', CheckResult::Invalid];
        yield 'C5 outside all ranges' => ['C5', '2000000000', CheckResult::Invalid];
        yield 'C5 7 digits are outside all ranges' => ['C5', '1000000', CheckResult::Invalid];
        yield 'D0 does not check 57' => ['D0', '5712345678', CheckResult::NotCheckable];
        yield 'D8 below 8 digits is invalid' => ['D8', '1234567', CheckResult::Invalid];
        yield 'D8 8 and 9 digits are not checked' => ['D8', '12345678', CheckResult::NotCheckable];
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
