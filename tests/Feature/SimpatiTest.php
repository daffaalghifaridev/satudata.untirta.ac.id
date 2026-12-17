<?php

namespace Tests\Feature;

use App\Services\Integrations\SimpatiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimpatiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config([
            'services.simpati.base_url' => 'https://simpati.example.test',
            'services.simpati.email' => 'tester@example.test',
            'services.simpati.password' => 'secret-for-test',
            'services.simpati.token' => null,
        ]);
    }

    private function fakeSimpatiEndpoints(): void
    {
        Http::fake([
            'https://simpati.example.test/api/v1/request-token' => Http::response([
                'status' => true,
                'data' => [
                    'access_token' => 'fake-bearer-token',
                    'token_type' => 'Bearer',
                    'expired_at' => now()->addHour()->toIso8601String(),
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/jalur*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'jalur_id' => '48f7e3b6-1d1f-4d92-90ac-6dc403964f13',
                        'jalur_kode' => '0066',
                        'jalur_nama' => 'EPT COMPUTER-BASED',
                        'jalur_deskripsi' => '<p>Deskripsi</p><script>alert(1)</script>',
                        'jalur_benefit' => '<p>Sertifikat</p>',
                        'jalur_jenis' => 'tes',
                        'jalur_grup' => 'umum',
                        'biaya_civitas' => 100000,
                        'biaya_umum' => 150000,
                        'kuota_maksimal' => 2000,
                        'kategori' => 'Toefl EPT',
                        'lokasi' => ['nama' => 'Gedung UPA Bahasa', 'alamat' => 'Pakupatan'],
                        'persyaratan' => [['label' => 'KTP', 'catatan' => null, 'tipe' => 'text']],
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/kuota/ringkasan*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'jalur_id' => '48f7e3b6-1d1f-4d92-90ac-6dc403964f13',
                        'jalur_kode' => '0066',
                        'jalur_nama' => 'EPT COMPUTER-BASED',
                        'jalur_jenis' => 'tes',
                        'jumlah_sesi_tersedia' => 2,
                        'total_kuota' => 40,
                        'total_terisi' => 15,
                        'total_sisa' => 25,
                        'status_kuota' => 'tersedia',
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/jadwal*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'sesi_id' => 'ceb4e006-af00-40fd-8b2f-6269350dd200',
                        'jalur_kode' => '0066',
                        'jalur_nama' => 'EPT COMPUTER-BASED',
                        'tanggal' => '2026-12-01',
                        'sesi' => 'Sesi 2',
                        'sesi_kode' => '02',
                        'waktu_mulai' => '13:20:00',
                        'waktu_selesai' => '15:30:00',
                        'lokasi' => 'Gedung UPA Bahasa',
                        'ruangan' => 'Oxford',
                        'kuota' => 20,
                        'terisi' => 10,
                        'sisa' => 10,
                        'status_kuota' => 'tersedia',
                        'status_sesi' => 'belum dimulai',
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/statistik*' => Http::response([
                'status' => true,
                'data' => [
                    'tahun' => 2026,
                    'pendaftar_per_bulan' => [
                        ['bulan' => 1, 'total_pendaftar' => 100, 'sudah_bayar' => 80],
                    ],
                    'pendaftar_per_jenis_jalur' => [
                        ['jenis' => 'tes', 'total' => 100],
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/minimal-skor*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'fakultas_kode' => '11',
                        'fakultas_nama' => 'Fakultas Hukum',
                        'prodi_kode' => '1111',
                        'prodi_nama' => 'Hukum',
                        'skor_minimal' => 425,
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/informasi*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'id' => 'info-1',
                        'informasi' => '<p>Jadwal update tiap Sabtu</p><script>bad()</script>',
                        'urutan' => 1,
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/faq*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'id' => 'faq-1',
                        'pertanyaan' => 'Syarat reschedule?',
                        'jawaban' => '<p>Lampirkan surat resmi</p>',
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/bank*' => Http::response([
                'status' => true,
                'data' => [
                    [
                        'kode' => 'BCA',
                        'nama' => 'Bank Central Asia',
                        'nama_singkat' => 'BCA',
                        'pembayaran_nama' => 'BCA Virtual Account',
                        'catatan' => 'Transfer semua bank',
                    ],
                ],
            ], 200),
        ]);
    }

    public function test_simpati_index_renders_all_sections_and_sanitizes_html(): void
    {
        $this->fakeSimpatiEndpoints();

        $response = $this->get('/simpati?tahun=2026');

        $response->assertStatus(200);
        $response->assertSee('SIMPATI: Layanan Tes');
        $response->assertSee('EPT COMPUTER-BASED');
        $response->assertSee('Jadwal update tiap Sabtu');
        $response->assertSee('Bank Central Asia');
        $response->assertDontSee('<script>bad()</script>', false);
    }

    public function test_simpati_jalur_detail_endpoint_returns_detail_and_jadwal(): void
    {
        Http::fake([
            'https://simpati.example.test/api/v1/request-token' => Http::response([
                'status' => true,
                'data' => ['access_token' => 'fake-token'],
            ], 200),
            'https://simpati.example.test/api/v1/public/jalur/48f7e3b6-1d1f-4d92-90ac-6dc403964f13' => Http::response([
                'status' => true,
                'data' => [
                    'jalur_id' => '48f7e3b6-1d1f-4d92-90ac-6dc403964f13',
                    'jalur_kode' => '0066',
                    'jalur_nama' => 'EPT COMPUTER-BASED',
                    'kuota_ringkasan' => [
                        'total_kuota' => 20,
                        'total_terisi' => 10,
                        'total_sisa' => 10,
                        'status_kuota' => 'tersedia',
                    ],
                ],
            ], 200),
            'https://simpati.example.test/api/v1/public/jadwal*' => Http::response([
                'status' => true,
                'data' => [
                    ['sesi_id' => 's-1', 'tanggal' => '2026-12-01', 'kuota' => 20, 'terisi' => 10, 'sisa' => 10],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/simpati/jalur/48f7e3b6-1d1f-4d92-90ac-6dc403964f13');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.jalur_kode', '0066')
            ->assertJsonPath('data.kuota_ringkasan.total_sisa', 10)
            ->assertJsonCount(1, 'jadwal');
    }

    public function test_simpati_jadwal_and_statistik_json_endpoints(): void
    {
        $this->fakeSimpatiEndpoints();

        $this->getJson('/simpati/jadwal?jalur_kode=0066')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data');

        $this->getJson('/simpati/statistik?tahun=2026')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.tahun', 2026);
    }

    public function test_simpati_index_handles_upstream_failure_gracefully(): void
    {
        Http::fake([
            'https://simpati.example.test/*' => Http::response(['message' => 'Server error'], 500),
        ]);

        $response = $this->get('/simpati');

        $response->assertStatus(200);
        $response->assertSee('Sebagian data dari API SIMPATI belum dapat dimuat.');
    }
}
