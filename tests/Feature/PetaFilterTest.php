<?php

namespace Tests\Feature;

use App\Models\Sekolah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaFilterTest extends TestCase
{
    use RefreshDatabase;

    private function buat(string $npsn, string $jenjang, string $status): void
    {
        Sekolah::create([
            'npsn' => $npsn, 'nama' => "Sekolah $npsn",
            'jenjang' => $jenjang, 'status' => $status,
            'alamat' => 'Jl. Uji', 'kecamatan' => 'Uji',
            'latitude' => -3.3, 'longitude' => 114.59,
        ]);
    }

    public function test_filter_status_hanya_mengembalikan_status_terpilih(): void
    {
        $this->buat('11111111', 'SD', 'Negeri');
        $this->buat('22222222', 'SD', 'Swasta');
        $this->buat('33333333', 'SMA', 'Negeri');

        $this->getJson('/data/sekolah?status=Negeri')
            ->assertOk()
            ->assertJsonCount(2, 'features');

        $this->getJson('/data/sekolah?status=Swasta')
            ->assertJsonCount(1, 'features');
    }

    public function test_filter_jenjang_dan_status_dapat_digabung(): void
    {
        $this->buat('11111111', 'SD', 'Negeri');
        $this->buat('22222222', 'SD', 'Swasta');
        $this->buat('33333333', 'SMA', 'Negeri');

        $this->getJson('/data/sekolah?jenjang=SD&status=Negeri')
            ->assertJsonCount(1, 'features');
    }

    public function test_tanpa_filter_mengembalikan_semua_sekolah(): void
    {
        $this->buat('11111111', 'SD', 'Negeri');
        $this->buat('22222222', 'SD', 'Swasta');

        $this->getJson('/data/sekolah')->assertJsonCount(2, 'features');
    }
}