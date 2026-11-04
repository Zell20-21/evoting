<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\PollingStation;
use App\Models\Voter;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kecamatanList = [
            ['name' => 'Cibinong', 'dapil' => 'Dapil 1', 'total_tps' => 782, 'votes_count' => 195500, 'persentase' => 82.4, 'status' => 'Selesai', 'lat' => -6.4845, 'lng' => 106.8340],
            ['name' => 'Gunung Putri', 'dapil' => 'Dapil 2', 'total_tps' => 640, 'votes_count' => 148200, 'persentase' => 76.5, 'status' => 'Selesai', 'lat' => -6.4520, 'lng' => 106.9180],
            ['name' => 'Citeureup', 'dapil' => 'Dapil 1', 'total_tps' => 450, 'votes_count' => 98400, 'persentase' => 71.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.5020, 'lng' => 106.8790],
            ['name' => 'Sukaraja', 'dapil' => 'Dapil 1', 'total_tps' => 410, 'votes_count' => 85200, 'persentase' => 68.9, 'status' => 'Sedang Berlangsung', 'lat' => -6.5540, 'lng' => 106.8280],
            ['name' => 'Babakan Madang', 'dapil' => 'Dapil 1', 'total_tps' => 320, 'votes_count' => 67800, 'persentase' => 65.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.5760, 'lng' => 106.8920],
            ['name' => 'Jonggol', 'dapil' => 'Dapil 2', 'total_tps' => 310, 'votes_count' => 61200, 'persentase' => 62.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.4670, 'lng' => 107.0540],
            ['name' => 'Cileungsi', 'dapil' => 'Dapil 2', 'total_tps' => 580, 'votes_count' => 134500, 'persentase' => 79.1, 'status' => 'Selesai', 'lat' => -6.3980, 'lng' => 106.9630],
            ['name' => 'Cariu', 'dapil' => 'Dapil 2', 'total_tps' => 180, 'votes_count' => 32400, 'persentase' => 58.3, 'status' => 'Belum Dimulai', 'lat' => -6.5410, 'lng' => 107.1350],
            ['name' => 'Sukamakmur', 'dapil' => 'Dapil 2', 'total_tps' => 210, 'votes_count' => 41800, 'persentase' => 59.8, 'status' => 'Belum Dimulai', 'lat' => -6.6120, 'lng' => 107.0320],
            ['name' => 'Klapanunggal', 'dapil' => 'Dapil 2', 'total_tps' => 290, 'votes_count' => 59300, 'persentase' => 64.7, 'status' => 'Sedang Berlangsung', 'lat' => -6.4780, 'lng' => 106.9780],
            ['name' => 'Tanjungsari', 'dapil' => 'Dapil 2', 'total_tps' => 160, 'votes_count' => 28500, 'persentase' => 55.6, 'status' => 'Belum Dimulai', 'lat' => -6.6430, 'lng' => 107.1420],
            ['name' => 'Bojonggede', 'dapil' => 'Dapil 6', 'total_tps' => 610, 'votes_count' => 141200, 'persentase' => 81.3, 'status' => 'Selesai', 'lat' => -6.4950, 'lng' => 106.7970],
            ['name' => 'Leuwiliang', 'dapil' => 'Dapil 4', 'total_tps' => 330, 'votes_count' => 72400, 'persentase' => 73.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.5740, 'lng' => 106.6310],
            ['name' => 'Ciampea', 'dapil' => 'Dapil 4', 'total_tps' => 380, 'votes_count' => 84100, 'persentase' => 70.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.5560, 'lng' => 106.7020],
            ['name' => 'Cibungbulang', 'dapil' => 'Dapil 4', 'total_tps' => 340, 'votes_count' => 71500, 'persentase' => 67.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.5670, 'lng' => 106.6850],
            ['name' => 'Pamijahan', 'dapil' => 'Dapil 4', 'total_tps' => 390, 'votes_count' => 78900, 'persentase' => 63.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.6480, 'lng' => 106.6540],
            ['name' => 'Rumpin', 'dapil' => 'Dapil 5', 'total_tps' => 350, 'votes_count' => 69200, 'persentase' => 61.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.4920, 'lng' => 106.6520],
            ['name' => 'Jasinga', 'dapil' => 'Dapil 5', 'total_tps' => 280, 'votes_count' => 54300, 'persentase' => 57.8, 'status' => 'Belum Dimulai', 'lat' => -6.4890, 'lng' => 106.4620],
            ['name' => 'Parung', 'dapil' => 'Dapil 6', 'total_tps' => 310, 'votes_count' => 68400, 'persentase' => 74.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.4180, 'lng' => 106.7320],
            ['name' => 'Gunung Sindur', 'dapil' => 'Dapil 6', 'total_tps' => 290, 'votes_count' => 62100, 'persentase' => 71.9, 'status' => 'Sedang Berlangsung', 'lat' => -6.3750, 'lng' => 106.7080],
            ['name' => 'Kemang', 'dapil' => 'Dapil 6', 'total_tps' => 270, 'votes_count' => 59800, 'persentase' => 69.3, 'status' => 'Sedang Berlangsung', 'lat' => -6.5020, 'lng' => 106.7490],
            ['name' => 'Ciawi', 'dapil' => 'Dapil 3', 'total_tps' => 290, 'votes_count' => 67400, 'persentase' => 75.8, 'status' => 'Selesai', 'lat' => -6.6580, 'lng' => 106.8520],
            ['name' => 'Cisarua', 'dapil' => 'Dapil 3', 'total_tps' => 310, 'votes_count' => 71200, 'persentase' => 76.4, 'status' => 'Selesai', 'lat' => -6.6980, 'lng' => 106.9380],
            ['name' => 'Megamendung', 'dapil' => 'Dapil 3', 'total_tps' => 260, 'votes_count' => 58900, 'persentase' => 72.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.6520, 'lng' => 106.9020],
            ['name' => 'Caringin', 'dapil' => 'Dapil 3', 'total_tps' => 280, 'votes_count' => 61500, 'persentase' => 68.7, 'status' => 'Sedang Berlangsung', 'lat' => -6.7120, 'lng' => 106.8450],
            ['name' => 'Cijeruk', 'dapil' => 'Dapil 3', 'total_tps' => 220, 'votes_count' => 47800, 'persentase' => 66.2, 'status' => 'Sedang Berlangsung', 'lat' => -6.7020, 'lng' => 106.7890],
            ['name' => 'Ciomas', 'dapil' => 'Dapil 3', 'total_tps' => 380, 'votes_count' => 91200, 'persentase' => 78.9, 'status' => 'Selesai', 'lat' => -6.6020, 'lng' => 106.7720],
            ['name' => 'Dramaga', 'dapil' => 'Dapil 4', 'total_tps' => 290, 'votes_count' => 65400, 'persentase' => 73.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.5820, 'lng' => 106.7380],
            ['name' => 'Tamansari', 'dapil' => 'Dapil 3', 'total_tps' => 250, 'votes_count' => 54100, 'persentase' => 67.5, 'status' => 'Sedang Berlangsung', 'lat' => -6.6620, 'lng' => 106.7620],
            ['name' => 'Cigombong', 'dapil' => 'Dapil 3', 'total_tps' => 260, 'votes_count' => 57200, 'persentase' => 69.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.7450, 'lng' => 106.8120],
            ['name' => 'Nanggung', 'dapil' => 'Dapil 5', 'total_tps' => 270, 'votes_count' => 52300, 'persentase' => 60.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.6380, 'lng' => 106.5340],
            ['name' => 'Cigudeg', 'dapil' => 'Dapil 5', 'total_tps' => 310, 'votes_count' => 59800, 'persentase' => 58.9, 'status' => 'Belum Dimulai', 'lat' => -6.5480, 'lng' => 106.5250],
            ['name' => 'Tenjo', 'dapil' => 'Dapil 5', 'total_tps' => 210, 'votes_count' => 39500, 'persentase' => 56.4, 'status' => 'Belum Dimulai', 'lat' => -6.3420, 'lng' => 106.4680],
            ['name' => 'Parung Panjang', 'dapil' => 'Dapil 5', 'total_tps' => 340, 'votes_count' => 74200, 'persentase' => 72.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.3580, 'lng' => 106.5620],
            ['name' => 'Sukajaya', 'dapil' => 'Dapil 5', 'total_tps' => 190, 'votes_count' => 34100, 'persentase' => 54.2, 'status' => 'Belum Dimulai', 'lat' => -6.6120, 'lng' => 106.4780],
            ['name' => 'Tenjolaya', 'dapil' => 'Dapil 4', 'total_tps' => 180, 'votes_count' => 35600, 'persentase' => 62.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.5320, 'lng' => 106.6120],
            ['name' => 'Tajurhalang', 'dapil' => 'Dapil 6', 'total_tps' => 320, 'votes_count' => 72800, 'persentase' => 77.2, 'status' => 'Selesai', 'lat' => -6.4650, 'lng' => 106.7620],
            ['name' => 'Ciseeng', 'dapil' => 'Dapil 6', 'total_tps' => 280, 'votes_count' => 59100, 'persentase' => 66.8, 'status' => 'Sedang Berlangsung', 'lat' => -6.4420, 'lng' => 106.7020],
            ['name' => 'Rancabungur', 'dapil' => 'Dapil 6', 'total_tps' => 170, 'votes_count' => 37400, 'persentase' => 70.4, 'status' => 'Sedang Berlangsung', 'lat' => -6.5280, 'lng' => 106.7210],
            ['name' => 'Leuwisadeng', 'dapil' => 'Dapil 4', 'total_tps' => 210, 'votes_count' => 43200, 'persentase' => 65.1, 'status' => 'Sedang Berlangsung', 'lat' => -6.5890, 'lng' => 106.5980],
        ];

        foreach ($kecamatanList as $data) {
            $tps = $data['total_tps'];
            $votes = $data['votes_count'];
            $persen = (float) $data['persentase'];

            $dpt = $persen > 0
                ? (int) round($votes / ($persen / 100))
                : $tps * 250;

            $tpsCompleted = $data['status'] === 'Selesai'
                ? $tps
                : ($data['status'] === 'Sedang Berlangsung' ? (int) round($tps * ($persen / 100)) : 0);

            $district = District::updateOrCreate(
                ['name' => $data['name']],
                [
                    'dapil' => $data['dapil'],
                    'total_tps' => $tps,
                    'total_dpt' => $dpt,
                    'votes_count' => $votes,
                    'tps_completed' => $tpsCompleted,
                    'persentase' => $persen,
                    'status' => $data['status'],
                    'lat' => $data['lat'],
                    'lng' => $data['lng'],
                ]
            );

            // Populate sample polling stations for district
            if ($district->pollingStations()->count() === 0) {
                for ($i = 1; $i <= 3; $i++) {
                    $padNumber = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
                    PollingStation::create([
                        'district_id' => $district->id,
                        'tps_code' => "TPS-{$district->id}-{$padNumber}",
                        'tps_number' => $i,
                        'village_name' => "Kelurahan {$district->name} {$i}",
                        'total_dpt' => 250,
                        'votes_count' => (int) round(250 * ($persen / 100)),
                        'status' => $data['status'],
                    ]);
                }
            }

            // Ensure sample voters exist even if polling stations were created in an earlier run
            if ($district->voters()->count() === 0) {
                $sampleNames = [
                    'Ahmad Fauzi Pratama',
                    'Siti Nurhaliza Putri',
                    'Budi Santoso Wijaya',
                    'Dewi Sartika Lestari',
                    'Rizky Ramadhan Putra',
                    'Nadia Maharani Kusuma',
                ];
                $stations = $district->pollingStations()->orderBy('tps_number')->get();
                $nameIdx = 0;

                foreach ($stations as $station) {
                    $i = $station->tps_number;
                    $nikBase = '3201'.str_pad((string) $district->id, 2, '0', STR_PAD_LEFT).str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                    for ($v = 1; $v <= 2; $v++) {
                        $nik = $nikBase.str_pad((string) $v, 8, '0', STR_PAD_LEFT);
                        $hasVoted = ($data['status'] === 'Selesai') || ($data['status'] === 'Sedang Berlangsung' && $v === 1);
                        $citizenName = $sampleNames[$nameIdx % count($sampleNames)].' ('.$district->name.')';
                        $nameIdx++;

                        Voter::updateOrCreate(
                            ['nik' => $nik],
                            [
                                'district_id' => $district->id,
                                'polling_station_id' => $station->id,
                                'name' => $citizenName,
                                'has_voted' => $hasVoted,
                                'voted_at' => $hasVoted ? now()->subMinutes(rand(10, 180)) : null,
                            ]
                        );
                    }
                }
            }
        }

        // Primary demo voter for NIK tracking simulation: Argakina Balu
        $cibinong = District::where('name', 'Cibinong')->first();
        if ($cibinong) {
            $station = $cibinong->pollingStations()->first();
            Voter::updateOrCreate(
                ['nik' => '3201041108050005'],
                [
                    'district_id' => $cibinong->id,
                    'polling_station_id' => $station?->id,
                    'name' => 'Argakina Balu',
                    'has_voted' => false,
                    'voted_at' => null,
                ]
            );
        }
    }
}
