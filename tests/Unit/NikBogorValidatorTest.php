<?php

namespace Tests\Unit;

use App\Rules\KabupatenBogorNik;
use App\Support\NikBogorValidator;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class NikBogorValidatorTest extends TestCase
{
    /**
     * Test valid Kabupaten Bogor NIK returns true and correct status.
     */
    public function test_valid_kabupaten_bogor_nik_passes_validation(): void
    {
        $nik = '3201010101010001'; // 3201 + Cibinong (01)

        $this->assertTrue(NikBogorValidator::isKabupatenBogor($nik));

        $result = NikBogorValidator::validate($nik);
        $this->assertTrue($result['valid']);
        $this->assertTrue($result['is_kabupaten_bogor']);
        $this->assertSame('valid_kabupaten_bogor', $result['status']);
        $this->assertSame('3201', $result['region_code']);
        $this->assertSame('Kabupaten Bogor', $result['region_name']);
        $this->assertSame('01', $result['district_code']);
        $this->assertSame('Cibinong', $result['district_name']);
    }

    /**
     * Test Kota Bogor NIK (3271...) is rejected with specific region detection.
     */
    public function test_kota_bogor_nik_is_rejected_with_specific_status(): void
    {
        $nikKotaBogor = '3271010101010001';

        $this->assertFalse(NikBogorValidator::isKabupatenBogor($nikKotaBogor));

        $result = NikBogorValidator::validate($nikKotaBogor);
        $this->assertFalse($result['valid']);
        $this->assertFalse($result['is_kabupaten_bogor']);
        $this->assertSame('bukan_kabupaten_bogor', $result['status']);
        $this->assertSame('3271', $result['region_code']);
        $this->assertSame('Kota Bogor', $result['region_name']);
        $this->assertStringContainsString('Kota Bogor', $result['message']);
        $this->assertStringContainsString('3201', $result['message']);
    }

    /**
     * Test other non-Bogor NIKs (Depok 3276, Bekasi 3275, Jakarta 3171) are identified and rejected.
     */
    public function test_other_regions_are_rejected(): void
    {
        $nikDepok = '3276010101010001';
        $resultDepok = NikBogorValidator::validate($nikDepok);
        $this->assertFalse($resultDepok['valid']);
        $this->assertSame('bukan_kabupaten_bogor', $resultDepok['status']);
        $this->assertSame('Kota Depok', $resultDepok['region_name']);

        $nikJakarta = '3171010101010001';
        $resultJakarta = NikBogorValidator::validate($nikJakarta);
        $this->assertFalse($resultJakarta['valid']);
        $this->assertSame('bukan_kabupaten_bogor', $resultJakarta['status']);
        $this->assertSame('Kota Jakarta Pusat', $resultJakarta['region_name']);
    }

    /**
     * Test malformed NIK input (non-numeric, less than 16 digits, letters).
     */
    public function test_malformed_nik_returns_format_tidak_valid(): void
    {
        $invalidInputs = [
            '',
            '3201',
            '320101010101000', // 15 digits
            '32010101010100001', // 17 digits
            '320101010101000A',
            '3201-0101-010100',
        ];

        foreach ($invalidInputs as $input) {
            $this->assertFalse(NikBogorValidator::isKabupatenBogor($input), "Failed asserting false for input: {$input}");
            $result = NikBogorValidator::validate($input);
            $this->assertFalse($result['valid']);
            $this->assertSame('format_tidak_valid', $result['status']);
        }
    }

    /**
     * Test Laravel Validation Rule KabupatenBogorNik.
     */
    public function test_kabupaten_bogor_nik_rule_works_with_laravel_validator(): void
    {
        // Valid NIK
        $validatorValid = Validator::make(
            ['nik' => '3201041108050005'],
            ['nik' => ['required', new KabupatenBogorNik]]
        );
        $this->assertTrue($validatorValid->passes());

        // Kota Bogor NIK (3271)
        $validatorKota = Validator::make(
            ['nik' => '3271041108050005'],
            ['nik' => ['required', new KabupatenBogorNik]]
        );
        $this->assertFalse($validatorKota->passes());
        $this->assertStringContainsString('Kota Bogor', $validatorKota->errors()->first('nik'));
    }
}
