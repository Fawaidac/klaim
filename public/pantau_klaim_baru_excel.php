<?php
  header('Content-type: application/vnd.ms-excel');
  header('Content-Disposition: attachment; filename="laporan  .xls"'); header('Content-type: application/vnd.ms-excel');
  header('Content-Disposition: attachment; filename="laporan .xls"');
   	
 include("conn.php");
 $unit=$_GET['unit'];
$jenis=$_GET['jenis'];
if ($jenis == '')
{
	$cari ='';
}
elseif ($unit == '')
{
$cari="	and mu.parent_id = '$jenis'";
}
else
{
	$cari="	and mu.id = '$unit'";
}
 if($_GET['status'] == 'belumditerima')
				{
             $SQL = "SELECT if(sp.jenis = '1','Rawat Inap','Rawat Jalan') jenis,sp.no_sep,sp.no_rujukan,sp.no_kartu,sp.nama_pasien,sp.tgl_sep,sp.tgl_krs,sp.kelas,mu.nama unit,
			 (sp.prosedur_non_bedah+sp.prosedur_bedah+sp.konsultasi+sp.tenaga_ahli+sp.keperawatan+sp.penunjang+sp.radiologi+sp.laboratorium+sp.pelayanan_darah+
	 sp.rehabilitasi+sp.kamar+sp.rawat_intensif+sp.obat+sp.obat_kronis+sp.obat_kemoterapi+
sp.alkes+sp.bmhp+sp.sewa_alat) tarif_rs,sp.nominal_inacbg
                FROM   tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id 
                WHERE YEAR(sp.tgl_krs) = '".$_GET['tahun']."'   and  sp.nominal_inacbg =0
                  AND MONTH(sp.tgl_krs) = '".$_GET['bulan']."'  $cari
 "; 
 $judul="LAPORAN BELUM DITERIMA IPKBPK";
				}
	 if($_GET['status'] == 'belum')
				{
             $SQL = "SELECT if(sp.jenis = '1','Rawat Inap','Rawat Jalan') jenis,sp.no_sep,sp.no_rujukan,sp.no_kartu,sp.nama_pasien,sp.tgl_sep,sp.tgl_krs,sp.kelas,mu.nama unit,
			 (sp.prosedur_non_bedah+sp.prosedur_bedah+sp.konsultasi+sp.tenaga_ahli+sp.keperawatan+sp.penunjang+sp.radiologi+sp.laboratorium+sp.pelayanan_darah+
	 sp.rehabilitasi+sp.kamar+sp.rawat_intensif+sp.obat+sp.obat_kronis+sp.obat_kemoterapi+
sp.alkes+sp.bmhp+sp.sewa_alat) tarif_rs,sp.nominal_inacbg
                FROM   tbl_sep sp
left join b_ms_unit mu on mu.id=sp.unit_id 
                WHERE sp.jenis='2' and sp.kode_poli ='".$_GET['kode_poli']."' and sp.status_cd <> 'final' and
	 YEAR(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '".$_GET['tahun']."'  AND MONTH(if(sp.tgl_krs='0000-00-00',sp.tgl_pulang,sp.tgl_krs)) = '".$_GET['bulan']."' $cari
 "; 
 $judul="LAPORAN BELUM SELESAI";
				}			  
 ?>
 
 

	<div class="page">

		<div class="content">
			<div  style="text-align:centre"> <?php echo $judul?></span></div>
            
                            <table style="padding-top:10px;" align="left">
                                
 <tr>
					<td class="border_jdl">No</td>
					<td class="border_jdl">Jenis</td>
					<td class="border_jdl">Tanggal SEP</td>
					<td class="border_jdl">Tanggal KRS</td>
					<td class="border_jdl">NO Rujukan</td>
					<td class="border_jdl">NO SEP</td>
					<td class="border_jdl">No BPJS</td>
					<td class="border_jdl">Pasien</td> 
					<td class="border_jdl">Tempat Layanan</td> 
					<td class="border_jdl">Kelas</td>  
				</tr>
                
                <?php
				
					
		  $rs = mysqli_query($conn, $SQL);
            
            $no=1;
            $jumlah = 0;
            $total = 0;
			while($row=mysqli_fetch_array($rs)){
			
			?>
          
          
				
				<tr>

					<td class="isi1"><?php echo $no++;?></td>
					<td class="isi1"><?php echo $row['jenis'];?></td>
					<td class="isi1"><?php echo $row['tgl_sep'];?></td>
					<td class="isi2"><?php echo $row['tgl_krs'];?></td>
					<td class="isi2"><?php echo "'".$row['no_rujukan'];?></td>
					<td class="isi2"><?php echo "'".$row['no_sep'];?></td>
					<td class="isi2"><?php echo "'".$row['no_kartu'];?></td>
					<td class="isi2"><?php echo $row['nama_pasien'];?></td>
					<td class="isi2"><?php echo $row['unit'];?></td>
					<td class="isi2"><?php echo $row['kelas'];?></td>
				 
				</tr>

				<?php
			} 
                  ?>

			</table>
		 

		</div>
	</div>
 
 