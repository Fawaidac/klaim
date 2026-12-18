<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

class MonitoringKlaimService
{
    private const CONNECTION = 'billing';

    private const BULAN_INDONESIA = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private function connection(): ConnectionInterface
    {
        return DB::connection(self::CONNECTION);
    }

    /**
     * Ambil daftar jenis layanan dari b_ms_unit (id 1 = Rawat Jalan, 27 = Rawat Inap).
     *
     * @return array<int, array{id: string, nama: string}>
     */
    public function getJenisLayananOptions(): array
    {
        $rows = $this->connection()->select(
            'SELECT id, nama FROM b_ms_unit mu WHERE mu.id IN (1, 27) ORDER BY mu.nama'
        );

        return array_map(static fn (object $row): array => [
            'id' => (string) $row->id,
            'nama' => (string) $row->nama,
        ], $rows);
    }

    /**
     * Ambil daftar unit layanan berdasarkan parent_id (jenis layanan).
     *
     * @return array<int, array{id: string, nama: string}>
     */
    public function getUnitOptions(?string $jenis): array
    {
        if ($jenis === null || $jenis === '') {
            return [];
        }

        $rows = $this->connection()->select(
            'SELECT id, nama FROM b_ms_unit WHERE parent_id = ? ORDER BY nama',
            [$jenis]
        );

        return array_map(static fn (object $row): array => [
            'id' => (string) $row->id,
            'nama' => (string) $row->nama,
        ], $rows);
    }

