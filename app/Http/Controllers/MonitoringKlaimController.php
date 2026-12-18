<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitoringKlaimController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'jenis' => $request->string('jenis', 'ALL')->toString(),
            'unit' => $request->string('unit', 'All')->toString(),
            'bulan' => $request->string('bulan', '2026-12')->toString(),
        ];

        $periodDate = $this->parsePeriodDate($filters['bulan']);
        $periodLabel = $this->formatIndonesianMonthYear($periodDate);
        $daysInMonth = $this->buildMonthDays($periodDate);

        $data = [
            'filters' => $filters,
            'periodLabel' => $periodLabel,
            'filterOptions' => [
                'jenis' => [
                    'ALL' => 'ALL',
                    'RANAP' => 'Rawat Inap (RANAP)',
                    'RAJAL' => 'Rawat Jalan (RAJAL)',
                ],
                'unit' => [
                    'All' => 'All',
                    'IGD' => 'IGD',
                    'Poli Spesialis' => 'Poli Spesialis',
                    'Rawat Inap' => 'Rawat Inap',
                ],
            ],
            'kpis' => $this->getKpiCards(),
            'pipeline' => $this->getPipelineData(),
            'tarifComposition' => $this->getTarifComposition(),
            'careTypeMatrix' => $this->getCareTypeMatrix(),
            'dailyChart' => $this->getDailyChartData(),
            'days' => $daysInMonth,
            'dailySepKrs' => [
                'rajal' => [9, 699, 697, 666, 809, 669, 42, 9, 938, 826, 773, 863, 677, 52, 10, 862, 828, 766, 827, 666, 42, 10, 920, 777, 796, 833, 698, 47, 712, 745, 680],
                'ranap' => [42, 75, 62, 70, 98, 84, 64, 55, 69, 30, 22, 17, 15, 12, 23, 6, 9, 12, 9, 13, 17, 25, 13, 6, 21, 31, 62, 55, 48, 52, 41],
            ],
            'dailySepTerbit' => [
                'rajal' => [9, 699, 697, 666, 809, 669, 42, 9, 938, 826, 773, 863, 677, 52, 10, 862, 828, 766, 827, 666, 42, 10, 920, 777, 796, 833, 698, 47, 712, 745, 680],
                'ranap' => [84, 88, 93, 103, 75, 64, 51, 82, 108, 93, 71, 95, 59, 52, 75, 104, 97, 110, 77, 69, 47, 73, 106, 90, 76, 80, 69, 51, 82, 79, 64],
            ],
            'rajalUnits' => $this->getRajalUnits(),
        ];

        return view('klaim.index', $data);
    }

    private function parsePeriodDate(string $monthInput): Carbon
    {
        if (preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
            return Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        }

        return Carbon::create(2026, 12, 1)->startOfMonth();
    }

    private function formatIndonesianMonthYear(Carbon $date): string
    {
        $months = [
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

        return ($months[$date->month] ?? 'Desember') . ' ' . $date->year;
    }

    private function buildMonthDays(Carbon $periodDate): array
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

    private function getKpiCards(): array
    {
        return [
            [
                'title' => 'SEP PASIEN',
                'badge' => '83,3% KRS',
                'badgeVariant' => 'ice-mint',
                'value' => '6.108',
                'valueSize' => 'text-3xl',
                'subtitle' => 'Total Pasien SEP Yang KRS',
                'footerLabel' => 'SEP Yang Terbit',
                'footerValue' => '7.336',
                'footerValueClass' => 'text-ink',
                'variant' => 'default',
            ],
            [
                'title' => 'VERIFIKASI IPKBPK',
                'badge' => '92,9% Lengkap',
                'badgeVariant' => 'blush',
                'value' => '5.676',
                'valueSize' => 'text-3xl',
                'subtitle' => 'Berkas diterima lengkap IPKBPK',
                'footerLabel' => 'Belum Diterima IPKBPK',
                'footerValue' => '432 berkas',
                'footerValueClass' => 'text-on-blush',
                'variant' => 'default',
            ],
            [
                'title' => 'NOMINAL FINAL INACBG',
                'badge' => '5.168 Kasus',
                'badgeVariant' => 'card',
                'value' => 'Rp 5.560.284.380',
                'valueSize' => 'text-2xl sm:text-3xl',
                'subtitle' => 'Total tarif INACBG Final',
                'footerLabel' => 'Belum Final (508)',
                'footerValue' => 'Rp 182.848.800',
                'footerValueClass' => 'text-on-blush',
                'variant' => 'blush',
            ],
        ];
    }

    private function getPipelineData(): array
    {
        return [
            'badge' => '70,4% Final',
            'steps' => [
                [
                    'label' => '1. SEP Yang Terbit',
                    'value' => '7.336',
                    'percentageText' => null,
                    'valueClass' => 'text-ink',
                    'widthClass' => 'w-full',
                    'barColor' => 'bg-plum-dark',
                ],
                [
                    'label' => '2. SEP Yang KRS',
                    'value' => '6.108',
                    'percentageText' => '(83,3%)',
                    'valueClass' => 'text-ink',
                    'widthClass' => 'w-5/6',
                    'barColor' => 'bg-bar-neutral',
                ],
                [
                    'label' => '3. Diterima IPKBPK (Berkas Lengkap)',
                    'value' => '5.676',
                    'percentageText' => '(92,9% KRS)',
                    'valueClass' => 'text-ink',
                    'widthClass' => 'w-4/5',
                    'barColor' => 'bg-accent-soft',
                ],
                [
                    'label' => '4. Berkas Grouping Final Klaim',
                    'value' => '5.168',
                    'percentageText' => '(91,0% IPKBPK)',
                    'valueClass' => 'text-on-blush',
                    'widthClass' => 'w-3/4',
                    'barColor' => 'bg-accent',
                ],
            ],
            'pending' => [
                'total' => 432,
                'ranap' => 27,
                'rajal' => 405,
            ],
        ];
    }

    private function getTarifComposition(): array
    {
        return [
            [
                'label' => 'RAWAT INAP (RANAP)',
                'countLabel' => '481 berkas',
                'amount' => 'Rp 3.887.329.700',
                'percentageLabel' => '69,9% dari total tarif final',
                'widthClass' => 'w-2/3',
                'containerClass' => 'bg-blush',
                'textClass' => 'text-on-blush',
                'barClass' => 'bg-accent',
                'badgeVariant' => 'card',
            ],
            [
                'label' => 'RAWAT JALAN (RAJAL)',
                'countLabel' => '4.687 berkas',
                'amount' => 'Rp 1.672.954.680',
                'percentageLabel' => '30,1% dari total tarif final',
                'widthClass' => 'w-1/3',
                'containerClass' => 'bg-ice-mint',
                'textClass' => 'text-on-ice-mint',
                'barClass' => 'bg-plum-dark',
                'badgeVariant' => 'card-mint',
            ],
        ];
    }

    private function getCareTypeMatrix(): array
    {
        return [
            'rows' => [
                [
                    'label' => 'Rawat Inap (RANAP)',
                    'belumDiterima' => '27',
                    'berkasFinal' => '481',
                    'nominalFinal' => 'Rp 3.887.329.700',
                    'belumFinal' => '—',
                    'nominalBelumFinal' => '—',
                ],
                [
                    'label' => 'Rawat Jalan (RAJAL)',
                    'belumDiterima' => '405',
                    'berkasFinal' => '4.687',
                    'nominalFinal' => 'Rp 1.672.954.680',
                    'belumFinal' => '—',
                    'nominalBelumFinal' => '—',
                ],
            ],
            'total' => [
                'label' => 'Total Keseluruhan',
                'belumDiterima' => '432',
                'berkasFinal' => '5.168',
                'nominalFinal' => 'Rp 5.560.284.380',
                'belumFinal' => '508',
                'nominalBelumFinal' => 'Rp 182.848.800',
            ],
        ];
    }

    private function getDailyChartData(): array
    {
        return [
            ['day' => '01', 'dataDay' => '01 Des', 'sep' => '1', 'inacbg' => 'Rp 7.061.300', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => false, 'highlight' => false],
            ['day' => '02', 'dataDay' => '02 Des', 'sep' => '13', 'inacbg' => 'Rp 193.089.000', 'sepHeight' => 2, 'inacbgHeight' => 14, 'isEmpty' => false, 'highlight' => false],
            ['day' => '03', 'dataDay' => '03 Des', 'sep' => '148', 'inacbg' => 'Rp 412.348.000', 'sepHeight' => 8, 'inacbgHeight' => 29, 'isEmpty' => false, 'highlight' => false],
            ['day' => '04', 'dataDay' => '04 Des', 'sep' => '199', 'inacbg' => 'Rp 47.392.400', 'sepHeight' => 11, 'inacbgHeight' => 4, 'isEmpty' => false, 'highlight' => false],
            ['day' => '05', 'dataDay' => '05 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '06', 'dataDay' => '06 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '07', 'dataDay' => '07 Des', 'sep' => '310', 'inacbg' => 'Rp 980.996.000', 'sepHeight' => 17, 'inacbgHeight' => 70, 'isEmpty' => false, 'highlight' => false],
            ['day' => '08', 'dataDay' => '08 Des', 'sep' => '339', 'inacbg' => 'Rp 729.811.300', 'sepHeight' => 19, 'inacbgHeight' => 52, 'isEmpty' => false, 'highlight' => false],
            ['day' => '09', 'dataDay' => '09 Des', 'sep' => '1.610', 'inacbg' => 'Rp 1.294.981.000', 'sepHeight' => 89, 'inacbgHeight' => 93, 'isEmpty' => false, 'highlight' => true],
            ['day' => '10', 'dataDay' => '10 Des', 'sep' => '677', 'inacbg' => 'Rp 634.171.400', 'sepHeight' => 38, 'inacbgHeight' => 45, 'isEmpty' => false, 'highlight' => false],
            ['day' => '11', 'dataDay' => '11 Des', 'sep' => '490', 'inacbg' => 'Rp 298.067.400', 'sepHeight' => 27, 'inacbgHeight' => 21, 'isEmpty' => false, 'highlight' => false],
            ['day' => '12', 'dataDay' => '12 Des', 'sep' => '262', 'inacbg' => 'Rp 118.406.595', 'sepHeight' => 15, 'inacbgHeight' => 9, 'isEmpty' => false, 'highlight' => false],
            ['day' => '13', 'dataDay' => '13 Des', 'sep' => '112', 'inacbg' => 'Rp 28.839.400', 'sepHeight' => 6, 'inacbgHeight' => 2, 'isEmpty' => false, 'highlight' => false],
            ['day' => '14', 'dataDay' => '14 Des', 'sep' => '403', 'inacbg' => 'Rp 350.431.900', 'sepHeight' => 22, 'inacbgHeight' => 25, 'isEmpty' => false, 'highlight' => false],
            ['day' => '15', 'dataDay' => '15 Des', 'sep' => '93', 'inacbg' => 'Rp 121.452.400', 'sepHeight' => 5, 'inacbgHeight' => 9, 'isEmpty' => false, 'highlight' => false],
            ['day' => '16', 'dataDay' => '16 Des', 'sep' => '167', 'inacbg' => 'Rp 160.413.885', 'sepHeight' => 9, 'inacbgHeight' => 12, 'isEmpty' => false, 'highlight' => false],
            ['day' => '17', 'dataDay' => '17 Des', 'sep' => '125', 'inacbg' => 'Rp 126.611.600', 'sepHeight' => 7, 'inacbgHeight' => 9, 'isEmpty' => false, 'highlight' => false],
            ['day' => '18', 'dataDay' => '18 Des', 'sep' => '193', 'inacbg' => 'Rp 36.962.100', 'sepHeight' => 11, 'inacbgHeight' => 3, 'isEmpty' => false, 'highlight' => false],
            ['day' => '19', 'dataDay' => '19 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '20', 'dataDay' => '20 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '21', 'dataDay' => '21 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '22', 'dataDay' => '22 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '23', 'dataDay' => '23 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '24', 'dataDay' => '24 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '25', 'dataDay' => '25 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '26', 'dataDay' => '26 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '27', 'dataDay' => '27 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '28', 'dataDay' => '28 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '29', 'dataDay' => '29 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '30', 'dataDay' => '30 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
            ['day' => '31', 'dataDay' => '31 Des', 'sep' => '0', 'inacbg' => 'Rp 0', 'sepHeight' => 1, 'inacbgHeight' => 1, 'isEmpty' => true, 'highlight' => false],
        ];
    }

    private function getRajalUnits(): array
    {
        return [
            ['unit' => 'POLI ANAK', 'krs' => 626, 'finalKlaim' => 614, 'nominal' => 'Rp 127.636.400', 'sisa' => 12, 'pct' => 98],
            ['unit' => 'POLI BEDAH ANAK', 'krs' => 143, 'finalKlaim' => 119, 'nominal' => 'Rp 29.939.200', 'sisa' => 24, 'pct' => 83],
            ['unit' => 'POLI BEDAH DIGESTIF', 'krs' => 173, 'finalKlaim' => 156, 'nominal' => 'Rp 51.696.300', 'sisa' => 17, 'pct' => 90],
            ['unit' => 'POLI BEDAH ONKOLOGI', 'krs' => 870, 'finalKlaim' => 766, 'nominal' => 'Rp 216.527.000', 'sisa' => 104, 'pct' => 88],
            ['unit' => 'POLI BEDAH ORTOPEDI', 'krs' => 780, 'finalKlaim' => 538, 'nominal' => 'Rp 154.297.000', 'sisa' => 242, 'pct' => 69],
            ['unit' => 'POLI BEDAH PLASTIK', 'krs' => 74, 'finalKlaim' => 65, 'nominal' => 'Rp 14.387.300', 'sisa' => 9, 'pct' => 88],
            ['unit' => 'POLI BEDAH SARAF', 'krs' => 188, 'finalKlaim' => 134, 'nominal' => 'Rp 42.459.500', 'sisa' => 54, 'pct' => 71],
            ['unit' => 'POLI BEDAH THORAX', 'krs' => 200, 'finalKlaim' => 168, 'nominal' => 'Rp 37.928.300', 'sisa' => 32, 'pct' => 84],
            ['unit' => 'POLI BEDAH UMUM', 'krs' => 634, 'finalKlaim' => 508, 'nominal' => 'Rp 151.242.000', 'sisa' => 126, 'pct' => 80],
            ['unit' => 'POLI BEDAH UROLOGI', 'krs' => 614, 'finalKlaim' => 468, 'nominal' => 'Rp 170.426.000', 'sisa' => 146, 'pct' => 76],
            ['unit' => 'Gastroenterologi-Hepatologi', 'krs' => 75, 'finalKlaim' => 47, 'nominal' => 'Rp 12.940.700', 'sisa' => 28, 'pct' => 63],
            ['unit' => 'POLI GIGI', 'krs' => 535, 'finalKlaim' => 533, 'nominal' => 'Rp 180.364.900', 'sisa' => 2, 'pct' => 100],
            ['unit' => 'POLI HEMA ONKO ANAK', 'krs' => 255, 'finalKlaim' => 225, 'nominal' => 'Rp 806.388.600', 'sisa' => 30, 'pct' => 88],
            ['unit' => 'POLI HEMA ONKO', 'krs' => 245, 'finalKlaim' => 210, 'nominal' => 'Rp 248.756.900', 'sisa' => 35, 'pct' => 86],
            ['unit' => 'HEMODIALISA', 'krs' => 1110, 'finalKlaim' => 855, 'nominal' => 'Rp 760.947.390', 'sisa' => 255, 'pct' => 77],
            ['unit' => 'POLI HIP AND KNEE', 'krs' => 185, 'finalKlaim' => 117, 'nominal' => 'Rp 24.322.100', 'sisa' => 68, 'pct' => 63],
            ['unit' => 'IGD', 'krs' => 485, 'finalKlaim' => 200, 'nominal' => 'Rp 60.337.200', 'sisa' => 285, 'pct' => 41],
            ['unit' => 'POLI INTERNA', 'krs' => 1244, 'finalKlaim' => 1116, 'nominal' => 'Rp 296.543.385', 'sisa' => 128, 'pct' => 90],
            ['unit' => 'POLI JANTUNG', 'krs' => 1536, 'finalKlaim' => 1410, 'nominal' => 'Rp 303.723.700', 'sisa' => 126, 'pct' => 92],
            ['unit' => 'POLI KANDUNGAN', 'krs' => 764, 'finalKlaim' => 507, 'nominal' => 'Rp 144.544.300', 'sisa' => 257, 'pct' => 66],
            ['unit' => 'POLI KARDIOLOGI ANAK', 'krs' => 95, 'finalKlaim' => 90, 'nominal' => 'Rp 24.435.200', 'sisa' => 5, 'pct' => 95],
            ['unit' => 'POLI KEMOTERAPI', 'krs' => 191, 'finalKlaim' => 162, 'nominal' => 'Rp 201.919.300', 'sisa' => 29, 'pct' => 85],
            ['unit' => 'POLI KULIT KELAMIN', 'krs' => 371, 'finalKlaim' => 311, 'nominal' => 'Rp 62.166.500', 'sisa' => 60, 'pct' => 84],
            ['unit' => 'POLI MATA', 'krs' => 883, 'finalKlaim' => 697, 'nominal' => 'Rp 457.353.300', 'sisa' => 186, 'pct' => 79],
            ['unit' => 'POLI PARU', 'krs' => 730, 'finalKlaim' => 691, 'nominal' => 'Rp 152.777.400', 'sisa' => 39, 'pct' => 95],
            ['unit' => 'POLI PSIKIATRI', 'krs' => 769, 'finalKlaim' => 617, 'nominal' => 'Rp 123.087.700', 'sisa' => 152, 'pct' => 80],
            ['unit' => 'REHABILITASI MEDIK', 'krs' => 1635, 'finalKlaim' => 1088, 'nominal' => 'Rp 162.997.800', 'sisa' => 547, 'pct' => 67],
            ['unit' => 'POLI SPINE', 'krs' => 105, 'finalKlaim' => 45, 'nominal' => 'Rp 12.118.800', 'sisa' => 60, 'pct' => 43],
            ['unit' => 'POLI SYARAF', 'krs' => 884, 'finalKlaim' => 798, 'nominal' => 'Rp 244.127.400', 'sisa' => 86, 'pct' => 90],
            ['unit' => 'POLI THT', 'krs' => 318, 'finalKlaim' => 307, 'nominal' => 'Rp 86.759.900', 'sisa' => 11, 'pct' => 97],
            ['unit' => 'POLI VCT', 'krs' => 68, 'finalKlaim' => 68, 'nominal' => 'Rp 13.334.800', 'sisa' => 0, 'pct' => 100],
        ];
    }
}
