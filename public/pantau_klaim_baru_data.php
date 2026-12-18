<?php
header('Content-Type: application/json');

 include("conn.php");
// Tangkap Parameter Filter (Default ke bulan/tahun saat ini jika kosong)
$periode = isset($_GET['periode']) ? $_GET['periode'] : date('Y-m'); 
list($tahun, $bulan) = explode('-', $periode);
$unit=$_GET['unit'];
$jenis=$_GET['jenis'];
if ($jenis == '')
{
	$cari ='';
}
elseif ($unit == '')
{
	if($jenis == '1')
	{$jenis='2';
	}
	else
	{
		$jenis='1';
	}
$cari="	and sp.jenis = '$jenis'";
}
else
{
	$cari="	and mu.id = '$unit'";
}
$namaBulan = [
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
    12 => 'Desember'
];
// ----------------------------------------------------
// 1. QUERY SUMMARY CARDS (Berdasarkan Bulan Filter)
// ----------------------------------------------------

 
$sql_summary = "select count(*) krs_sep,
sum(sp.prosedur_non_bedah+sp.prosedur_bedah+sp.konsultasi+sp.tenaga_ahli+sp.keperawatan+sp.penunjang+sp.radiologi+sp.laboratorium+sp.pelayanan_darah+
	 sp.rehabilitasi+sp.kamar+sp.rawat_intensif+sp.obat+sp.obat_kronis+sp.obat_kemoterapi+
sp.alkes+sp.bmhp+sp.sewa_alat) tarif_rs,sum(nominal_inacbg) inacbg,
SUM(if(sp.status_cd <> 'final' and sp.nominal_inacbg <>0 ,1,0)) AS berkas_terklaim_belumfinal,
SUM(if(sp.status_cd <> 'final' and sp.nominal_inacbg <>0,nominal_inacbg,0)) AS nominal_belumfinal,
SUM(if(sp.nominal_inacbg =0,0,1)) AS diterima_ipkbpk,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0 ,1,0)) AS berkas_final,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0,nominal_inacbg,0)) AS nominal_final,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0  and sp.jenis =2 ,1,0)) AS berkas_final_rajal,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0  and sp.jenis =1,1,0)) AS berkas_final_ranap,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0 and sp.jenis =1,nominal_inacbg,0)) AS nominal_final_ranap,
SUM(if(sp.status_cd = 'final' and sp.nominal_inacbg <>0 and sp.jenis =2,nominal_inacbg,0)) AS nominal_final_rajal,
SUM(if(sp.nominal_inacbg =0  and sp.jenis =2,1,0)) AS belum_diterima_ipkbpk_rajal,SUM(if(sp.nominal_inacbg =0  and sp.jenis =1,1,0)) AS belum_diterima_ipkbpk_ranap  from tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id  WHERE YEAR(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$tahun'    
                  AND MONTH(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$bulan' $cari
 ";

$res_summary = mysqli_query($conn, $sql_summary);
$data_summary = mysqli_fetch_assoc($res_summary);
 
$sql_pengajuan = "SELECT 
                      count(*) AS berkas_pengajuan, 
					SUM(diajukan) AS nominal_pengajuan
                FROM  tbl_pengajuan_klaim     WHERE YEAR(tgl_masuk) = '$tahun'    
                  AND MONTH(tgl_masuk) = '$bulan' 
 "; 
$res_pengajuan = mysqli_query($conn, $sql_pengajuan);
$data_pengajuan = mysqli_fetch_assoc($res_pengajuan);


$sql_pengajuanx = "select count(*) sep  from tbl_sep sp   WHERE YEAR(sp.tgl_sep) = '$tahun'    
                  AND MONTH(sp.tgl_sep) = '$bulan' $cari
 "; 
$res_pengajuanx = mysqli_query($conn, $sql_pengajuanx);
$data_pengajuanx = mysqli_fetch_assoc($res_pengajuanx);


 $krs_sep = (int)($data_summary['krs_sep'] ); 
 $diterima_ipkbpk = (int)($data_summary['diterima_ipkbpk'] );
 $belum_diterima_ipkbpk_rajal = (int)($data_summary['belum_diterima_ipkbpk_rajal'] );
$belum_diterima_ipkbpk_ranap = (int)($data_summary['belum_diterima_ipkbpk_ranap'] );
$belum_diterima_ipkbpk = (int)($data_summary['krs_sep'] )-($data_summary['diterima_ipkbpk'] );
$berkas_terklaim = (int)($data_summary['berkas_final'] ); 
$nominal = (float) ($data_summary['nominal_final'] ) ;
$nominal_belumfinal = (float)  ($data_summary['nominal_belumfinal'] ) ;
$berkas_terklaim_belumfinal = (int)($data_summary['berkas_terklaim_belumfinal'] ) ;
$berkas_terrealisasi = (int) ($data_summary['berkas_terrealisasi'] );
$nominal_realisasi = (float) ($data_summary['nominal_realisasi']) ;
$berkas_pending = (int) ($data_summary['berkas_pending'] );
$nominal_pending = (float) ($data_summary['nominal_pending']) ;
$berkas_pending_terbayar = (int) ($data_summary['berkas_pending'] )-($data_summary['berkas_pending_terbayar'] );
$nominal_pending_terbayar = (float) ($data_summary['nominal_pending'])-($data_summary['nominal_pending_terbayar']) ;
$berkas_pengajuan = (int) ($data_pengajuan['berkas_pengajuan'] );
$nominal_pengajuan = (float) ($data_pengajuan['nominal_pengajuan']) ;
$terbit_sep = (int) ($data_pengajuanx['sep'] );

$berkas_terklaim_ranap = (int)($data_summary['berkas_final_ranap'] ); 
$nominal_ranap = (float) ($data_summary['nominal_final_ranap'] ) ;
$berkas_terklaim_rajal = (int)($data_summary['berkas_final_rajal'] ); 
$nominal_rajal = (float) ($data_summary['nominal_final_rajal'] ) ;
// Formatted Response JSON
$sql_rekap = "select if(sp.jenis='1','RAWAT INAP','RAWAT JALAN') kategori ,date_format(sp.tgl_krs,'%d') AS bulan,
count(*) AS berkas, SUM(sp.nominal_inacbg) AS nominal from tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id
                WHERE YEAR(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$tahun'  AND MONTH(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$bulan'  $cari
GROUP BY jenis,tgl_krs order by tgl_krs,jenis";

$res_rekap = mysqli_query($conn, $sql_rekap);

$rekap_matrix = [
    'RAWAT JALAN' => array_fill(1, 31, ['berkas' => 0, 'nominal' => 0]),
    'RAWAT INAP'  => array_fill(1, 31, ['berkas' => 0, 'nominal' => 0])
];

while ($row = mysqli_fetch_assoc($res_rekap)) {
    $kat = strtoupper($row['kategori']);
    $bln = (int)$row['bulan'];
    if (isset($rekap_matrix[$kat])) {
        $rekap_matrix[$kat][$bln] = [
            'berkas'  => (int)$row['berkas'],
            'nominal' => (float)$row['nominal']
        ];
    }
}

// ----------------------------------------------------
$sql_sep = "select if(sp.jenis='1','RAWAT INAP','RAWAT JALAN') kategori ,date_format(sp.tgl_sep,'%d') AS bulan,
count(*) AS berkas, SUM(sp.nominal_inacbg) AS nominal from tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id
                WHERE YEAR(sp.tgl_sep) = '$tahun'  AND MONTH(sp.tgl_sep) = '$bulan'  $cari
GROUP BY jenis,tgl_sep order by tgl_sep,jenis";

$res_sep = mysqli_query($conn, $sql_sep);

$sep_matrix = [
    'RAWAT JALAN' => array_fill(1, 31, ['berkas' => 0, 'nominal' => 0]),
    'RAWAT INAP'  => array_fill(1, 31, ['berkas' => 0, 'nominal' => 0])
];

while ($rerow = mysqli_fetch_assoc($res_sep)) {
    $rekat = strtoupper($rerow['kategori']);
    $rebln = (int)$rerow['bulan'];
    if (isset($sep_matrix[$rekat])) {
        $sep_matrix[$rekat][$rebln] = [
            'berkas'  => (int)$rerow['berkas'],
            'nominal' => (float)$rerow['nominal']
        ];
    }
}
$labels = [];
if (date('Y-m')== $tahun.'-'.$bulan)
{
	$xx =date('d');
}
else
{
	$xx=31;
}
for ($x==0;$x< $xx;$x++)
{
	$tgl=$tahun.'-'.$bulan.'-'.sprintf("%02d", $x+1);
$queryCapaian = "select sum(nominal_inacbg) inacbg,count(*) berkas from tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id
                WHERE date_format(sp.tgl_grouper,'%Y-%m-%d') = '$tgl'  and status_cd='final' and
				YEAR(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$tahun'  AND MONTH(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$bulan'  $cari ";
$resultCapaian = mysqli_query($conn, $queryCapaian);
if ($resultCapaian) {
    while ($row = mysqli_fetch_assoc($resultCapaian)) {
        $labels[] = sprintf("%02d", $x+1) ; 
        $dataCapaian[] = is_null($row['inacbg']) ? null : (int)$row['inacbg']; 
		   $berkas[] = is_null($row['berkas']) ? null : (int)$row['berkas']; 
    }
}
}


// ----------------------------------------------------
$sql_sep_jalan = "select sp.kode_poli,mu.unit_alias nama ,
count(*) AS berkas,sum(if (sp.status_cd='final',1,0)) selesai, SUM(if (sp.status_cd='final',sp.nominal_inacbg,0)) AS nominal from tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id
                 WHERE  sp.jenis='2' and 
	 YEAR(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$tahun'  AND MONTH(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '$bulan'  $cari 
GROUP BY mu.nama order by mu.nama";

$res_sep_jalan = mysqli_query($conn, $sql_sep_jalan);
 while ($row_jalan = mysqli_fetch_assoc($res_sep_jalan)) {
       $sep_jalan[] = [
            'nama'  =>  $row_jalan['nama'],
			 'kode_poli'  =>  $row_jalan['kode_poli'],
			'berkas'  => (int)$row_jalan['berkas'],
			'selesai'  => (int)$row_jalan['selesai'],
            'nominal' => (float)$row_jalan['nominal']
        ];
    }
echo json_encode([
    'status' => 'success',
    'summary' => [ 
		'terbit_sep'       => number_format($terbit_sep, 0, ',', '.'), 
        'diterima_ipkbpk'   => number_format($diterima_ipkbpk, 0, ',', '.'),
		 'belum_diterima_ipkbpk'   => number_format($belum_diterima_ipkbpk, 0, ',', '.'),
		  'belum_diterima_ipkbpk_rajal'   => number_format($belum_diterima_ipkbpk_rajal, 0, ',', '.'),
		   'belum_diterima_ipkbpk_ranap'   => number_format($belum_diterima_ipkbpk_ranap, 0, ',', '.'),
        'berkas_terklaim'   => number_format($berkas_terklaim, 0, ',', '.'), 
        'nominal' => 'Rp ' . number_format($nominal, 0, ',', '.'),
		'nominal_belumfinal' => 'Rp ' . number_format($nominal_belumfinal, 0, ',', '.'),
		'berkas_terklaim_belumfinal'   => number_format($berkas_terklaim_belumfinal, 0, ',', '.'), 
		'berkas_pengajuan'   => number_format($berkas_pengajuan, 0, ',', '.'),
        'nominal_pengajuan' => 'Rp ' . number_format($nominal_pengajuan, 0, ',', '.'),
		'krs_sep'   => number_format($krs_sep, 0, ',', '.') ,
		'nominal_rajal' => 'Rp ' . number_format($nominal_rajal, 0, ',', '.'),
		'nominal_ranap' => 'Rp ' . number_format($nominal_ranap, 0, ',', '.'),
		'berkas_terklaim_rajal'   => number_format($berkas_terklaim_rajal, 0, ',', '.'), 
		'berkas_terklaim_ranap'   => number_format($berkas_terklaim_ranap, 0, ',', '.')
    ],
    'rekap' => $rekap_matrix,
	'bulan' => $tahun.'-'.$bulan,
	'sep' => $sep_matrix,
	 'judul' => 'Grafik Capaian Grouping Bulan '.$namaBulan[(int)$bulan].' '.$tahun,
	 'labels' => $labels,
	 'capaian' => $dataCapaian,
	 'sep_rajal' =>  $sep_jalan,
'berkas' => $berkas 	 
]);

mysqli_close($conn);
?>