    /**
     * Ambil seluruh data dashboard monitoring klaim untuk periode, jenis, dan unit terpilih.
     */
    public function getDashboardData(string $periode, ?string $jenis, ?string $unit): array
    {
        $periodDate = $this->parsePeriodDate($periode);
        $tahun = (int) $periodDate->year;
        $bulan = (int) $periodDate->month;
        $bulanPadded = $periodDate->format('m');
        $daysInMonth = $periodDate->daysInMonth;
        $periodLabel = $this->formatIndonesianMonthYear($periodDate);
        $days = $this->buildMonthDays($periodDate);

        [$filterSql, $filterBindings] = $this->buildFilterCondition($jenis, $unit, 'data');

        $summary = $this->fetchSummary($tahun, $bulan, $filterSql, $filterBindings);
        $pengajuan = $this->fetchPengajuan($tahun, $bulan);
        $terbitSep = $this->fetchSepTerbit($tahun, $bulan, $filterSql, $filterBindings);
        $rekapMatrix = $this->fetchDailyKrsMatrix($tahun, $bulan, $filterSql, $filterBindings, $daysInMonth);
        $sepMatrix = $this->fetchDailySepMatrix($tahun, $bulan, $filterSql, $filterBindings, $daysInMonth);
        $capaianData = $this->fetchDailyCapaian($tahun, $bulan, $filterSql, $filterBindings, $daysInMonth);
        $rajalRows = $this->fetchRajalUnits($tahun, $bulan, $filterSql, $filterBindings);

        $krsSep = (int) ($summary['krs_sep'] ?? 0);
        $diterimaIpkbpk = (int) ($summary['diterima_ipkbpk'] ?? 0);
        $belumDiterimaIpkbpk = $krsSep - $diterimaIpkbpk;
        $belumDiterimaRanap = (int) ($summary['belum_diterima_ipkbpk_ranap'] ?? 0);
        $belumDiterimaRajal = (int) ($summary['belum_diterima_ipkbpk_rajal'] ?? 0);

        $berkasFinal = (int) ($summary['berkas_final'] ?? 0);
        $nominalFinal = (float) ($summary['nominal_final'] ?? 0);
        $berkasBelumFinal = (int) ($summary['berkas_terklaim_belumfinal'] ?? 0);
        $nominalBelumFinal = (float) ($summary['nominal_belumfinal'] ?? 0);

        $berkasFinalRanap = (int) ($summary['berkas_final_ranap'] ?? 0);
        $nominalFinalRanap = (float) ($summary['nominal_final_ranap'] ?? 0);
        $berkasFinalRajal = (int) ($summary['berkas_final_rajal'] ?? 0);
        $nominalFinalRajal = (float) ($summary['nominal_final_rajal'] ?? 0);
        $berkasBelumFinalRanap = (int) ($summary['berkas_belumfinal_ranap'] ?? 0);
        $nominalBelumFinalRanap = (float) ($summary['nominal_belumfinal_ranap'] ?? 0);
        $berkasBelumFinalRajal = (int) ($summary['berkas_belumfinal_rajal'] ?? 0);
        $nominalBelumFinalRajal = (float) ($summary['nominal_belumfinal_rajal'] ?? 0);

        $berkasPengajuan = (int) ($pengajuan['berkas_pengajuan'] ?? 0);
        $nominalPengajuan = (float) ($pengajuan['nominal_pengajuan'] ?? 0);

        return [
            'periodLabel' => $periodLabel,
            'periode' => $periodDate->format('Y-m'),
            'days' => $days,
            'kpis' => $this->buildKpis(
                $terbitSep,
                $krsSep,
                $diterimaIpkbpk,
                $belumDiterimaIpkbpk,
                $berkasFinal,
                $nominalFinal,
                $berkasBelumFinal,
                $nominalBelumFinal
            ),
            'pipeline' => $this->buildPipeline(
                $terbitSep,
                $krsSep,
                $diterimaIpkbpk,
                $berkasFinal,
                $belumDiterimaIpkbpk,
                $belumDiterimaRanap,
                $belumDiterimaRajal
            ),
            'tarifComposition' => $this->buildTarifComposition(
                $nominalFinal,
                $berkasFinalRanap,
                $nominalFinalRanap,
                $berkasFinalRajal,
                $nominalFinalRajal
            ),
            'careTypeMatrix' => $this->buildCareTypeMatrix(
                $belumDiterimaRanap,
                $berkasFinalRanap,
                $nominalFinalRanap,
                $berkasBelumFinalRanap,
                $nominalBelumFinalRanap,
                $belumDiterimaRajal,
                $berkasFinalRajal,
                $nominalFinalRajal,
                $berkasBelumFinalRajal,
                $nominalBelumFinalRajal,
                $belumDiterimaIpkbpk,
                $berkasFinal,
                $nominalFinal,
                $berkasBelumFinal,
                $nominalBelumFinal
            ),
            'dailyChart' => $this->buildDailyChart($periodDate, $capaianData),
            'dailySepKrs' => [
                'rajal' => array_map(static fn (array $d): int => $d['berkas'], array_values($rekapMatrix['RAWAT JALAN'])),
                'ranap' => array_map(static fn (array $d): int => $d['berkas'], array_values($rekapMatrix['RAWAT INAP'])),
            ],
            'dailySepTerbit' => [
                'rajal' => array_map(static fn (array $d): int => $d['berkas'], array_values($sepMatrix['RAWAT JALAN'])),
                'ranap' => array_map(static fn (array $d): int => $d['berkas'], array_values($sepMatrix['RAWAT INAP'])),
            ],
            'rajalUnits' => $rajalRows,
            'jsonPayload' => [
                'status' => 'success',
                'summary' => [
                    'terbit_sep' => $this->formatNumber($terbitSep),
                    'diterima_ipkbpk' => $this->formatNumber($diterimaIpkbpk),
                    'belum_diterima_ipkbpk' => $this->formatNumber($belumDiterimaIpkbpk),
                    'belum_diterima_ipkbpk_rajal' => $this->formatNumber($belumDiterimaRajal),
                    'belum_diterima_ipkbpk_ranap' => $this->formatNumber($belumDiterimaRanap),
                    'berkas_terklaim' => $this->formatNumber($berkasFinal),
                    'nominal' => $this->formatRupiah($nominalFinal),
                    'nominal_belumfinal' => $this->formatRupiah($nominalBelumFinal),
                    'berkas_terklaim_belumfinal' => $this->formatNumber($berkasBelumFinal),
                    'berkas_pengajuan' => $this->formatNumber($berkasPengajuan),
                    'nominal_pengajuan' => $this->formatRupiah($nominalPengajuan),
                    'krs_sep' => $this->formatNumber($krsSep),
                    'nominal_rajal' => $this->formatRupiah($nominalFinalRajal),
                    'nominal_ranap' => $this->formatRupiah($nominalFinalRanap),
                    'berkas_terklaim_rajal' => $this->formatNumber($berkasFinalRajal),
                    'berkas_terklaim_ranap' => $this->formatNumber($berkasFinalRanap),
                ],
                'rekap' => $rekapMatrix,
                'bulan' => $tahun . '-' . $bulanPadded,
                'sep' => $sepMatrix,
                'judul' => 'Grafik Capaian Grouping Bulan ' . $periodLabel,
                'labels' => $capaianData['labels'],
                'capaian' => $capaianData['capaian'],
                'sep_rajal' => array_map(static fn (array $item): array => [
                    'nama' => $item['unit'],
                    'kode_poli' => $item['kodePoli'],
                    'berkas' => $item['krs'],
                    'selesai' => $item['finalKlaim'],
                    'nominal' => $item['nominalRaw'],
                ], $rajalRows),
                'berkas' => $capaianData['berkas'],
            ],
        ];
    }

