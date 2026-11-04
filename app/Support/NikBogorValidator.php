<?php

namespace App\Support;

class NikBogorValidator
{
    /**
     * Kode resmi 4 digit awal NIK untuk Kabupaten Bogor (Provinsi 32 Jawa Barat + Kab 01).
     */
    public const KABUPATEN_BOGOR_PREFIX = '3201';

    /**
     * Kode pembanding Kota Bogor (Provinsi 32 Jawa Barat + Kota 71).
     */
    public const KOTA_BOGOR_PREFIX = '3271';

    /**
     * Peta kode kabupaten / kota di Jawa Barat dan daerah tetangga untuk deteksi daerah asal.
     *
     * @var array<string, string>
     */
    protected const KNOWN_REGIONS = [
        '3201' => 'Kabupaten Bogor',
        '3271' => 'Kota Bogor',
        '3202' => 'Kabupaten Sukabumi',
        '3272' => 'Kota Sukabumi',
        '3203' => 'Kabupaten Cianjur',
        '3204' => 'Kabupaten Bandung',
        '3273' => 'Kota Bandung',
        '3205' => 'Kabupaten Garut',
        '3206' => 'Kabupaten Tasikmalaya',
        '3278' => 'Kota Tasikmalaya',
        '3207' => 'Kabupaten Ciamis',
        '3208' => 'Kabupaten Kuningan',
        '3209' => 'Kabupaten Cirebon',
        '3274' => 'Kota Cirebon',
        '3210' => 'Kabupaten Majalengka',
        '3211' => 'Kabupaten Sumedang',
        '3212' => 'Kabupaten Indramayu',
        '3213' => 'Kabupaten Subang',
        '3214' => 'Kabupaten Purwakarta',
        '3215' => 'Kabupaten Karawang',
        '3216' => 'Kabupaten Bekasi',
        '3275' => 'Kota Bekasi',
        '3217' => 'Kabupaten Bandung Barat',
        '3218' => 'Kabupaten Pangandaran',
        '3276' => 'Kota Depok',
        '3277' => 'Kota Cimahi',
        '3279' => 'Kota Banjar',
        // Wilayah Khusus Ibukota Jakarta
        '3171' => 'Kota Jakarta Pusat',
        '3172' => 'Kota Jakarta Utara',
        '3173' => 'Kota Jakarta Barat',
        '3174' => 'Kota Jakarta Selatan',
        '3175' => 'Kota Jakarta Timur',
        '3101' => 'Kabupaten Kepulauan Seribu',
        // Wilayah Banten
        '3671' => 'Kota Tangerang',
        '3674' => 'Kota Tangerang Selatan',
        '3603' => 'Kabupaten Tangerang',
        '3672' => 'Kota Cilegon',
        '3673' => 'Kota Serang',
        '3604' => 'Kabupaten Serang',
        '3601' => 'Kabupaten Pandeglang',
        '3602' => 'Kabupaten Lebak',
    ];

    /**
     * 40 Kecamatan di Kabupaten Bogor beserta kode 2 digitnya (digit ke-5 & 6 NIK).
     *
     * @var array<string, string>
     */
    protected const BOGOR_DISTRICTS = [
        '01' => 'Cibinong',
        '02' => 'Gunung Putri',
        '03' => 'Citeureup',
        '04' => 'Sukaraja',
        '05' => 'Babakan Madang',
        '06' => 'Jonggol',
        '07' => 'Cileungsi',
        '08' => 'Cariu',
        '09' => 'Sukamakmur',
        '10' => 'Parung',
        '11' => 'Gunung Sindur',
        '12' => 'Kemang',
        '13' => 'Bojonggede',
        '14' => 'Leuwiliang',
        '15' => 'Ciampea',
        '16' => 'Cibungbulang',
        '17' => 'Pamijahan',
        '18' => 'Rumpin',
        '19' => 'Jasinga',
        '20' => 'Nanggung',
        '21' => 'Cigudeg',
        '22' => 'Tenjo',
        '23' => 'Ciawi',
        '24' => 'Cisarua',
        '25' => 'Megamendung',
        '26' => 'Caringin',
        '27' => 'Cijeruk',
        '28' => 'Ciomas',
        '29' => 'Dramaga',
        '30' => 'Tamansari',
        '31' => 'Klapanunggal',
        '32' => 'Ciseeng',
        '33' => 'Rancabungur',
        '34' => 'Sukajaya',
        '35' => 'Tanjungsari',
        '36' => 'Tajurhalang',
        '37' => 'Cigombong',
        '38' => 'Leuwisadeng',
        '39' => 'Tenjolaya',
        '40' => 'Parung Panjang',
    ];

    /**
     * Mengecek apakah string NIK merupakan NIK resmi Kabupaten Bogor (panjang 16 digit dan diawali '3201').
     */
    public static function isKabupatenBogor(?string $nik): bool
    {
        if ($nik === null || strlen($nik) !== 16 || ! ctype_digit($nik)) {
            return false;
        }

        return str_starts_with($nik, self::KABUPATEN_BOGOR_PREFIX);
    }

