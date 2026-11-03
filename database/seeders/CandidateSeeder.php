<?php

namespace Database\Seeders;

use App\Models\Candidate;
use Illuminate\Database\Seeder;

class CandidateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $candidates = [
            [
                'ballot_number' => 1,
                'bupati_name' => 'H. Rudy Susmanto, S.Si.',
                'vice_bupati_name' => 'Ade Ruhandi, S.E. (Jaro Ade)',
                'photo_path' => 'candidates/paslon-1.webp',
                'vision' => 'Terwujudnya Kabupaten Bogor yang Maju, Adil, Makmur, dan Berkeadaban Menuju Bogor Istimewa.',
                'mission' => "1. Meningkatkan kualitas sumber daya manusia melalui pendidikan dan kesehatan berkualitas dan terjangkau.\n2. Mendorong pertumbuhan ekonomi inklusif berbasis potensi lokal, pertanian, dan pariwisata terpadu.\n3. Mewujudkan tata kelola pemerintahan yang bersih, transparan, akuntabel, dan berbasis digital.\n4. Mempercepat pembangunan infrastruktur konektivitas antar-wilayah secara merata di 40 kecamatan.",
                'party_endorsements' => 'Gerindra, Golkar, PPP, PAN, Demokrat, PKS, PKB, NasDem',
                'votes_count' => 1284500,
                'vote_percentage' => 53.20,
                'is_active' => true,
            ],
            [
                'ballot_number' => 2,
                'bupati_name' => 'H. R. Bayu Syahjohan',
                'vice_bupati_name' => 'Musyafaur Rahman (Kang Mus)',
                'photo_path' => 'candidates/paslon-2.webp',
                'vision' => 'Bogor Bangkit Berintegritas: Pelayanan Publik Merata, Petani Sejahtera, Infrastruktur Tuntas.',
                'mission' => "1. Membangun birokrasi yang melayani tanpa pungli di tingkat kecamatan hingga pelosok desa.\n2. Peningkatan kesejahteraan petani, UMKM, dan buruh melalui stimulus permodalan langsung.\n3. Penuntasan perbaikan jalan dan pemerataan fasilitas kesehatan puskesmas 24 jam.\n4. Digitalisasi transparansi anggaran daerah yang dapat diaudit langsung oleh warga Bogor.",
                'party_endorsements' => 'PDI Perjuangan',
                'votes_count' => 1129800,
                'vote_percentage' => 46.80,
                'is_active' => true,
            ],
        ];

        foreach ($candidates as $candidate) {
            Candidate::updateOrCreate(
                ['ballot_number' => $candidate['ballot_number']],
                $candidate
            );
        }
    }
}
