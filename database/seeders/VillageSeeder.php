<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\District;
use App\Models\PollingStation;
use App\Models\Village;
use App\Models\Voter;
use Illuminate\Database\Seeder;

class VillageSeeder extends Seeder
{
    /**
     * Master village names grouped by Kecamatan.
     *
     * @return array<string, array<int, string>>
     */
    public static function getVillagesByKecamatan(): array
    {
        return [
            'Cibinong' => [
                'Kelurahan Cibinong', 'Kelurahan Cirimekar', 'Kelurahan Ciriung', 'Kelurahan Harapan Jaya',
                'Kelurahan Karadenan', 'Kelurahan Nanggewer', 'Kelurahan Nanggewer Mekar', 'Kelurahan Pabuaran',
                'Kelurahan Pabuaran Mekar', 'Kelurahan Pakansari', 'Kelurahan Pondok Rajeg', 'Kelurahan Sukahati',
                'Kelurahan Tengah',
            ],
            'Gunung Putri' => [
                'Desa Gunung Putri', 'Desa Bojong Kulur', 'Desa Bojong Nangka', 'Desa Ciangsana',
                'Desa Cicadas', 'Desa Cikeas Udik', 'Desa Karanggan', 'Desa Nagrak', 'Desa Tlajung Udik', 'Desa Wanaherang',
            ],
            'Citeureup' => [
                'Desa Citeureup', 'Desa Gunungsari', 'Desa Hambalang', 'Desa Karang Asem Timur',
                'Desa Leuwinutug', 'Desa Pasir Mukti', 'Desa Puspasari', 'Desa Sanja', 'Desa Sukahati',
                'Desa Tajur', 'Desa Tangkil', 'Desa Tarikolot', 'Kelurahan Karang Asem Barat', 'Kelurahan Puspanegara',
            ],
            'Sukaraja' => [
                'Desa Sukaraja', 'Desa Cadas Ngampar', 'Desa Cijujung', 'Desa Cikeas', 'Desa Cibanon',
                'Desa Cilebut Barat', 'Desa Cilebut Timur', 'Desa Cimandala', 'Desa Gunung Geulis',
                'Desa Nagrak', 'Desa Pasir Jambu', 'Desa Pasirlaja', 'Desa Sukatani',
            ],
            'Babakan Madang' => [
                'Desa Babakan Madang', 'Desa Bojong Koneng', 'Desa Cijayanti', 'Desa Cipambuan',
                'Desa Citaringgul', 'Desa Kadumangu', 'Desa Karang Tengah', 'Desa Sentul', 'Desa Sumur Batu',
            ],
            'Jonggol' => [
                'Desa Jonggol', 'Desa Balekambang', 'Desa Bendungan', 'Desa Cibodas',
                'Desa Singajaya', 'Desa Singasari', 'Desa Sirnagalih', 'Desa Sukagalih',
                'Desa Sukamaju', 'Desa Sukasirna', 'Desa Weninggalih', 'Desa Sukanegara', 'Desa Sukajaya', 'Desa Sukamulya',
            ],
            'Cileungsi' => [
                'Desa Cileungsi', 'Desa Cileungsi Kidul', 'Desa Cipenjo', 'Desa Cipeucang',
                'Desa Dayeuh', 'Desa Gandoang', 'Desa Jatisari', 'Desa Limus Nunggal',
                'Desa Mampir', 'Desa Mekarsari', 'Desa Pasir Angin', 'Desa Setu Sari',
            ],
            'Cariu' => [
                'Desa Cariu', 'Desa Babakan Raden', 'Desa Bantar Kuning', 'Desa Cibatu Tiga',
                'Desa Cikutamukti', 'Desa Karya Mekar', 'Desa Kuta Mekar', 'Desa Mekarwangi', 'Desa Sukajadi', 'Desa Tegal Panjang',
            ],
            'Sukamakmur' => [
                'Desa Sukamakmur', 'Desa Cibadak', 'Desa Pabuaran', 'Desa Sirnajaya',
                'Desa Sukadamai', 'Desa Sukaharja', 'Desa Sukamulya', 'Desa Sukaresmi', 'Desa Sukawangi', 'Desa Wargajaya',
            ],
            'Klapanunggal' => [
                'Desa Klapanunggal', 'Desa Bantarjati', 'Desa Bojong', 'Desa Cikahuripan',
                'Desa Kembang Kuning', 'Desa Leuwikaret', 'Desa Ligarmukti', 'Desa Lulut', 'Desa Nambo',
            ],
            'Tanjungsari' => [
                'Desa Tanjungsari', 'Desa Antajaya', 'Desa Buanajaya', 'Desa Cibadak',
                'Desa Pasir Tanjung', 'Desa Selawangi', 'Desa Sirnarasa', 'Desa Sirnasari', 'Desa Sukarasa', 'Desa Tanjungrasa',
            ],
            'Bojonggede' => [
                'Desa Bojonggede', 'Desa Bojong Baru', 'Desa Cimanggis', 'Desa Kedung Waringin',
                'Desa Ragajaya', 'Desa Rawa Panjang', 'Desa Susukan', 'Desa Waringin Jaya', 'Kelurahan Pabuaran',
            ],
            'Leuwiliang' => [
                'Desa Leuwiliang', 'Desa Barengkok', 'Desa Cibeber I', 'Desa Cibeber II',
                'Desa Karacak', 'Desa Karyasari', 'Desa Karehkel', 'Desa Leuwimekar', 'Desa Pabangbon', 'Desa Purasari', 'Desa Puraseda',
            ],
            'Ciampea' => [
                'Desa Ciampea', 'Desa Bojong Jengkol', 'Desa Bojong Rangkas', 'Desa Benteng',
                'Desa Ciampea Udik', 'Desa Cibadak', 'Desa Cibanteng', 'Desa Cibuntu',
                'Desa Cicadas', 'Desa Cinangka', 'Desa Tegal Waru', 'Desa Cihideung Ilir', 'Desa Cihideung Udik',
            ],
            'Cibungbulang' => [
                'Desa Cibatok I', 'Desa Cibatok II', 'Desa Cijujung', 'Desa Cimanggu I',
                'Desa Cimanggu II', 'Desa Dukuh', 'Desa Galuga', 'Desa Girimulya',
                'Desa Leuweung Kolot', 'Desa Situ Udik', 'Desa Sukamaju', 'Desa Ciaruteun Ilir',
                'Desa Ciaruteun Udik', 'Desa Gunung Picung', 'Desa Situ Gede',
            ],
            'Pamijahan' => [
                'Desa Pamijahan', 'Desa Ciasihan', 'Desa Ciasmara', 'Desa Cibening',
                'Desa Cibitung Kulon', 'Desa Cibitung Wetan', 'Desa Cibunian', 'Desa Cimayang',
                'Desa Gunungsari', 'Desa Gunung Bunder I', 'Desa Gunung Bunder II', 'Desa Gunung Menyan',
                'Desa Gunung Picung', 'Desa Pasarean', 'Desa Purwabakti',
            ],
            'Rumpin' => [
                'Desa Rumpin', 'Desa Cibodas', 'Desa Cidokom', 'Desa Cipinang',
                'Desa Gobang', 'Desa Kampung Sawah', 'Desa Kertajaya', 'Desa Leuwibatu',
                'Desa Mekar Sari', 'Desa Rabak', 'Desa Sukamulya', 'Desa Sukasari', 'Desa Tamansari', 'Desa Mekar Jaya',
            ],
            'Jasinga' => [
                'Desa Jasinga', 'Desa Bagoang', 'Desa Barengkok', 'Desa Cikopomayak',
                'Desa Curug', 'Desa Jugala Jaya', 'Desa Kalangsari', 'Desa Koleang',
                'Desa Neglasari', 'Desa Pamagersari', 'Desa Pangaur', 'Desa Pangradin',
                'Desa Setiawangi', 'Desa Sipak', 'Desa Tegal Wangi', 'Desa Wirajaya',
            ],
            'Parung' => [
                'Desa Parung', 'Desa Bojong Indah', 'Desa Bojong Sempu', 'Desa Cogreg',
                'Desa Iwul', 'Desa Jabon Mekar', 'Desa Pamagersari', 'Desa Waru', 'Desa Warujaya',
            ],
            'Gunung Sindur' => [
                'Desa Gunung Sindur', 'Desa Cibadung', 'Desa Cidokom', 'Desa Curug',
                'Desa Jampang', 'Desa Pabuaran', 'Desa Padurenan', 'Desa Pengasinan', 'Desa Rawakalong',
            ],
            'Kemang' => [
                'Desa Kemang', 'Desa Bojong', 'Desa Pondok Udik', 'Desa Pabuaran',
                'Desa Parakan Jaya', 'Desa Semplak Barat', 'Desa Tegal', 'Kelurahan Atang Senjaya',
            ],
            'Ciawi' => [
                'Desa Ciawi', 'Desa Banjar Wangi', 'Desa Banjar Waru', 'Desa Bendungan',
                'Desa Bitung Sari', 'Desa Bojong Murni', 'Desa Cileungsi', 'Desa Citapen',
                'Desa Jambu Luwuk', 'Desa Pandansari', 'Desa Teluk Pinang', 'Desa Cibedug', 'Desa Seuseupan',
            ],
            'Cisarua' => [
                'Desa Cisarua', 'Desa Batu Layang', 'Desa Cibeureum', 'Desa Cilember',
                'Desa Kopo', 'Desa Leuwimalang', 'Desa Tugu Selatan', 'Desa Tugu Utara',
                'Desa Jogjogan', 'Kelurahan Cisarua',
            ],
            'Megamendung' => [
                'Desa Megamendung', 'Desa Cipayung Datar', 'Desa Cipayung Girang', 'Desa Gadog',
                'Desa Kuta', 'Desa Sukagalih', 'Desa Sukakarya', 'Desa Sukamahi',
                'Desa Sukamaju', 'Desa Sukamanah', 'Desa Pasir Angin', 'Desa Sukaresmi',
            ],
            'Caringin' => [
                'Desa Caringin', 'Desa Ciderum', 'Desa Ciherang Pondok', 'Desa Cinagara',
                'Desa Lemah Duhur', 'Desa Muara Jaya', 'Desa Pancawati', 'Desa Pasir Buncir',
                'Desa Pasir Muncang', 'Desa Tangkil', 'Desa Cimande', 'Desa Cimande Hilir',
            ],
            'Cijeruk' => [
                'Desa Cijeruk', 'Desa Cibalung', 'Desa Cipelang', 'Desa Cipicung',
                'Desa Palasari', 'Desa Sukaharja', 'Desa Tajur Halang', 'Desa Tanjungsari', 'Desa Warung Menteng',
            ],
            'Ciomas' => [
                'Desa Ciomas', 'Desa Ciomas Rahayu', 'Desa Kota Batu', 'Desa Laladon',
                'Desa Mekarjaya', 'Desa Pagelaran', 'Desa Parakan', 'Desa Sukaharja',
                'Desa Sukamakmur', 'Kelurahan Padasuka',
            ],
            'Dramaga' => [
                'Desa Dramaga', 'Desa Babakan', 'Desa Ciherang', 'Desa Cikarawang',
                'Desa Neglasari', 'Desa Petir', 'Desa Purwasari', 'Desa Sukadamai', 'Desa Sukawening', 'Desa Sinarsari',
            ],
            'Tamansari' => [
                'Desa Tamansari', 'Desa Pasireurih', 'Desa Sirnagalih', 'Desa Sukajadi',
                'Desa Sukajaya', 'Desa Sukaluyu', 'Desa Sukamantri', 'Desa Sukaresmi',
            ],
            'Cigombong' => [
                'Desa Cigombong', 'Desa Ciadeg', 'Desa Ciburayut', 'Desa Ciburuy',
                'Desa Cisalada', 'Desa Pasirjaya', 'Desa Srogol', 'Desa Tugujaya', 'Desa Watesjaya',
            ],
            'Nanggung' => [
                'Desa Nanggung', 'Desa Bantar Karet', 'Desa Cisarua', 'Desa Curug Bitung',
                'Desa Hambaro', 'Desa Kalong Liud', 'Desa Malasari', 'Desa Pangkal Jaya',
                'Desa Sukaluyu', 'Desa Sukamaju', 'Desa Cisarua Hilir',
            ],
            'Cigudeg' => [
                'Desa Cigudeg', 'Desa Argapura', 'Desa Bangunjaya', 'Desa Banyu Asih',
                'Desa Banyu Resmi', 'Desa Banyu Wangi', 'Desa Batu Jajar', 'Desa Bunar',
                'Desa Mekarjaya', 'Desa Rengasjajar', 'Desa Sukamaju', 'Desa Sukaraksa',
                'Desa Tarikolot', 'Desa Tegallega', 'Desa Wargajaya',
            ],
            'Tenjo' => [
                'Desa Tenjo', 'Desa Babakan', 'Desa Batok', 'Desa Bojong',
                'Desa Cilaku', 'Desa Ciomas', 'Desa Singabraja', 'Desa Tapos', 'Desa Bojong Baru',
            ],
            'Parung Panjang' => [
                'Desa Parung Panjang', 'Desa Cibunar', 'Desa Cikuda', 'Desa Dago',
                'Desa Gintung Cilejet', 'Desa Gorowong', 'Desa Jagabaya', 'Desa Jagabita',
                'Desa Kabasiran', 'Desa Lumpang', 'Desa Pingku',
            ],
            'Sukajaya' => [
                'Desa Sukajaya', 'Desa Cileuksa', 'Desa Cisarua', 'Desa Harkatjaya',
                'Desa Kiarasari', 'Desa Kiarapandak', 'Desa Pasir Madang', 'Desa Sipayung',
                'Desa Sukamulya', 'Desa Urug', 'Desa Jayarahaja',
            ],
            'Tenjolaya' => [
                'Desa Tenjolaya', 'Desa Cibitung Tengah', 'Desa Cinangneng', 'Desa Gunung Malang',
                'Desa Gunung Mulya', 'Desa Situ Daun', 'Desa Tapos I', 'Desa Tapos II',
            ],
            'Tajurhalang' => [
                'Desa Tajurhalang', 'Desa Citayam', 'Desa Kalisuren', 'Desa Nanggerang',
                'Desa Sukmajaya', 'Desa Tonjong', 'Desa Sasakpanjang',
            ],
            'Ciseeng' => [
                'Desa Ciseeng', 'Desa Babakan', 'Desa Cibeuteung Muara', 'Desa Cibeuteung Udik',
                'Desa Cibentang', 'Desa Cihoe', 'Desa Karihkil', 'Desa Kuripan', 'Desa Parigi Mekar', 'Desa Putat Nutug',
            ],
            'Rancabungur' => [
                'Desa Rancabungur', 'Desa Bantarjaya', 'Desa Bantarsari', 'Desa Candali',
                'Desa Mekarsari', 'Desa Pasirgaok', 'Desa Cimulang',
            ],
            'Leuwisadeng' => [
                'Desa Leuwisadeng', 'Desa Babakan Sadeng', 'Desa Kalong I', 'Desa Kalong II',
                'Desa Sadeng', 'Desa Sadengkolot', 'Desa Sibanteng', 'Desa Wangun Jaya',
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $villagesByKecamatan = self::getVillagesByKecamatan();

        $candidateArchetypes = [
            [
                'kades' => 'H. Suherman Sasmita',
                'wakades' => 'Drs. Mulyadi Saputra',
                'vision' => 'Mewujudkan Desa yang Maju, Transparan, Mandiri, dan Berbudaya Gotong Royong.',
                'mission' => "1. Peningkatan layanan administrasi desa cepat & bebas pungli secara digital.\n2. Pemerataan infrastruktur jalan lingkungan dan saluran irigasi pertanian.\n3. Penguatan BUMDes untuk menciptakan lapangan kerja pemuda desa.",
            ],
            [
                'kades' => 'Agus Hendrawan, S.P.',
                'wakades' => 'Rahmat Hidayat, M.Si.',
                'vision' => 'Desa Berdaya, Petani Sejahtera, Pemuda Berkarya: Menuju Kemandirian Desa.',
                'mission' => "1. Bantuan bibit, pupuk terjangkau, dan modernisasi alat tani desa.\n2. Beasiswa pendidikan anak desa berprestasi dan posyandu aktif 24 jam.\n3. Tata kelola dana desa yang akuntabel dengan laporan terbuka per semester.",
            ],
            [
                'kades' => 'Hj. Siti Rohayah, S.Sos.',
                'wakades' => 'Cecep Kurniawan',
                'vision' => 'Desa Agamis, Rukun, Sejahtera, dan Berdaya Saing Tinggi.',
                'mission' => "1. Penguatan program pemberdayaan UMKM ibu-ibu dan ekonomi kreatif desa.\n2. Pembangunan sarana olahraga desa dan balai latihan kerja pemuda.\n3. Santunan lansia dan pemeliharaan fasilitas ibadah desa.",
            ],
        ];

        $districts = District::all()->keyBy('name');

        // Load authentic Kemendagri / Google Maps village coordinates dataset
        $coordsFile = database_path('data/bogor_villages_coordinates.json');
        $realCoords = [];
        if (file_exists($coordsFile)) {
            $rawList = json_decode((string) file_get_contents($coordsFile), true) ?: [];
            foreach ($rawList as $item) {
                $distKey = $this->cleanGeoKey($item['district_name'] ?? '');
                $vilKey = $this->cleanGeoKey($item['village_name'] ?? '');
                $realCoords[$distKey.'_'.$vilKey] = [
                    'lat' => round((float) $item['lat'], 6),
                    'lng' => round((float) $item['lng'], 6),
                ];
            }
        }

        // Aliases mapping [district_clean + '_' + village_clean] => [official_village_clean]
        $aliases = [
            'cileungsi_setusari' => 'situsari',
            'babakanmadang_kadumangu' => 'kadumanggu',
            'cariu_cikutamukti' => 'cikutamahi',
            'cibungbulang_situgede' => 'situilir',
            'cibungbulang_gunungpicung' => 'cemplang',
            'jasinga_kalangsari' => 'kalongsawah',
            'jasinga_setiawangi' => 'setu',
            'parung_pamagersari' => 'pamegarsari',
            'ciawi_seuseupan' => 'banjarsari',
            'nanggung_sukamaju' => 'parakanmuncang',
            'nanggung_cisaruahilir' => 'batutulis',
            'cigudeg_tarikolot' => 'cintamanik',
            'sukajaya_sukamulya' => 'sukamulih',
            'sukajaya_jayarahaja' => 'jayaraharja',
            'ciseeng_cihoe' => 'cihowe',
            'jonggol_sukamulya' => 'sukamanah',
            'tenjolaya_tenjolaya' => 'situdaun',
            'megamendung_cipayungdatar' => 'cipayung',
            'tenjo_bojongbaru' => 'singabangsa',
        ];

        foreach ($villagesByKecamatan as $kecamatanName => $villageNames) {
            $district = $districts->get($kecamatanName);
            if (! $district) {
                continue;
            }

            $count = count($villageNames);
            $kecDpt = (int) $district->total_dpt;
            $kecVotes = (int) $district->votes_count;
            $avgDptPerVillage = $count > 0 ? (int) round($kecDpt / $count) : 5000;
            $avgVotesPerVillage = $count > 0 ? (int) round($kecVotes / $count) : 3800;

            // Generate offset coordinates around district lat/lng as fallback
            $angleStep = 360 / max(1, $count);

            foreach ($villageNames as $idx => $vName) {
                $angleRad = deg2rad($idx * $angleStep);
                $radius = 0.015 + (0.005 * ($idx % 3)); // ~1.5 - 2.5 km offset fallback

                // Check real coordinates from Google Maps / Kemendagri dataset
                $distKey = $this->cleanGeoKey($kecamatanName);
                $vilKey = $this->cleanGeoKey($vName);
                $lookupKey = $distKey.'_'.$vilKey;
                if (! isset($realCoords[$lookupKey]) && isset($aliases[$lookupKey])) {
                    $lookupKey = $distKey.'_'.$this->cleanGeoKey($aliases[$lookupKey]);
                }

                if (isset($realCoords[$lookupKey])) {
                    $vLat = $realCoords[$lookupKey]['lat'];
                    $vLng = $realCoords[$lookupKey]['lng'];
                } else {
                    $vLat = round($district->lat + ($radius * sin($angleRad)), 6);
                    $vLng = round($district->lng + ($radius * cos($angleRad)), 6);
                }

                $villageDpt = (int) round($avgDptPerVillage * (0.85 + (0.05 * ($idx % 5))));
                $villageVotes = (int) round($avgVotesPerVillage * (0.85 + (0.05 * ($idx % 5))));
                if ($district->status === 'Belum Dimulai') {
                    $villageVotes = 0;
                }
                $villagePersen = $villageDpt > 0 ? round(($villageVotes / $villageDpt) * 100, 2) : 0.00;

                $village = Village::updateOrCreate(
                    [
                        'district_id' => $district->id,
                        'name' => $vName,
                    ],
                    [
                        'code' => 'VIL-'.$district->id.'-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                        'lat' => $vLat,
                        'lng' => $vLng,
                        'total_dpt' => $villageDpt,
                        'votes_count' => $villageVotes,
                        'persentase' => $villagePersen,
                        'status' => $district->status,
                    ]
                );

                // Relate existing polling stations in this district to villages if not yet set
                PollingStation::where('district_id', $district->id)
                    ->whereNull('village_id')
                    ->where('village_name', 'like', "%{$idx}%")
                    ->update(['village_id' => $village->id]);

                // Create 2 candidate pairs (Kades & Wakades) for each village if none exist
                if ($village->candidates()->count() === 0) {
                    $numCandidates = ($idx % 2 === 0) ? 2 : 3;
                    $remVotes = $villageVotes;

                    for ($c = 1; $c <= $numCandidates; $c++) {
                        $arch = $candidateArchetypes[($c - 1) % count($candidateArchetypes)];
                        $cVotes = ($c === $numCandidates)
                            ? $remVotes
                            : (int) round($villageVotes * (0.45 + (0.05 * ($c % 2))));
                        $remVotes = max(0, $remVotes - $cVotes);
                        $cPercentage = $villageVotes > 0 ? round(($cVotes / $villageVotes) * 100, 2) : 0.00;

                        Candidate::create([
                            'village_id' => $village->id,
                            'ballot_number' => $c,
                            'bupati_name' => "{$arch['kades']} ({$vName})",
                            'vice_bupati_name' => $arch['wakades'],
                            'photo_path' => "candidates/paslon-{$c}.webp",
                            'vision' => $arch['vision'],
                            'mission' => $arch['mission'],
                            'votes_count' => $cVotes,
                            'vote_percentage' => $cPercentage,
                            'is_active' => true,
                        ]);
                    }
                }
            }

            // Assign remaining polling stations in this district to first village
            $firstVillage = $district->villages()->first();
            if ($firstVillage) {
                PollingStation::where('district_id', $district->id)
                    ->whereNull('village_id')
                    ->update(['village_id' => $firstVillage->id]);

                Voter::where('district_id', $district->id)
                    ->whereNull('village_id')
                    ->update(['village_id' => $firstVillage->id]);
            }
        }

        // Sample voter for Desa Setu Sari / Situsari (Cileungsi) for testing
        $setuSari = Village::where('name', 'like', '%Setu Sari%')->first();
        if ($setuSari) {
            $station = PollingStation::where('district_id', $setuSari->district_id)->first();
            Voter::updateOrCreate(
                ['nik' => '3201071205980001'],
                [
                    'district_id' => $setuSari->district_id,
                    'village_id' => $setuSari->id,
                    'polling_station_id' => $station?->id,
                    'name' => 'Warga Desa Situsari (Cileungsi)',
                    'has_voted' => false,
                    'voted_at' => null,
                ]
            );
        }
    }

    /**
     * Normalize district or village name for robust geospatial dataset lookup.
     */
    private function cleanGeoKey(string $name): string
    {
        $clean = preg_replace('/^(desa|kelurahan)\s+/i', '', trim($name));

        return strtolower((string) preg_replace('/[^a-z0-9]/i', '', (string) $clean));
    }
}
