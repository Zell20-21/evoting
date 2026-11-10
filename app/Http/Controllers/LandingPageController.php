<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\District;
use App\Models\ElectionSetting;
use Database\Seeders\VillageSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    /**
     * Display the E-Voting Kabupaten Bogor landing page.
     */
    public function index(): View
    {
        $kecamatanList = [];

        // Check if districts table exists before querying (for unmigrated test environments)
        if (Schema::hasTable('districts')) {
            try {
                $query = District::query()->orderBy('id');
                if (Schema::hasTable('villages')) {
                    $query->with(['villages' => fn ($vq) => $vq->orderBy('name')]);
                }

                /** @var Collection<int, District> $districts */
                $districts = $query->get();
                if ($districts->isNotEmpty()) {
                    $kecamatanList = $districts->map(function (District $d) {
                        $villages = $d->relationLoaded('villages')
                            ? $d->villages->map(function ($v) use ($d) {
                                return [
                                    'id' => $v->id,
                                    'district_id' => $d->id,
                                    'district_name' => $d->name,
                                    'name' => $v->name,
                                    'lat' => (float) $v->lat,
                                    'lng' => (float) $v->lng,
                                    'total_dpt' => (int) $v->total_dpt,
                                    'total_dpt_formatted' => number_format((int) $v->total_dpt, 0, ',', '.'),
                                    'votes_count' => (int) $v->votes_count,
                                    'votes_count_formatted' => number_format((int) $v->votes_count, 0, ',', '.'),
                                    'persentase' => (float) $v->participation_percentage,
                                    'status' => $v->status,
                                ];
                            })->values()->all()
                            : [];

                        return [
                            'id' => $d->id,
                            'nama' => $d->name,
                            'dapil' => $d->dapil,
                            'total_tps' => (int) $d->total_tps,
                            'suara_masuk' => (int) $d->votes_count,
                            'persentase' => (float) $d->persentase,
                            'status' => $d->status,
                            'lat' => (float) $d->lat,
                            'lng' => (float) $d->lng,
                            'dpt' => (int) $d->total_dpt,
                            'villages' => $villages,
                        ];
                    })->all();
                }
            } catch (\Throwable $e) {
                $kecamatanList = [];
            }
        }

        if (empty($kecamatanList)) {
            $kecamatanList = $this->defaultKecamatanList();
        }

        $totalDpt = 0;
        $totalSuara = 0;
        $totalTps = 0;
        $tpsSelesai = 0;

        foreach ($kecamatanList as &$kecamatan) {
            $persentase = (float) $kecamatan['persentase'];
            $suara = (int) $kecamatan['suara_masuk'];
            $tps = (int) $kecamatan['total_tps'];

            if (! isset($kecamatan['dpt']) || $kecamatan['dpt'] <= 0) {
                $kecamatan['dpt'] = $persentase > 0
                    ? (int) round($suara / ($persentase / 100))
                    : $tps * 250;
            }

            $totalDpt += (int) $kecamatan['dpt'];
            $totalSuara += $suara;
            $totalTps += $tps;

            if ($kecamatan['status'] === 'Selesai') {
                $tpsSelesai += $tps;
            }
        }
        unset($kecamatan);

        $stats = [
            'total_dpt' => $totalDpt,
            'total_dpt_formatted' => number_format($totalDpt, 0, ',', '.'),
            'suara_masuk' => $totalSuara,
            'suara_masuk_formatted' => number_format($totalSuara, 0, ',', '.'),
            'persentase_partisipasi' => $totalDpt > 0 ? round(($totalSuara / $totalDpt) * 100, 1) : 0.0,
            'tps_selesai' => $tpsSelesai,
            'total_tps' => $totalTps,
            'persentase_tps' => $totalTps > 0 ? round(($tpsSelesai / $totalTps) * 100, 1) : 0.0,
        ];

        $mapConfig = [
            'provider' => config('map.provider', 'osm'),
            'tileUrl' => config('map.tile_url', 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'),
            'apiKey' => config('map.api_key', null),
            'defaultLat' => (float) config('map.default_lat', -6.5500),
            'defaultLng' => (float) config('map.default_lng', 106.8000),
            'defaultZoom' => (int) config('map.default_zoom', 10),
            'bounds' => config('map.bounds', [
                [-6.80, 106.45],
                [-6.30, 107.15],
            ]),
        ];

        // Fetch dynamic election setting and candidates if tables exist
        $electionSetting = null;
        if (Schema::hasTable('election_settings')) {
            try {
                $electionSetting = ElectionSetting::current();
            } catch (\Throwable $e) {
                $electionSetting = null;
            }
        }

        /** @var Collection<int, Candidate> $candidates */
        $candidates = collect();
        if (Schema::hasTable('candidates')) {
            try {
                // Main landing page showcases Bupati & Wakil Bupati (county-wide candidates only)
                $candidates = Candidate::query()->whereNull('village_id')->ordered()->active()->get();
                if ($candidates->isEmpty()) {
                    $candidates = Candidate::query()->ordered()->active()->limit(2)->get();
                }
            } catch (\Throwable $e) {
                $candidates = collect();
            }
        }

        $paslonList = $candidates->map(function (Candidate $candidate) {
            return [
                'ballot_number' => $candidate->ballot_number,
                'bupati_name' => $candidate->bupati_name,
                'vice_bupati_name' => $candidate->vice_bupati_name,
                'photo_url' => $candidate->photo_url,
                'vision' => $candidate->vision,
                'mission' => $candidate->mission,
            ];
        })->values()->all();

        return view('pages.landing', compact(
            'stats',
            'kecamatanList',
            'mapConfig',
            'electionSetting',
            'candidates',
            'paslonList'
        ));
    }

    /**
     * Default fallback 40 official Kecamatan in Kabupaten Bogor.
     *
     * @return array<int, array<string, mixed>>
     */
    private function defaultKecamatanList(): array
    {
        $staticVillages = class_exists(VillageSeeder::class)
            ? VillageSeeder::getVillagesByKecamatan()
            : [];

        $list = [
            ['nama' => 'Cibinong', 'dapil' => 'Dapil 1', 'total_tps' => 782, 'suara_masuk' => 195500, 'persentase' => 82.4, 'status' => 'Selesai', 'lat' => -6.4845, 'lng' => 106.8340],
            ['nama' => 'Gunung Putri', 'dapil' => 'Dapil 2', 'total_tps' => 640, 'suara_masuk' => 148200, 'persentase' => 76.5, 'status' => 'Selesai', 'lat' => -6.4520, 'lng' => 106.9180],
            ['nama' => 'Citeureup', 'dapil' => 'Dapil 1', 'total_tps' => 450, 'suara_masuk' => 98400, 'persentase' => 71.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.5020, 'lng' => 106.8790],
            ['nama' => 'Sukaraja', 'dapil' => 'Dapil 1', 'total_tps' => 410, 'suara_masuk' => 85200, 'persentase' => 68.9, 'status' => 'Sedang Berlangsung', 'lat' => -6.5540, 'lng' => 106.8280],
            ['nama' => 'Babakan Madang', 'dapil' => 'Dapil 1', 'total_tps' => 320, 'suara_masuk' => 67800, 'persentase' => 65.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.5760, 'lng' => 106.8920],
            ['nama' => 'Jonggol', 'dapil' => 'Dapil 2', 'total_tps' => 310, 'suara_masuk' => 61200, 'persentase' => 62.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.4670, 'lng' => 107.0540],
            ['nama' => 'Cileungsi', 'dapil' => 'Dapil 2', 'total_tps' => 580, 'suara_masuk' => 134500, 'persentase' => 79.1, 'status' => 'Selesai', 'lat' => -6.3980, 'lng' => 106.9630],
            ['nama' => 'Cariu', 'dapil' => 'Dapil 2', 'total_tps' => 180, 'suara_masuk' => 32400, 'persentase' => 58.3, 'status' => 'Belum Dimulai', 'lat' => -6.5410, 'lng' => 107.1350],
            ['nama' => 'Sukamakmur', 'dapil' => 'Dapil 2', 'total_tps' => 210, 'suara_masuk' => 41800, 'persentase' => 59.8, 'status' => 'Belum Dimulai', 'lat' => -6.6120, 'lng' => 107.0320],
            ['nama' => 'Klapanunggal', 'dapil' => 'Dapil 2', 'total_tps' => 290, 'suara_masuk' => 59300, 'persentase' => 64.7, 'status' => 'Sedang Berlangsung', 'lat' => -6.4780, 'lng' => 106.9780],
            ['nama' => 'Tanjungsari', 'dapil' => 'Dapil 2', 'total_tps' => 160, 'suara_masuk' => 28500, 'persentase' => 55.6, 'status' => 'Belum Dimulai', 'lat' => -6.6430, 'lng' => 107.1420],
            ['nama' => 'Bojonggede', 'dapil' => 'Dapil 6', 'total_tps' => 610, 'suara_masuk' => 141200, 'persentase' => 81.3, 'status' => 'Selesai', 'lat' => -6.4950, 'lng' => 106.7970],
            ['nama' => 'Leuwiliang', 'dapil' => 'Dapil 4', 'total_tps' => 330, 'suara_masuk' => 72400, 'persentase' => 73.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.5740, 'lng' => 106.6310],
            ['nama' => 'Ciampea', 'dapil' => 'Dapil 4', 'total_tps' => 380, 'suara_masuk' => 84100, 'persentase' => 70.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.5560, 'lng' => 106.7020],
            ['nama' => 'Cibungbulang', 'dapil' => 'Dapil 4', 'total_tps' => 340, 'suara_masuk' => 71500, 'persentase' => 67.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.5670, 'lng' => 106.6850],
            ['nama' => 'Pamijahan', 'dapil' => 'Dapil 4', 'total_tps' => 390, 'suara_masuk' => 78900, 'persentase' => 63.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.6480, 'lng' => 106.6540],
            ['nama' => 'Rumpin', 'dapil' => 'Dapil 5', 'total_tps' => 350, 'suara_masuk' => 69200, 'persentase' => 61.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.4920, 'lng' => 106.6520],
            ['nama' => 'Jasinga', 'dapil' => 'Dapil 5', 'total_tps' => 280, 'suara_masuk' => 54300, 'persentase' => 57.8, 'status' => 'Belum Dimulai', 'lat' => -6.4890, 'lng' => 106.4620],
            ['nama' => 'Parung', 'dapil' => 'Dapil 6', 'total_tps' => 310, 'suara_masuk' => 68400, 'persentase' => 74.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.4180, 'lng' => 106.7320],
            ['nama' => 'Gunung Sindur', 'dapil' => 'Dapil 6', 'total_tps' => 290, 'suara_masuk' => 62100, 'persentase' => 71.9, 'status' => 'Sedang Berlangsung', 'lat' => -6.3750, 'lng' => 106.7080],
            ['nama' => 'Kemang', 'dapil' => 'Dapil 6', 'total_tps' => 270, 'suara_masuk' => 59800, 'persentase' => 69.3, 'status' => 'Sedang Berlangsung', 'lat' => -6.5020, 'lng' => 106.7490],
            ['nama' => 'Ciawi', 'dapil' => 'Dapil 3', 'total_tps' => 290, 'suara_masuk' => 67400, 'persentase' => 75.8, 'status' => 'Selesai', 'lat' => -6.6580, 'lng' => 106.8520],
            ['nama' => 'Cisarua', 'dapil' => 'Dapil 3', 'total_tps' => 310, 'suara_masuk' => 71200, 'persentase' => 76.4, 'status' => 'Selesai', 'lat' => -6.6980, 'lng' => 106.9380],
            ['nama' => 'Megamendung', 'dapil' => 'Dapil 3', 'total_tps' => 260, 'suara_masuk' => 58900, 'persentase' => 72.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.6520, 'lng' => 106.9020],
            ['nama' => 'Caringin', 'dapil' => 'Dapil 3', 'total_tps' => 280, 'suara_masuk' => 61500, 'persentase' => 68.7, 'status' => 'Sedang Berlangsung', 'lat' => -6.7120, 'lng' => 106.8450],
            ['nama' => 'Cijeruk', 'dapil' => 'Dapil 3', 'total_tps' => 220, 'suara_masuk' => 47800, 'persentase' => 66.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.7020, 'lng' => 106.7890],
            ['nama' => 'Ciomas', 'dapil' => 'Dapil 3', 'total_tps' => 380, 'suara_masuk' => 91200, 'persentase' => 78.9, 'status' => 'Selesai', 'lat' => -6.6020, 'lng' => 106.7720],
            ['nama' => 'Dramaga', 'dapil' => 'Dapil 4', 'total_tps' => 290, 'suara_masuk' => 65400, 'persentase' => 73.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.5820, 'lng' => 106.7380],
            ['nama' => 'Tamansari', 'dapil' => 'Dapil 3', 'total_tps' => 250, 'suara_masuk' => 54100, 'persentase' => 67.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.6620, 'lng' => 106.7620],
            ['nama' => 'Cigombong', 'dapil' => 'Dapil 3', 'total_tps' => 260, 'suara_masuk' => 57200, 'persentase' => 69.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.7450, 'lng' => 106.8120],
            ['nama' => 'Nanggung', 'dapil' => 'Dapil 5', 'total_tps' => 270, 'suara_masuk' => 52300, 'persentase' => 60.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.6380, 'lng' => 106.5340],
            ['nama' => 'Cigudeg', 'dapil' => 'Dapil 5', 'total_tps' => 310, 'suara_masuk' => 59800, 'persentase' => 58.9, 'status' => 'Belum Dimulai', 'lat' => -6.5480, 'lng' => 106.5250],
            ['nama' => 'Tenjo', 'dapil' => 'Dapil 5', 'total_tps' => 210, 'suara_masuk' => 39500, 'persentase' => 56.4, 'status' => 'Belum Dimulai', 'lat' => -6.3420, 'lng' => 106.4680],
            ['nama' => 'Parung Panjang', 'dapil' => 'Dapil 5', 'total_tps' => 340, 'suara_masuk' => 74200, 'persentase' => 72.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.3580, 'lng' => 106.5620],
            ['nama' => 'Sukajaya', 'dapil' => 'Dapil 5', 'total_tps' => 190, 'suara_masuk' => 34100, 'persentase' => 54.2, 'status' => 'Belum Dimulai', 'lat' => -6.6120, 'lng' => 106.4780],
            ['nama' => 'Tenjolaya', 'dapil' => 'Dapil 4', 'total_tps' => 180, 'suara_masuk' => 35600, 'persentase' => 62.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.5320, 'lng' => 106.6120],
            ['nama' => 'Tajurhalang', 'dapil' => 'Dapil 6', 'total_tps' => 320, 'suara_masuk' => 72800, 'persentase' => 77.2, 'status' => 'Selesai', 'lat' => -6.4650, 'lng' => 106.7620],
            ['nama' => 'Ciseeng', 'dapil' => 'Dapil 6', 'total_tps' => 280, 'suara_masuk' => 59100, 'persentase' => 66.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.4420, 'lng' => 106.7020],
            ['nama' => 'Rancabungur', 'dapil' => 'Dapil 6', 'total_tps' => 170, 'suara_masuk' => 37400, 'persentase' => 70.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.5280, 'lng' => 106.7210],
            ['nama' => 'Leuwisadeng', 'dapil' => 'Dapil 4', 'total_tps' => 210, 'suara_masuk' => 43200, 'persentase' => 65.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.5890, 'lng' => 106.5980],
        ];

        foreach ($list as $idx => &$item) {
            $item['id'] = $idx + 1;
            $villageNames = $staticVillages[$item['nama']] ?? [];
            $item['villages'] = array_map(function ($name, $vIdx) use ($idx) {
                return [
                    'id' => (($idx + 1) * 100) + $vIdx + 1,
                    'name' => $name,
                ];
            }, $villageNames, array_keys($villageNames));
        }
        unset($item);

        return $list;
    }
}
