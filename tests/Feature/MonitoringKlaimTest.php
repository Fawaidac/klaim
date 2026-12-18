<?php

namespace Tests\Feature;

use App\Services\MonitoringKlaimService;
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
}
