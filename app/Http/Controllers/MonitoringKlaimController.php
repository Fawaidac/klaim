<?php

namespace App\Http\Controllers;

use App\Services\MonitoringKlaimService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class MonitoringKlaimController extends Controller
{
    public function __construct(
        private readonly MonitoringKlaimService $monitoringService
    ) {}

    public function index(Request $request): View
    {
        $periode = $request->string('bulan', $request->string('periode', now()->format('Y-m'))->toString())->toString();
        $jenis = $request->string('jenis', '')->toString();
        $unit = $request->string('unit', '')->toString();

        $jenisOptions = [];
        $unitOptions = [];
        $dbError = null;

        try {
            $jenisOptions = $this->monitoringService->getJenisLayananOptions();
            $unitOptions = $this->monitoringService->getUnitOptions($jenis);
            $dashboard = $this->monitoringService->getDashboardData($periode, $jenis, $unit);
        } catch (Throwable $exception) {
            Log::error('Gagal mengambil data monitoring klaim dari DB billing.', [
                'message' => $exception->getMessage(),
                'periode' => $periode,
                'jenis' => $jenis,
                'unit' => $unit,
            ]);

            $dbError = 'Koneksi ke database SIMRS / Billing tidak dapat dijangkau. Pastikan jaringan & kredensial DB_BILLING sudah sesuai.';
            $dashboard = $this->monitoringService->getEmptyDashboardData($periode);
        }

        $jenisLabel = 'ALL';
        foreach ($jenisOptions as $option) {
            if ($option['id'] === $jenis) {
                $jenisLabel = $option['nama'];
                break;
            }
        }

        $unitLabel = 'All';
        foreach ($unitOptions as $option) {
            if ($option['id'] === $unit) {
                $unitLabel = $option['nama'];
                break;
            }
        }

        return view('klaim.index', array_merge($dashboard, [
            'filters' => [
                'jenis' => $jenis,
                'unit' => $unit,
                'bulan' => $dashboard['periode'],
                'jenisLabel' => $jenisLabel,
                'unitLabel' => $unitLabel,
            ],
            'filterOptions' => [
                'jenis' => $jenisOptions,
                'unit' => $unitOptions,
            ],
            'dbError' => $dbError,
        ]));
    }

    public function data(Request $request): JsonResponse
    {
        $periode = $request->string('periode', now()->format('Y-m'))->toString();
        $jenis = $request->string('jenis', '')->toString();
        $unit = $request->string('unit', '')->toString();

        try {
            $dashboard = $this->monitoringService->getDashboardData($periode, $jenis, $unit);

            return response()->json($dashboard['jsonPayload']);
        } catch (Throwable $exception) {
            Log::error('Gagal mengambil JSON data monitoring klaim.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengambil data dari database billing.',
            ], 503);
        }
    }

    public function units(Request $request): JsonResponse
    {
        $jenis = $request->string('jenis', '')->toString();

        try {
            $units = $this->monitoringService->getUnitOptions($jenis);

            return response()->json([
                'status' => 'success',
                'units' => $units,
            ]);
        } catch (Throwable $exception) {
            Log::error('Gagal mengambil daftar unit layanan.', [
                'message' => $exception->getMessage(),
                'jenis' => $jenis,
            ]);

            return response()->json([
                'status' => 'error',
                'units' => [],
                'message' => 'Gagal mengambil daftar unit layanan.',
            ], 503);
        }
    }

    public function exportExcel(Request $request): Response
    {
        $tahun = (int) $request->integer('tahun', (int) now()->format('Y'));
        $bulan = (int) $request->integer('bulan', (int) now()->format('m'));
        $jenis = $request->string('jenis', '')->toString();
        $unit = $request->string('unit', '')->toString();
        $status = $request->string('status', 'belumditerima')->toString();
        $kodePoli = $request->string('kode_poli', '')->toString();

        $exportData = $this->monitoringService->getExcelExportData(
            $tahun,
            $bulan,
            $jenis,
            $unit,
            $status,
            $kodePoli
        );

        $safeStatus = preg_replace('/[^a-zA-Z0-9_-]/', '', $status) ?: 'laporan';
        $filename = sprintf('laporan-%s-%04d-%02d.xls', $safeStatus, $tahun, $bulan);

        return response()
            ->view('klaim.export-excel', $exportData)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function diagnosaAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'string', 'max:100'],
            'keluhan_utama' => ['required', 'string', 'max:2000'],
            'riwayat_penyakit_dahulu' => ['required', 'string', 'max:2000'],
            'riwayat_penyakit_sekarang' => ['required', 'string', 'max:2000'],
        ]);

        $baseUrl = rtrim((string) config('services.ml_diagnosa.url', 'http://127.0.0.1:8001'), '/');
        $endpoint = $baseUrl . '/api/v1/diagnose';

        try {
            $upstream = Http::timeout(45)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $validated);

            $payload = $upstream->json();

            if ($upstream->successful()) {
                return response()->json(is_array($payload) ? $payload : [], $upstream->status());
            }

            return response()->json(
                is_array($payload) ? $payload : ['message' => 'Layanan AI mengembalikan status error.'],
                $upstream->status()
            );
        } catch (ConnectionException $exception) {
            Log::warning('Koneksi ke layanan ML Diagnosa gagal atau timeout.', [
                'endpoint' => $endpoint,
                'session_id' => $validated['session_id'],
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Koneksi ke server Asisten ICD-10 (Soesie) gagal atau melebihi batas waktu.',
            ], 504);
        } catch (Throwable $exception) {
            Log::error('Kesalahan tidak terduga saat memanggil layanan ML Diagnosa.', [
                'endpoint' => $endpoint,
                'session_id' => $validated['session_id'],
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Terjadi kesalahan internal saat menghubungi Asisten ICD-10 (Soesie).',
            ], 502);
        }
    }
}