    /**
     * Ambil data detail untuk export Excel (.xls) seperti pantau_klaim_baru_excel.php.
     *
     * @return array{judul: string, rows: array<int, object>}
     */
    public function getExcelExportData(
        int $tahun,
        int $bulan,
        ?string $jenis,
        ?string $unit,
        string $status,
        ?string $kodePoli
    ): array {
        [$filterSql, $filterBindings] = $this->buildFilterCondition($jenis, $unit, 'excel');

        $selectColumns = "
            IF(sp.jenis = '1', 'Rawat Inap', 'Rawat Jalan') AS jenis,
            sp.no_sep,
            sp.no_rujukan,
            sp.no_kartu,
            sp.nama_pasien,
            sp.tgl_sep,
            sp.tgl_krs,
            sp.kelas,
            mu.nama AS unit,
            (sp.prosedur_non_bedah + sp.prosedur_bedah + sp.konsultasi + sp.tenaga_ahli + sp.keperawatan +
             sp.penunjang + sp.radiologi + sp.laboratorium + sp.pelayanan_darah + sp.rehabilitasi +
             sp.kamar + sp.rawat_intensif + sp.obat + sp.obat_kronis + sp.obat_kemoterapi +
             sp.alkes + sp.bmhp + sp.sewa_alat) AS tarif_rs,
            sp.nominal_inacbg
        ";

        if ($status === 'belum') {
            $sql = "
                SELECT {$selectColumns}
                FROM tbl_sep sp
                LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
                WHERE sp.jenis = '2'
                  AND sp.kode_poli = ?
                  AND sp.status_cd <> 'final'
                  AND YEAR(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
                  AND MONTH(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
                  {$filterSql}
                ORDER BY sp.tgl_krs, sp.nama_pasien
            ";

            $rows = $this->connection()->select($sql, array_merge(
                [$kodePoli ?? '', $tahun, $bulan],
                $filterBindings
            ));

            return [
                'judul' => 'LAPORAN BELUM SELESAI',
                'rows' => $rows,
            ];
        }

        $sql = "
            SELECT {$selectColumns}
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE YEAR(sp.tgl_krs) = ?
              AND sp.nominal_inacbg = 0
              AND MONTH(sp.tgl_krs) = ?
              {$filterSql}
            ORDER BY sp.tgl_krs, sp.nama_pasien
        ";

        $rows = $this->connection()->select($sql, array_merge(
            [$tahun, $bulan],
            $filterBindings
        ));

        return [
            'judul' => 'LAPORAN BELUM DITERIMA IPKBPK',
            'rows' => $rows,
        ];
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function buildFilterCondition(?string $jenis, ?string $unit, string $mode): array
    {
        if ($jenis === null || $jenis === '' || strtoupper($jenis) === 'ALL') {
            return ['', []];
        }

        if ($unit === null || $unit === '' || strcasecmp($unit, 'All') === 0) {
            if ($mode === 'excel') {
                return [' AND mu.parent_id = ?', [$jenis]];
            }

            // Mapping sesuai pantau_klaim_baru_data.php:
            // b_ms_unit.id = 1 (Rawat Jalan) -> tbl_sep.jenis = 2
            // b_ms_unit.id = 27 (Rawat Inap) -> tbl_sep.jenis = 1
            $sepJenis = ($jenis === '1') ? '2' : '1';

            return [' AND sp.jenis = ?', [$sepJenis]];
        }

        return [' AND mu.id = ?', [$unit]];
    }

    private function fetchSummary(int $tahun, int $bulan, string $filterSql, array $filterBindings): array
    {
        $sql = "
            SELECT
                COUNT(*) AS krs_sep,
                SUM(sp.prosedur_non_bedah + sp.prosedur_bedah + sp.konsultasi + sp.tenaga_ahli + sp.keperawatan +
                    sp.penunjang + sp.radiologi + sp.laboratorium + sp.pelayanan_darah + sp.rehabilitasi +
                    sp.kamar + sp.rawat_intensif + sp.obat + sp.obat_kronis + sp.obat_kemoterapi +
                    sp.alkes + sp.bmhp + sp.sewa_alat) AS tarif_rs,
                SUM(nominal_inacbg) AS inacbg,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0, 1, 0)) AS berkas_terklaim_belumfinal,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0, nominal_inacbg, 0)) AS nominal_belumfinal,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 1, 1, 0)) AS berkas_belumfinal_ranap,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 1, nominal_inacbg, 0)) AS nominal_belumfinal_ranap,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 2, 1, 0)) AS berkas_belumfinal_rajal,
                SUM(IF(sp.status_cd <> 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 2, nominal_inacbg, 0)) AS nominal_belumfinal_rajal,
                SUM(IF(sp.nominal_inacbg = 0, 0, 1)) AS diterima_ipkbpk,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0, 1, 0)) AS berkas_final,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0, nominal_inacbg, 0)) AS nominal_final,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 2, 1, 0)) AS berkas_final_rajal,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 1, 1, 0)) AS berkas_final_ranap,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 1, nominal_inacbg, 0)) AS nominal_final_ranap,
                SUM(IF(sp.status_cd = 'final' AND sp.nominal_inacbg <> 0 AND sp.jenis = 2, nominal_inacbg, 0)) AS nominal_final_rajal,
                SUM(IF(sp.nominal_inacbg = 0 AND sp.jenis = 2, 1, 0)) AS belum_diterima_ipkbpk_rajal,
                SUM(IF(sp.nominal_inacbg = 0 AND sp.jenis = 1, 1, 0)) AS belum_diterima_ipkbpk_ranap
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE YEAR(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              AND MONTH(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              {$filterSql}
        ";

        $row = $this->connection()->selectOne($sql, array_merge([$tahun, $bulan], $filterBindings));

        return $row ? (array) $row : [];
    }

    private function fetchPengajuan(int $tahun, int $bulan): array
    {
        $row = $this->connection()->selectOne(
            'SELECT COUNT(*) AS berkas_pengajuan, SUM(diajukan) AS nominal_pengajuan
             FROM tbl_pengajuan_klaim
             WHERE YEAR(tgl_masuk) = ? AND MONTH(tgl_masuk) = ?',
            [$tahun, $bulan]
        );

        return $row ? (array) $row : [];
    }

    private function fetchSepTerbit(int $tahun, int $bulan, string $filterSql, array $filterBindings): int
    {
        $row = $this->connection()->selectOne(
            "SELECT COUNT(*) AS sep
             FROM tbl_sep sp
             LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
             WHERE YEAR(sp.tgl_sep) = ? AND MONTH(sp.tgl_sep) = ? {$filterSql}",
            array_merge([$tahun, $bulan], $filterBindings)
        );

        return (int) ($row->sep ?? 0);
    }

    private function fetchDailyKrsMatrix(
        int $tahun,
        int $bulan,
        string $filterSql,
        array $filterBindings,
        int $daysInMonth
    ): array {
        $matrix = [
            'RAWAT JALAN' => array_fill(1, $daysInMonth, ['berkas' => 0, 'nominal' => 0.0]),
            'RAWAT INAP' => array_fill(1, $daysInMonth, ['berkas' => 0, 'nominal' => 0.0]),
        ];

        $sql = "
            SELECT IF(sp.jenis = '1', 'RAWAT INAP', 'RAWAT JALAN') AS kategori,
                   DAY(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) AS hari,
                   COUNT(*) AS berkas,
                   SUM(sp.nominal_inacbg) AS nominal
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE YEAR(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              AND MONTH(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              {$filterSql}
            GROUP BY sp.jenis, DAY(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs))
            ORDER BY hari, sp.jenis
        ";

        $rows = $this->connection()->select($sql, array_merge([$tahun, $bulan], $filterBindings));

        foreach ($rows as $row) {
            $kat = strtoupper((string) $row->kategori);
            $day = (int) $row->hari;

            if (isset($matrix[$kat][$day])) {
                $matrix[$kat][$day]['berkas'] += (int) $row->berkas;
                $matrix[$kat][$day]['nominal'] += (float) $row->nominal;
            }
        }

        return $matrix;
    }

    private function fetchDailySepMatrix(
        int $tahun,
        int $bulan,
        string $filterSql,
        array $filterBindings,
        int $daysInMonth
    ): array {
        $matrix = [
            'RAWAT JALAN' => array_fill(1, $daysInMonth, ['berkas' => 0, 'nominal' => 0.0]),
            'RAWAT INAP' => array_fill(1, $daysInMonth, ['berkas' => 0, 'nominal' => 0.0]),
        ];

        $sql = "
            SELECT IF(sp.jenis = '1', 'RAWAT INAP', 'RAWAT JALAN') AS kategori,
                   DATE_FORMAT(sp.tgl_sep, '%d') AS hari,
                   COUNT(*) AS berkas,
                   SUM(sp.nominal_inacbg) AS nominal
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE YEAR(sp.tgl_sep) = ?
              AND MONTH(sp.tgl_sep) = ?
              {$filterSql}
            GROUP BY sp.jenis, sp.tgl_sep
            ORDER BY sp.tgl_sep, sp.jenis
        ";

        $rows = $this->connection()->select($sql, array_merge([$tahun, $bulan], $filterBindings));

        foreach ($rows as $row) {
            $kat = strtoupper((string) $row->kategori);
            $day = (int) $row->hari;

            if (isset($matrix[$kat][$day])) {
                $matrix[$kat][$day]['berkas'] += (int) $row->berkas;
                $matrix[$kat][$day]['nominal'] += (float) $row->nominal;
            }
        }

        return $matrix;
    }

    private function fetchDailyCapaian(
        int $tahun,
        int $bulan,
        string $filterSql,
        array $filterBindings,
        int $daysInMonth
    ): array {
        $sql = "
            SELECT DAY(sp.tgl_grouper) AS hari,
                   SUM(sp.nominal_inacbg) AS inacbg,
                   COUNT(*) AS berkas
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE YEAR(sp.tgl_grouper) = ?
              AND MONTH(sp.tgl_grouper) = ?
              AND sp.status_cd = 'final'
              AND YEAR(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              AND MONTH(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              {$filterSql}
            GROUP BY DAY(sp.tgl_grouper)
        ";

        $rows = $this->connection()->select(
            $sql,
            array_merge([$tahun, $bulan, $tahun, $bulan], $filterBindings)
        );

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[(int) $row->hari] = [
                'inacbg' => (int) ($row->inacbg ?? 0),
                'berkas' => (int) ($row->berkas ?? 0),
            ];
        }

        $isCurrentMonth = now()->format('Y-m') === sprintf('%04d-%02d', $tahun, $bulan);
        $limit = $isCurrentMonth ? min((int) now()->format('d'), $daysInMonth) : $daysInMonth;

        $labels = [];
        $capaian = [];
        $berkas = [];

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dayPadded = sprintf('%02d', $d);
            if ($d <= $limit) {
                $labels[] = $dayPadded;
                $capaian[] = $byDay[$d]['inacbg'] ?? 0;
                $berkas[] = $byDay[$d]['berkas'] ?? 0;
            }
        }

        return [
            'byDay' => $byDay,
            'labels' => $labels,
            'capaian' => $capaian,
            'berkas' => $berkas,
        ];
    }

    private function fetchRajalUnits(int $tahun, int $bulan, string $filterSql, array $filterBindings): array
    {
        $sql = "
            SELECT sp.kode_poli,
                   COALESCE(NULLIF(mu.unit_alias, ''), NULLIF(mu.nama, ''), sp.kode_poli) AS nama,
                   COUNT(*) AS berkas,
                   SUM(IF(sp.status_cd = 'final', 1, 0)) AS selesai,
                   SUM(IF(sp.status_cd = 'final', sp.nominal_inacbg, 0)) AS nominal
            FROM tbl_sep sp
            LEFT JOIN b_ms_unit mu ON mu.id = sp.unit_id
            WHERE sp.jenis = '2'
              AND YEAR(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              AND MONTH(IF(sp.tgl_krs = '0000-00-00', sp.tgl_pulang, sp.tgl_krs)) = ?
              {$filterSql}
            GROUP BY mu.nama
            ORDER BY mu.nama
        ";

        $rows = $this->connection()->select($sql, array_merge([$tahun, $bulan], $filterBindings));

        return array_map(function (object $row): array {
            $krs = (int) $row->berkas;
            $selesai = (int) $row->selesai;
            $nominalRaw = (float) ($row->nominal ?? 0);
            $sisa = max(0, $krs - $selesai);
            $pct = $krs > 0 ? (int) round(($selesai / $krs) * 100) : 0;

            return [
                'unit' => (string) ($row->nama ?? '-'),
                'kodePoli' => (string) ($row->kode_poli ?? ''),
                'krs' => $krs,
                'finalKlaim' => $selesai,
                'nominalRaw' => $nominalRaw,
                'nominal' => $this->formatRupiah($nominalRaw),
                'sisa' => $sisa,
                'pct' => $pct,
            ];
        }, $rows);
    }

    private function buildKpis(
        int $terbitSep,
        int $krsSep,
        int $diterimaIpkbpk,
        int $belumDiterimaIpkbpk,
        int $berkasFinal,
        float $nominalFinal,
        int $berkasBelumFinal,
        float $nominalBelumFinal
    ): array {
        $krsPct = $terbitSep > 0 ? ($krsSep / $terbitSep) * 100 : 0;
        $lengkapPct = $krsSep > 0 ? ($diterimaIpkbpk / $krsSep) * 100 : 0;

        return [
            [
                'title' => 'SEP PASIEN',
                'badge' => $this->formatDecimal($krsPct, 1) . '% KRS',
                'badgeVariant' => 'ice-mint',
                'value' => $this->formatNumber($krsSep),
                'valueSize' => 'text-3xl',
                'subtitle' => 'Total Pasien SEP Yang KRS',
                'footerLabel' => 'SEP Yang Terbit',
                'footerValue' => $this->formatNumber($terbitSep),
                'footerValueClass' => 'text-ink',
                'variant' => 'default',
            ],
            [
                'title' => 'VERIFIKASI IPKBPK',
                'badge' => $this->formatDecimal($lengkapPct, 1) . '% Lengkap',
                'badgeVariant' => 'blush',
                'value' => $this->formatNumber($diterimaIpkbpk),
                'valueSize' => 'text-3xl',
                'subtitle' => 'Berkas diterima lengkap IPKBPK',
                'footerLabel' => 'Belum Diterima IPKBPK',
                'footerValue' => $this->formatNumber($belumDiterimaIpkbpk) . ' berkas',
                'footerValueClass' => 'text-on-blush',
                'variant' => 'default',
            ],
            [
                'title' => 'NOMINAL FINAL INACBG',
                'badge' => $this->formatNumber($berkasFinal) . ' Kasus',
                'badgeVariant' => 'card',
                'value' => $this->formatRupiah($nominalFinal),
                'valueSize' => 'text-2xl sm:text-3xl',
                'subtitle' => 'Total tarif INACBG Final',
                'footerLabel' => 'Belum Final (' . $this->formatNumber($berkasBelumFinal) . ')',
                'footerValue' => $this->formatRupiah($nominalBelumFinal),
                'footerValueClass' => 'text-on-blush',
                'variant' => 'blush',
            ],
        ];
    }

    private function buildPipeline(
        int $terbitSep,
        int $krsSep,
        int $diterimaIpkbpk,
        int $berkasFinal,
        int $belumDiterimaIpkbpk,
        int $belumDiterimaRanap,
        int $belumDiterimaRajal
    ): array {
        $base = max($terbitSep, $krsSep, 1);
        $finalOfTerbitPct = $terbitSep > 0 ? ($berkasFinal / $terbitSep) * 100 : 0;
        $krsPct = $terbitSep > 0 ? ($krsSep / $terbitSep) * 100 : 0;
        $ipkbpkPct = $krsSep > 0 ? ($diterimaIpkbpk / $krsSep) * 100 : 0;
        $finalOfIpkbpkPct = $diterimaIpkbpk > 0 ? ($berkasFinal / $diterimaIpkbpk) * 100 : 0;

        return [
            'badge' => $this->formatDecimal($finalOfTerbitPct, 1) . '% Final',
            'steps' => [
                [
                    'label' => '1. SEP Yang Terbit',
                    'value' => $this->formatNumber($terbitSep),
                    'percentageText' => null,
                    'valueClass' => 'text-ink',
                    'widthPercent' => $terbitSep > 0 ? min(100, round(($terbitSep / $base) * 100)) : 0,
                    'barColor' => 'bg-plum-dark',
                ],
                [
                    'label' => '2. SEP Yang KRS',
                    'value' => $this->formatNumber($krsSep),
                    'percentageText' => '(' . $this->formatDecimal($krsPct, 1) . '%)',
                    'valueClass' => 'text-ink',
                    'widthPercent' => $krsSep > 0 ? min(100, round(($krsSep / $base) * 100)) : 0,
                    'barColor' => 'bg-bar-neutral',
                ],
                [
                    'label' => '3. Diterima IPKBPK (Berkas Lengkap)',
                    'value' => $this->formatNumber($diterimaIpkbpk),
                    'percentageText' => '(' . $this->formatDecimal($ipkbpkPct, 1) . '% KRS)',
                    'valueClass' => 'text-ink',
                    'widthPercent' => $diterimaIpkbpk > 0 ? min(100, round(($diterimaIpkbpk / $base) * 100)) : 0,
                    'barColor' => 'bg-accent-soft',
                ],
                [
                    'label' => '4. Berkas Grouping Final Klaim',
                    'value' => $this->formatNumber($berkasFinal),
                    'percentageText' => '(' . $this->formatDecimal($finalOfIpkbpkPct, 1) . '% IPKBPK)',
                    'valueClass' => 'text-on-blush',
                    'widthPercent' => $berkasFinal > 0 ? min(100, round(($berkasFinal / $base) * 100)) : 0,
                    'barColor' => 'bg-accent',
                ],
            ],
            'pending' => [
                'total' => $belumDiterimaIpkbpk,
                'ranap' => $belumDiterimaRanap,
                'rajal' => $belumDiterimaRajal,
            ],
        ];
    }

    private function buildTarifComposition(
        float $nominalFinal,
        int $berkasFinalRanap,
        float $nominalFinalRanap,
        int $berkasFinalRajal,
        float $nominalFinalRajal
    ): array {
        $ranapPct = $nominalFinal > 0 ? ($nominalFinalRanap / $nominalFinal) * 100 : 0;
        $rajalPct = $nominalFinal > 0 ? ($nominalFinalRajal / $nominalFinal) * 100 : 0;

        return [
            [
                'label' => 'RAWAT INAP (RANAP)',
                'countLabel' => $this->formatNumber($berkasFinalRanap) . ' berkas',
                'amount' => $this->formatRupiah($nominalFinalRanap),
                'percentageLabel' => $this->formatDecimal($ranapPct, 1) . '% dari total tarif final',
                'widthPercent' => min(100, max(0, round($ranapPct, 1))),
                'containerClass' => 'bg-blush',
                'textClass' => 'text-on-blush',
                'barClass' => 'bg-accent',
                'badgeVariant' => 'card',
            ],
            [
                'label' => 'RAWAT JALAN (RAJAL)',
                'countLabel' => $this->formatNumber($berkasFinalRajal) . ' berkas',
                'amount' => $this->formatRupiah($nominalFinalRajal),
                'percentageLabel' => $this->formatDecimal($rajalPct, 1) . '% dari total tarif final',
                'widthPercent' => min(100, max(0, round($rajalPct, 1))),
                'containerClass' => 'bg-ice-mint',
                'textClass' => 'text-on-ice-mint',
                'barClass' => 'bg-plum-dark',
                'badgeVariant' => 'card-mint',
            ],
        ];
    }

    private function buildCareTypeMatrix(
        int $belumDiterimaRanap,
        int $berkasFinalRanap,
        float $nominalFinalRanap,
        int $berkasBelumFinalRanap,
        float $nominalBelumFinalRanap,
        int $belumDiterimaRajal,
        int $berkasFinalRajal,
        float $nominalFinalRajal,
        int $berkasBelumFinalRajal,
        float $nominalBelumFinalRajal,
        int $belumDiterimaTotal,
        int $berkasFinalTotal,
        float $nominalFinalTotal,
        int $berkasBelumFinal,
        float $nominalBelumFinal
    ): array {
        return [
            'rows' => [
                [
                    'label' => 'Rawat Inap (RANAP)',
                    'belumDiterima' => $this->formatNumber($belumDiterimaRanap),
                    'berkasFinal' => $this->formatNumber($berkasFinalRanap),
                    'nominalFinal' => $this->formatRupiah($nominalFinalRanap),
                    'belumFinal' => $this->formatNumber($berkasBelumFinalRanap),
                    'nominalBelumFinal' => $this->formatRupiah($nominalBelumFinalRanap),
                ],
                [
                    'label' => 'Rawat Jalan (RAJAL)',
                    'belumDiterima' => $this->formatNumber($belumDiterimaRajal),
                    'berkasFinal' => $this->formatNumber($berkasFinalRajal),
                    'nominalFinal' => $this->formatRupiah($nominalFinalRajal),
                    'belumFinal' => $this->formatNumber($berkasBelumFinalRajal),
                    'nominalBelumFinal' => $this->formatRupiah($nominalBelumFinalRajal),
                ],
            ],
            'total' => [
                'label' => 'Total Keseluruhan',
                'belumDiterima' => $this->formatNumber($belumDiterimaTotal),
                'berkasFinal' => $this->formatNumber($berkasFinalTotal),
                'nominalFinal' => $this->formatRupiah($nominalFinalTotal),
                'belumFinal' => $this->formatNumber($berkasBelumFinal),
                'nominalBelumFinal' => $this->formatRupiah($nominalBelumFinal),
            ],
        ];
    }

    private function buildDailyChart(Carbon $periodDate, array $capaianData): array
    {
        $byDay = $capaianData['byDay'];
        $daysInMonth = $periodDate->daysInMonth;
        $shortMonth = substr(self::BULAN_INDONESIA[$periodDate->month] ?? 'Des', 0, 3);

        $maxSep = 1800;
        $maxInacbg = 1_400_000_000;

        foreach ($byDay as $entry) {
            if ($entry['berkas'] > $maxSep) {
                $maxSep = $entry['berkas'];
            }
            if ($entry['inacbg'] > $maxInacbg) {
                $maxInacbg = $entry['inacbg'];
            }
        }

        $bars = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $sep = $byDay[$d]['berkas'] ?? 0;
            $inacbg = $byDay[$d]['inacbg'] ?? 0;
            $isEmpty = ($sep === 0 && $inacbg === 0);

            $sepHeight = $isEmpty ? 1 : max(1, min(100, (int) round(($sep / $maxSep) * 100)));
            $inacbgHeight = $isEmpty ? 1 : max(1, min(100, (int) round(($inacbg / $maxInacbg) * 100)));

            $bars[] = [
                'day' => sprintf('%02d', $d),
                'dataDay' => sprintf('%02d %s %d', $d, $shortMonth, $periodDate->year),
                'sep' => $this->formatNumber($sep),
                'inacbg' => $this->formatRupiah($inacbg),
                'sepHeight' => $sepHeight,
                'inacbgHeight' => $inacbgHeight,
                'isEmpty' => $isEmpty,
                'highlight' => $inacbg >= 1_000_000_000,
            ];
        }

        return [
            'bars' => $bars,
            'maxSep' => $maxSep,
            'maxInacbg' => $maxInacbg,
            'targetHeightPct' => round((1_000_000_000 / $maxInacbg) * 100, 1),
        ];
    }

    public function parsePeriodDate(string $monthInput): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
            return Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        }

        return now()->startOfMonth();
    }

    public function formatIndonesianMonthYear(Carbon $date): string
    {
        return (self::BULAN_INDONESIA[$date->month] ?? 'Januari') . ' ' . $date->year;
    }

    /**
     * @return array<int, array{day: int, dayName: string, isWeekend: bool}>
     */
    public function buildMonthDays(Carbon $periodDate): array
    {
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $totalDays = $periodDate->daysInMonth;
        $days = [];

        for ($d = 1; $d <= $totalDays; $d++) {
            $current = $periodDate->copy()->day($d);
            $dow = $current->dayOfWeek;

            $days[] = [
                'day' => $d,
                'dayName' => $dayNames[$dow],
                'isWeekend' => in_array($dow, [Carbon::SUNDAY, Carbon::SATURDAY], true),
            ];
        }

        return $days;
    }

    /**
     * Struktur kosong aman jika koneksi DB billing sementara tidak dapat dijangkau.
     */
    public function getEmptyDashboardData(string $periode): array
    {
        $periodDate = $this->parsePeriodDate($periode);
        $daysInMonth = $periodDate->daysInMonth;
        $periodLabel = $this->formatIndonesianMonthYear($periodDate);
        $days = $this->buildMonthDays($periodDate);

        $emptyDaily = array_fill(0, $daysInMonth, 0);

        return [
            'periodLabel' => $periodLabel,
            'periode' => $periodDate->format('Y-m'),
            'days' => $days,
            'kpis' => $this->buildKpis(0, 0, 0, 0, 0, 0, 0, 0),
            'pipeline' => $this->buildPipeline(0, 0, 0, 0, 0, 0, 0),
            'tarifComposition' => $this->buildTarifComposition(0, 0, 0, 0, 0),
            'careTypeMatrix' => $this->buildCareTypeMatrix(0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
            'dailyChart' => $this->buildDailyChart($periodDate, ['byDay' => []]),
            'dailySepKrs' => ['rajal' => $emptyDaily, 'ranap' => $emptyDaily],
            'dailySepTerbit' => ['rajal' => $emptyDaily, 'ranap' => $emptyDaily],
            'rajalUnits' => [],
        ];
    }

    private function formatNumber(int|float $number): string
    {
        return number_format($number, 0, ',', '.');
    }

    private function formatDecimal(float $number, int $decimals = 1): string
    {
        return number_format($number, $decimals, ',', '.');
    }

    private function formatRupiah(int|float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
