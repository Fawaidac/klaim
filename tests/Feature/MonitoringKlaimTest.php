<?php

namespace Tests\Feature;

use App\Services\MonitoringKlaimService;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class MonitoringKlaimTest extends TestCase
{
    public function test_dashboard_renders_with_service_data(): void
    {
        $service = new MonitoringKlaimService();
        $emptyDashboard = $service->getEmptyDashboardData('2026-12');

        $this->mock(MonitoringKlaimService::class, function (MockInterface $mock) use ($emptyDashboard): void {
            $mock->shouldReceive('getJenisLayananOptions')
                ->once()
                ->andReturn([
                    ['id' => '1', 'nama' => 'RAWAT JALAN'],
                    ['id' => '27', 'nama' => 'RAWAT INAP'],
                ]);

            $mock->shouldReceive('getUnitOptions')
                ->once()
                ->with('')
                ->andReturn([]);

            $mock->shouldReceive('getDashboardData')
                ->once()
                ->with('2026-12', '', '')
                ->andReturn($emptyDashboard);
        });

        $response = $this->get('/?bulan=2026-12');

        $response->assertStatus(200);
        $response->assertSee('Monitoring Klaim RSD dr. Soebandi Jember');
        $response->assertSee('RAWAT JALAN');
        $response->assertSee('RAWAT INAP');
        $response->assertSee('Rawat Inap (RANAP)');
        $response->assertSee('Rawat Jalan (RAJAL)');
        $response->assertDontSee('>—<', false);
        $response->assertSee('filter-bulan-trigger');
        $response->assertSee('filter-bulan-popover');
        $response->assertSee('btn-tampilkan-spinner');
        $response->assertSee('filter-loading-overlay');
        $response->assertSee('chatbot-widget');
        $response->assertSee('Asisten ICD-10 (Soesie)');
        $response->assertSee('btn-reset-chatbot');
        $response->assertSee('data-diagnose-url=', false);
        $response->assertSee('data-csrf=', false);
    }

    public function test_klaim_data_endpoint_returns_legacy_compatible_json(): void
    {
        $this->mock(MonitoringKlaimService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getDashboardData')
                ->once()
                ->with('2026-12', '1', '')
                ->andReturn([
                    'jsonPayload' => [
                        'status' => 'success',
                        'summary' => ['terbit_sep' => '100', 'krs_sep' => '90'],
                        'rekap' => ['RAWAT JALAN' => [], 'RAWAT INAP' => []],
                        'bulan' => '2026-12',
                        'sep' => ['RAWAT JALAN' => [], 'RAWAT INAP' => []],
                        'judul' => 'Grafik Capaian Grouping Bulan Desember 2026',
                        'labels' => ['01'],
                        'capaian' => [1000000],
                        'sep_rajal' => [],
                        'berkas' => [5],
                    ],
                ]);
        });

        $response = $this->getJson('/klaim/data?periode=2026-12&jenis=1');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'summary',
                'rekap',
                'bulan',
                'sep',
                'judul',
                'labels',
                'capaian',
                'sep_rajal',
                'berkas',
            ])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('bulan', '2026-12');
    }

    public function test_klaim_units_endpoint_returns_unit_list(): void
    {
        $this->mock(MonitoringKlaimService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getUnitOptions')
                ->once()
                ->with('1')
                ->andReturn([
                    ['id' => '10', 'nama' => 'POLI ANAK'],
                ]);
        });

        $response = $this->getJson('/klaim/units?jenis=1');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('units.0.nama', 'POLI ANAK');
    }

    public function test_klaim_export_excel_endpoint_returns_xls_response(): void
    {
        $this->mock(MonitoringKlaimService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getExcelExportData')
                ->once()
                ->with(2026, 12, '', '', 'belumditerima', '')
                ->andReturn([
                    'judul' => 'LAPORAN BELUM DITERIMA IPKBPK',
                    'rows' => [
                        (object) [
                            'jenis' => 'Rawat Jalan',
                            'tgl_sep' => '2026-12-01',
                            'tgl_krs' => '2026-12-01',
                            'no_rujukan' => '13010101',
                            'no_sep' => '1301R0011226V000001',
                            'no_kartu' => '0001234567890',
                            'nama_pasien' => 'PASIEN UJI',
                            'unit' => 'POLI ANAK',
                            'kelas' => '3',
                        ],
                    ],
                ]);
        });

        $response = $this->get('/klaim/export-excel?tahun=2026&bulan=12&status=belumditerima');

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('laporan-belumditerima-2026-12.xls', (string) $response->headers->get('Content-Disposition'));
        $response->assertSee('LAPORAN BELUM DITERIMA IPKBPK');
        $response->assertSee("'1301R0011226V000001", false);
        $response->assertSee('PASIEN UJI');
    }

    public function test_diagnosa_ai_validates_required_fields(): void
    {
        $response = $this->postJson('/api/klaim/diagnosa-ai', [
            'session_id' => 'cek-01',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'keluhan_utama',
                'riwayat_penyakit_dahulu',
                'riwayat_penyakit_sekarang',
            ]);
    }

    public function test_diagnosa_ai_proxies_payload_to_ml_service(): void
    {
        config()->set('services.ml_diagnosa.url', 'http://127.0.0.1:8001');

        Http::fake([
            'http://127.0.0.1:8001/api/v1/diagnose' => Http::response([
                'session_id' => 'cek-02',
                'source' => 'llm',
                'is_uncertain' => true,
                'confidence' => 0.2728,
                'margin' => 0.1371,
                'latency_ms' => 7797,
                'diagnosa_primer' => ['kode' => 'I61.9', 'sumber' => 'llm'],
                'kandidat_sekunder' => ['I10', 'G81.9'],
                'kandidat_prosedur' => ['87.03', '90.59', '87.44', '89.52'],
                'referensi_kasus' => [
                    [
                        'kunjungan_id' => '1809612',
                        'diagnosa_raw' => 'I61.9#I10#G81.9',
                        'procedure_raw' => '93.39#93.18#87.03',
                        'procedure_tindakan' => ['93.39', '93.18', '87.03'],
                        'total_klaim' => 5822600,
                        'jnsrawat' => 'R.Inap',
                        'similarity' => 0.5629,
                    ],
                ],
                'catatan_klinis' => 'Catatan test',
                'narasi' => 'Narasi test',
                'disclaimer' => 'Disclaimer test',
            ], 200),
        ]);

        $payload = [
            'session_id' => 'cek-02',
            'keluhan_utama' => 'Penurunan kesadaran',
            'riwayat_penyakit_dahulu' => 'HT tidak terkontrol',
            'riwayat_penyakit_sekarang' => 'Pasien tidak sadar sejak pagi',
        ];

        $response = $this->postJson('/api/klaim/diagnosa-ai', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('session_id', 'cek-02')
            ->assertJsonPath('diagnosa_primer.kode', 'I61.9')
            ->assertJsonPath('kandidat_prosedur.0', '87.03')
            ->assertJsonPath('referensi_kasus.0.procedure_raw', '93.39#93.18#87.03')
            ->assertJsonPath('referensi_kasus.0.total_klaim', 5822600)
            ->assertJsonPath('referensi_kasus.0.jnsrawat', 'R.Inap')
            ->assertJsonPath('source', 'llm');

        Http::assertSent(function (HttpClientRequest $request) use ($payload): bool {
            return $request->url() === 'http://127.0.0.1:8001/api/v1/diagnose'
                && $request->method() === 'POST'
                && $request['session_id'] === $payload['session_id']
                && $request['keluhan_utama'] === $payload['keluhan_utama']
                && $request['riwayat_penyakit_dahulu'] === $payload['riwayat_penyakit_dahulu']
                && $request['riwayat_penyakit_sekarang'] === $payload['riwayat_penyakit_sekarang'];
        });
    }

    public function test_diagnosa_ai_forwards_upstream_error_status(): void
    {
        config()->set('services.ml_diagnosa.url', 'http://127.0.0.1:8001');

        Http::fake([
            'http://127.0.0.1:8001/api/v1/diagnose' => Http::response([
                'message' => 'Model unavailable',
            ], 503),
        ]);

        $response = $this->postJson('/api/klaim/diagnosa-ai', [
            'session_id' => 'cek-03',
            'keluhan_utama' => 'Demam',
            'riwayat_penyakit_dahulu' => 'Tidak ada',
            'riwayat_penyakit_sekarang' => 'Demam 3 hari',
        ]);

        $response->assertStatus(503)
            ->assertJsonPath('message', 'Model unavailable');
    }
}
