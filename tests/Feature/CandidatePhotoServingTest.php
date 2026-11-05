<?php

namespace Tests\Feature;

use App\Models\Candidate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidatePhotoServingTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_candidate_photo_url_is_served_successfully(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('foto-paslon.jpg');
        $path = $file->store('candidates', 'public');

        $candidate = Candidate::create([
            'ballot_number' => 1,
            'bupati_name' => 'Calon Kepala Desa Uji',
            'vice_bupati_name' => 'Calon Wakil Kades Uji',
            'vision' => 'Visi Uji',
            'mission' => 'Misi Uji',
            'party_endorsements' => 'Independen',
            'votes_count' => 0,
            'vote_percentage' => 0,
            'photo_path' => $path,
            'is_active' => true,
        ]);

        $this->assertStringContainsString('/storage/'.$path, $candidate->photo_url);

        $response = $this->get('/storage/'.$path);
        $response->assertOk();
    }
}