    /**
     * Validasi komprehensif NIK untuk wilayah Kabupaten Bogor beserta identifikasi status wilayah.
     *
     * @return array{
     *     valid: bool,
     *     status: 'valid_kabupaten_bogor'|'bukan_kabupaten_bogor'|'format_tidak_valid',
     *     is_kabupaten_bogor: bool,
     *     region_code: string,
     *     region_name: string,
     *     district_code: ?string,
     *     district_name: ?string,
     *     message: string
     * }
     */
    public static function validate(?string $nik): array
    {
        $cleaned = is_string($nik) ? trim($nik) : '';

        // 1. Cek format numerik dan panjang 16 digit
        if (strlen($cleaned) !== 16 || ! ctype_digit($cleaned)) {
            return [
                'valid' => false,
                'status' => 'format_tidak_valid',
                'is_kabupaten_bogor' => false,
                'region_code' => '',
                'region_name' => 'Format Tidak Valid',
                'district_code' => null,
                'district_name' => null,
                'message' => 'Nomor Induk Kependudukan (NIK) harus berjumlah tepat 16 digit angka tanpa karakter lain.',
            ];
        }

        $regionCode = substr($cleaned, 0, 4);
        $regionName = self::getRegionNameByPrefix($regionCode);

        // 2. Cek apakah berawalan 3201 (Kabupaten Bogor)
        if ($regionCode !== self::KABUPATEN_BOGOR_PREFIX) {
            $contextMessage = match ($regionCode) {
                self::KOTA_BOGOR_PREFIX => 'NIK terdeteksi berasal dari Kota Bogor (Kode: 3271). Wilayah Kota Bogor berbeda dari Kabupaten Bogor. e-Voting Pilkada ini hanya untuk warga ber-KTP Kabupaten Bogor (Kode: 3201).',
                '3276' => 'NIK terdeteksi berasal dari Kota Depok (Kode: 3276), bukan Kabupaten Bogor (Kode: 3201).',
                '3275' => 'NIK terdeteksi berasal dari Kota Bekasi (Kode: 3275), bukan Kabupaten Bogor (Kode: 3201).',
                '3202' => 'NIK terdeteksi berasal dari Kabupaten Sukabumi (Kode: 3202), bukan Kabupaten Bogor (Kode: 3201).',
                default => "NIK terdeteksi berasal dari {$regionName} (Kode: {$regionCode}). e-Voting Pilkada ini hanya diperuntukkan bagi warga ber-KTP Kabupaten Bogor (Kode resmi NIK: 3201).",
            };

            return [
                'valid' => false,
                'status' => 'bukan_kabupaten_bogor',
                'is_kabupaten_bogor' => false,
                'region_code' => $regionCode,
                'region_name' => $regionName,
                'district_code' => null,
                'district_name' => null,
                'message' => $contextMessage,
            ];
        }

        // 3. NIK valid Kabupaten Bogor: ekstrak kecamatan
        $districtCode = substr($cleaned, 4, 2);
        $districtName = self::BOGOR_DISTRICTS[$districtCode] ?? null;

        $message = $districtName !== null
            ? "NIK valid terdaftar di Kabupaten Bogor, wilayah Kecamatan {$districtName} (Kode: 3201{$districtCode})."
            : 'NIK valid teridentifikasi sebagai wilayah Kabupaten Bogor (Kode: 3201).';

        return [
            'valid' => true,
            'status' => 'valid_kabupaten_bogor',
            'is_kabupaten_bogor' => true,
            'region_code' => self::KABUPATEN_BOGOR_PREFIX,
            'region_name' => 'Kabupaten Bogor',
            'district_code' => $districtCode,
            'district_name' => $districtName,
            'message' => $message,
        ];
    }

    /**
     * Mengembalikan nama wilayah berdasarkan prefix 4 digit NIK.
     */
    public static function getRegionNameByPrefix(string $prefix): string
    {
        if (isset(self::KNOWN_REGIONS[$prefix])) {
            return self::KNOWN_REGIONS[$prefix];
        }

        $provCode = substr($prefix, 0, 2);

        return match ($provCode) {
            '32' => "Jawa Barat (Kode {$prefix})",
            '31' => "DKI Jakarta (Kode {$prefix})",
            '36' => "Banten (Kode {$prefix})",
            '33' => "Jawa Tengah (Kode {$prefix})",
            '35' => "Jawa Timur (Kode {$prefix})",
            '34' => "DI Yogyakarta (Kode {$prefix})",
            default => "Luar Kabupaten Bogor (Kode {$prefix})",
        };
    }

    /**
     * Mengembalikan nama kecamatan di Kabupaten Bogor jika kode kecamatan cocok.
     */
    public static function getDistrictName(string $nik): ?string
    {
        if (! self::isKabupatenBogor($nik)) {
            return null;
        }

        $districtCode = substr($nik, 4, 2);

        return self::BOGOR_DISTRICTS[$districtCode] ?? null;
    }
}
