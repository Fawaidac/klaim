<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PANTAU KLAIM</title>
    <script src="https://cdn.tailwindcss.com"></script>
	    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@2.2.1/dist/chartjs-plugin-annotation.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
</head>
<?php

 include("conn.php");
 ?>
<body class="bg-[#eaf8f0] min-h-screen p-4 text-slate-700">
 <style>
        
       

        /* Header Grafik */
        .chart-header {
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 16px;
        }

        .chart-header h2 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-main);
        }

        .chart-header p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .chart-wrapper {
            position: relative;
            height: 380px;
            width: 100%;
        }
    </style>
    <header class="flex justify-between items-center mb-6 px-4">
        <div class="w-24"></div>
        <h1 class="text-2xl font-bold text-[#0f5338] tracking-wide border-b-4 border-[#0f5338] pb-1">PANTAU KLAIM BARU</h1>
        <div class="flex flex-wrap items-center gap-1.5 font-semibold text-[10px]">
	   <a href="."><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">SICANTIK</button></a>
      <a href="keuangan.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">KEUANGAN</button></a>
     <a href="kunjungan.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">KUNJUNGAN</button></a>
	  <a href="kunjungan_unit.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">KUNJUNGAN PER UNIT</button></a>
	   <a href="pantau_klaim.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">PANTAU KLAIM</button></a>
	   <a href="grafik_pelayanan.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">GRAFIK PELAYANAN</button></a>
	   <a href="dashboard_igd.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">DASHBOARD IGD</button></a>
	      <a href="dashboard_ranap.php"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200">DASHBOARD KLAIM RANAP</button></a>
        	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    </div>
    </header>

    <div class="max-w-[1400px] mx-auto space-y-4">
        
        <!-- Filter & Action Bar -->
        <div class="bg-white p-4 rounded-xl shadow-sm space-y-4">
            
            
            <div class="flex flex-wrap   gap-4">
			 <div class="flex items-center gap-2 text-xs font-semibold">
			  <label  >Jenis Layanan</label>
                     <select  name="cmbJnsLay"  class="select2" id="cmbJnsLay"  >
																<option  value=""  >ALL</option>		 
																		<?php
																		
																			$kuerix="select * from b_ms_unit mu where mu.id in (1,27) order by mu.nama";
																			$queryx=mysqli_query($conn,$kuerix)or die(mysqli_error());
																			while ($rowx = mysqli_fetch_array($queryx)) {
																				 
																				echo ' <option  value="'. $rowx['id'].'"  '.($_GET['cmbJnsLay']== $rowx['id'] ?'selected':'').' >'. $rowx['nama'].'</option>';
																				   } 
                   ?>
																	</select>
               
			   
                </div>
				<div class="flex items-center gap-2 text-xs font-semibold">
			  <label> Unit Layanan</label>
                 <select  name="unit"  class="select2" id="unit"   >
					 
																	</select>
                </div>
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <label for="filter-periode">PILIH BULAN:</label>
                    <input type="month" id="filter-periode" value="<?php echo date("Y-m") ?>" class="border border-gray-300 rounded px-2 py-1 bg-white text-gray-700 focus:outline-none focus:ring-1 focus:ring-emerald-600">
                    <button id="btn-tampilkan" onclick="loadDataKlaim()" class="bg-[#0f5338] text-white px-3 py-1.5 rounded text-xs hover:bg-emerald-900 transition-colors">TAMPILKAN</button>
					
               <form action="proses_natif.php" method="POST" enctype="multipart/form-data">
        <label>Pilih File Excel (.xlsx):</label><br><br>
        <input type="file" name="file_excel" accept=".xlsx" required><br><br>
        <button class="bg-[#0f5338] text-white px-3 py-1.5 rounded text-xs hover:bg-emerald-900 transition-colors" type="submit" name="upload">Kirim Data</button>
    </form>
	<a href="update_klaim.php" target="blank"> <button  class="bg-[#ff53cf] text-white px-3 py-1.5 rounded text-xs hover:bg-emerald-900 transition-colors">SINKRON DATA KLAIM</button></a>
			   </div>

                 
            </div>
        </div>

        <!-- Summary Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            
			<div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:rgb(15 76 56 / 80%)">
			 
			<div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">  SEP YANG KRS</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-krs-sep">0</p>
                <p class="text-[10px] text-gray-400">Total Pasien SEP YANG KRS </p>
            </div>
		 <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">  SEP YANG TERBIT</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-terbit-sep">0</p>
                <p class="text-[10px] text-gray-400">Total Pasien SEP YANG TERBIT </p>
            </div>
			</div>
			 <div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:green">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">DITERIMA IPKBPK</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-diterima">0</p>
                <p class="text-[10px] text-gray-400">Berkas diterima oleh bagian klaim berkas lengkap</p>
            </div>
			<div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BELUM DITERIMA IPKBPK  
				 </p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-belum-diterima">0</p>
                <p class="text-[10px] text-gray-400">Berkas belum lengkap<br>
				 <button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 " onclick="excelbelumditerima()">Download Excel</button></p>
            </div>
			</div>
			 <div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:grey">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BERKAS GROUPING FINAL KLAIM</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-terklaim">0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			  <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">NOMINAL FINAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-nominal">Rp 0</p>
                <p class="text-[10px] text-gray-400">Total tarif INACBG</p>
            </div>
			</div>
			
			 <div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:red">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BERKAS GROUPING BELUM FINAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-terklaim-belumfinal">0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			  <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">NOMINAL BELUM FINAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-nominal-belumfinal">Rp 0</p>
                <p class="text-[10px] text-gray-400">Total tarif INACBG belum Final</p>
            </div>
			</div>
			<div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:white">
             
			</div>
			<div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:green">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BELUM DITERIMA IPKBPK RANAP</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-belum-diterima-ranap">0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			  <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BELUM DITERIMA IPKBPK RAJAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-belum-diterima-rajal">Rp 0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			</div>
			  <div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:grey">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-10">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BERKAS GROUPING FINAL KLAIM RANAP</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-terklaim-ranap">0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			  <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">NOMINAL FINAL RANAP</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-nominal-ranap">Rp 0</p>
                <p class="text-[10px] text-gray-400">Total tarif INACBG</p>
            </div>
			 <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">BERKAS GROUPING FINAL KLAIM RAJAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-terklaim-rajal">0</p>
                <p class="text-[10px] text-gray-400">Jumlah kasus di INACBG</p>
            </div>
			  <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-50">
                <p class="text-[11px] font-bold text-gray-500 tracking-wider">NOMINAL FINAL RAJAL</p>
                <p class="text-2xl font-black text-slate-800 my-1" id="sum-nominal-rajal">Rp 0</p>
                <p class="text-[10px] text-gray-400">Total tarif INACBG</p>
            </div>
			</div>
			 <div class="grid     p-4 gap-4 rounded-xl shadow-sm border border-emerald-50" style="background-color:white">
           
			</div>
			  
        </div>
  <div class="bg-white p-4 rounded-xl shadow-sm space-y-3">
        

        <div class="chart-wrapper">
            <canvas id="capaianChart"></canvas>
        </div>
    </div>
		   <div class="bg-white p-4 rounded-xl shadow-sm space-y-3">
            <h2 class="text-xs font-bold text-[#0f5338] tracking-wide" id="table-title">REKAPITULASI HARIAN SEP KRS </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse min-w-[1200px]">
                    <thead>
                        <tr class="bg-[#0f5338] text-white font-bold text-center">
                            <th   class="p-2 border border-emerald-800 w-32">KATEGORI</th>
							 <script>
                                for(let i=1; i<=31; i++) {
                                    document.write('<th class="p-1 border border-emerald-800">'+i+'</th>');
                                }
                            </script>
                             
                        </tr>
                       
                    </thead>
                    <tbody id="table-body" class="text-gray-700 text-[11px]">
                        <!-- Data diisi oleh JavaScript AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
		<div class="bg-white p-4 rounded-xl shadow-sm space-y-3">
            <h2 class="text-xs font-bold text-[#0f5338] tracking-wide" id="table-title">REKAPITULASI HARIAN SEP TERBIT </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse min-w-[1200px]">
                    <thead>
                        <tr class="bg-[#0f5338] text-white font-bold text-center">
                            <th   class="p-2 border border-emerald-800 w-32">KATEGORI</th>
							 <script>
                                for(let i=1; i<=31; i++) {
                                    document.write('<th class="p-1 border border-emerald-800">'+i+'</th>');
                                }
                            </script>
                             
                        </tr>
                       
                    </thead>
                    <tbody id="table-body-sep" class="text-gray-700 text-[11px]">
                        <!-- Data diisi oleh JavaScript AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
		<div class="bg-white p-4 rounded-xl shadow-sm space-y-3">
            <h2 class="text-xs font-bold text-[#0f5338] tracking-wide" id="table-title">SEP KRS RAWAT JALAN </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse min-w-[1200px]">
                    <thead>
                        <tr class="bg-[#0f5338] text-white font-bold text-center">
						 <th   class="p-2 border border-emerald-800 w-1">NO</th>
                            <th   class="p-2 border border-emerald-800 w-32">UNIT</th>
							 <th   class="p-2 border border-emerald-800 w-32">SEP KRS</th>
							 <th   class="p-2 border border-emerald-800 w-32">SEP FINAL KLAIM</th>
							 <th   class="p-2 border border-emerald-800 w-32">NOMINAL SEP FINAL KLAIM</th>
							 <th   class="p-2 border border-emerald-800 w-32">SISA SEP KRS</th>
							 <th   class="p-2 border border-emerald-800 w-32">PROSENTASE PENYELESAIAN</th>
							 <th   class="p-2 border border-emerald-800 w-32"> </th>
                        </tr>
                       
                    </thead>
                    <tbody id="table-body-sep-rajal" class="text-gray-700 text-[11px]">
                        <!-- Data diisi oleh JavaScript AJAX -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
 

 <script>
 carilayanan($('#cmbJnsLay').val(),<?php echo $_GET['unit']?>);
  $(document).on('change','#cmbJnsLay',function(e){
  var jenis =$('#cmbJnsLay').val();
carilayanan(jenis,'');
 }); 
  function carilayanan(jenis,unit)
 {
	  
$.ajax({
			type: 'POST', 
			url: 'list_unit.php', 
			 data:{jenis:jenis,unit:unit},
			 success: function(response) {  
			  
				$('#unit').html(response); 
				 
			}
		});
 };
 </script>
<script>
  function excelbelumditerima() {
	   const periodeVal = document.getElementById('filter-periode').value;
	    const jenis = $('#cmbJnsLay').val();
		 const unit = $('#unit').val();
	    const year = periodeVal.split('-')[0];
		 const month = periodeVal.split('-')[1];
   window.open("pantau_klaim_baru_excel.php?tahun="+year+  
		"&bulan="+month+"&jenis="+jenis+"&unit="+unit+"&status=belumditerima",'_blank' 
		);
  };
      function excelbelum(kode_poli) {
		  
	   const periodeVal = document.getElementById('filter-periode').value;
	    const jenis = $('#cmbJnsLay').val();
		 const unit = $('#unit').val(); 
	    const year = periodeVal.split('-')[0];
		 const month = periodeVal.split('-')[1];
   window.open("pantau_klaim_baru_excel.php?tahun="+year+  
		"&bulan="+month+"&jenis="+jenis+"&unit="+unit+"&kode_poli="+kode_poli+"&status=belum",'_blank' 
		);
  }
</script>
   <!-- SCRIPT AJAX FETCH DATA -->
   <script>
 
    Chart.register(ChartDataLabels);

    let myChart = null;

    function createChart( labels, capaianData, titleText,berkas) {
        const ctx = document.getElementById('capaianChart').getContext('2d');

        if (myChart) {
            myChart.destroy();
        }

        myChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'SEP',
                    data: berkas,
                    backgroundColor: '#D6E03F',
                    hoverBackgroundColor: '#9CA608',
                    borderRadius: 2,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7,
					yAxisID: 'y1', // Menggunakan sumbu Y sebelah kanan
                },{
                    label: 'INACBG',
                    data: capaianData,
                    backgroundColor: '#4682B4',
                    hoverBackgroundColor: '#36648B',
                    borderRadius: 2,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7,
					yAxisID: 'y', // Menggunakan sumbu Y sebelah kiri
                }]
            },
            options: {
               responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 25, right: 20, left: 10, bottom: 10 }
                },
                plugins: {
					title: {
                        display: true,
                        text: titleText || 'GRAFIK KUNJUNGAN',
                        color: '#333333',
                        
                        padding: {
                            top: 10,
                            bottom: 20
                        }
                    },
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true }
                    },
                    tooltip: {
        callbacks: {
          // Mengubah format angka pada tooltip saat kursor diarahkan ke grafik
          label: function(context) {
            let label = context.dataset.label || '';
            if (label) {
              label += ': ';
            }
            if (context.parsed.y !== null) {
              label += new Intl.NumberFormat('id-ID', {
                currency: 'IDR',
                maximumFractionDigits: 0
              }).format(context.parsed.y);
            }
            return label;
          }
        }
      },
                    datalabels: {
                        anchor: 'end',
                        align: 'end',
                        offset: 4, 
                        font: { weight: 'bold', size: 11 },
                        formatter: function(value, context) {
          return new Intl.NumberFormat('id-ID', { 
            currency: 'IDR',
            maximumFractionDigits: 0
          }).format(value);
        }
                    },
                    annotation: {
                        annotations: {
                            target12M: {
                                type: 'line',
                                yMin: 1000000000,
                                yMax: 1000000000,
                                borderColor: '#A52A2A',
                                borderWidth: 2,
                                label: {
                                    display: true,
                                    content: String('Target 1 M Perhari'),
                                    position: 'start',
                                    backgroundColor: 'transparent',
                                    color: '#A52A2A',
                                    font: { size: 11, weight: 'bold' },
                                    yAdjust: -10
                                }
                            } 
                        }
                    }
                },
               scales: {
      y: {
        ticks: {
          // Mengubah format angka pada sumbu Y menjadi format Rupiah
          callback: function(value, index, ticks) {
            return new Intl.NumberFormat('id-ID', {
              style: 'currency',
              currency: 'IDR',
              maximumFractionDigits: 0
            }).format(value);
          }
        }
      }
    }
            }
        });
    }

   
  
    
</script>
    <script>
	 
        function formatRupiah(number) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(number);
        }

        function formatNumber(number) {
            return new Intl.NumberFormat('id-ID').format(number);
        }

        async function loadDataKlaim() {
            const periodeVal = document.getElementById('filter-periode').value;
			 const jenis = $('#cmbJnsLay').val();
		 const unit = $('#unit').val();
            const btn = document.getElementById('btn-tampilkan');
            
            btn.innerText = 'LOADING...';
            btn.disabled = true;

            try {
				 
                const response = await fetch(`pantau_klaim_baru_data.php?periode=${periodeVal}&jenis=${jenis}&unit=${unit}`);
                const result = await response.json();


                if (result.status === 'success') {
                    // Update Title Tahun Table
                    const year = periodeVal.split('-')[0];
					 
                     createChart(  result.labels, result.capaian, result.judul, result.berkas); 
                    
                    document.getElementById('sum-terbit-sep').innerText  = result.summary.terbit_sep;
					document.getElementById('sum-krs-sep').innerText  = result.summary.krs_sep;
			 
                    document.getElementById('sum-diterima').innerText = result.summary.diterima_ipkbpk;
					 document.getElementById('sum-belum-diterima').innerText = result.summary.belum_diterima_ipkbpk;
                    document.getElementById('sum-terklaim').innerText = result.summary.berkas_terklaim;
					 
                    document.getElementById('sum-nominal').innerText  = result.summary.nominal;
					 document.getElementById('sum-nominal-belumfinal').innerText  = result.summary.nominal_belumfinal;
					  document.getElementById('sum-terklaim-belumfinal').innerText = result.summary.berkas_terklaim_belumfinal;
					  
					  document.getElementById('sum-terklaim-ranap').innerText = result.summary.berkas_terklaim_ranap;
					  document.getElementById('sum-terklaim-rajal').innerText = result.summary.berkas_terklaim_rajal;
					  document.getElementById('sum-nominal-ranap').innerText  = result.summary.nominal_ranap;
					  document.getElementById('sum-nominal-rajal').innerText  = result.summary.nominal_rajal;
					  
					  document.getElementById('sum-belum-diterima-rajal').innerText = result.summary.belum_diterima_ipkbpk_rajal;
					  document.getElementById('sum-belum-diterima-ranap').innerText = result.summary.belum_diterima_ipkbpk_ranap;
					 

                   // Update Tabel Rekapitulasi Dynamic
                    const ralan = result.rekap['RAWAT JALAN'];
                    const ranap = result.rekap['RAWAT INAP'];
 let htmlBody = `
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-2 border font-bold"> </td>`;
                    
                    for (let m = 1; m <= 31; m++) {
					 const tanggalString = result.bulan+'-'+m;
const tanggal = new Date(tanggalString);
const hariLengkap = tanggal.toLocaleDateString('id-ID', { weekday: 'long' });
if (hariLengkap == 'Minggu' || hariLengkap == 'Sabtu' )
{
	var back='background-color:red';
}
else
{
	var back='';
}
                        htmlBody += `
                            <td class="p-2 border text-center" style="${back}">${hariLengkap} </td>
                             `;
                    }

                      htmlBody += `
                       </tr> <tr class="border-b hover:bg-gray-50">
                            <td class="p-2 border font-bold">RAWAT JALAN</td>`;
                    
                    for (let m = 1; m <= 31; m++) {
					 
                        htmlBody += `
                            <td class="p-2 border text-center">${formatNumber(ralan[m].berkas)}</td>
                             `;
                    }
                    htmlBody += `</tr><tr class="border-b hover:bg-gray-50"><td class="p-2 border font-bold">RAWAT INAP</td>`;

                    for (let m = 1; m <= 31; m++) {
                        htmlBody += `
                            <td class="p-2 border text-center">${formatNumber(ranap[m].berkas)}</td>
                             `;
                    }
                    htmlBody += `</tr><tr class="bg-emerald-50/50 font-bold border-t-2 border-emerald-800">
                        <td class="p-2 border text-[#0f5338]">TOTAL</td>`;

                    for (let m = 1; m <= 31; m++) {
                        const totalBerkas = ralan[m].berkas + ranap[m].berkas;
                         
                        htmlBody += `
                            <td class="p-2 border text-center text-[#0f5338]">${formatNumber(totalBerkas)}</td>
                             `;
                    }
                    htmlBody += `</tr>`;

                    document.getElementById('table-body').innerHTML = htmlBody;
					
					
					 // Update Tabel Rekapitulasi Dynamic
                    const reralan = result.sep['RAWAT JALAN'];
                    const reranap = result.sep['RAWAT INAP'];
 let rehtmlBody = `
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-2 border font-bold"> </td>`;
                    
                    for (let m = 1; m <= 31; m++) {
					 const tanggalString = result.bulan+'-'+m;
const tanggal = new Date(tanggalString);
const hariLengkap = tanggal.toLocaleDateString('id-ID', { weekday: 'long' });
if (hariLengkap == 'Minggu' || hariLengkap == 'Sabtu' )
{
	var back='background-color:red';
}
else
{
	var back='';
}
                        rehtmlBody += `
                            <td class="p-2 border text-center" style="${back}">${hariLengkap} </td>
                             `;
                    }

                      rehtmlBody += `
                       </tr>  
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-2 border font-bold">RAWAT JALAN</td>`;
                    
                    for (let m = 1; m <= 31; m++) {
                        rehtmlBody += `
                            <td class="p-2 border text-center">${formatNumber(reralan[m].berkas)}</td> `;
                    }
                    rehtmlBody += `</tr><tr class="border-b hover:bg-gray-50"><td class="p-2 border font-bold">RAWAT INAP</td>`;

                    for (let m = 1; m <= 31; m++) {
                        rehtmlBody += `
                            <td class="p-2 border text-center">${formatNumber(reranap[m].berkas)}</td> `;
                    }
                    rehtmlBody += `</tr><tr class="bg-emerald-50/50 font-bold border-t-2 border-emerald-800">
                        <td class="p-2 border text-[#0f5338]">TOTAL</td>`;

                    for (let m = 1; m <= 31; m++) {
                        const totalBerkas = reralan[m].berkas + reranap[m].berkas;
                        const totalNominal = reralan[m].nominal + reranap[m].nominal;
                        rehtmlBody += `
                            <td class="p-2 border text-center text-[#0f5338]">${formatNumber(totalBerkas)}</td> `;
                    }
                    rehtmlBody += `</tr>`;

                    document.getElementById('table-body-sep').innerHTML = rehtmlBody;
					 
					 rehtmlBodyrajal ='';
					   for (let m = 0; m < result.sep_rajal.length; m++) {
                       rehtmlBodyrajal += `<tr>`;
                        rehtmlBodyrajal += `
						 <td class="p-2 border text-left text-[#0f5338]">${m+1}</td> 
                            <td class="p-2 border text-left text-[#0f5338]">${result.sep_rajal[m].nama}</td> 
							 <td class="p-2 border text-right text-[#0f5338]">${formatNumber(result.sep_rajal[m].berkas)}</td> 
							 <td class="p-2 border text-right text-[#0f5338]">${formatNumber(result.sep_rajal[m].selesai)}</td> 
							 <td class="p-2 border text-right text-[#0f5338]">${formatRupiah(result.sep_rajal[m].nominal)}</td>
 <td class="p-2 border text-right text-[#0f5338]">${formatNumber(result.sep_rajal[m].berkas - result.sep_rajal[m].selesai)}</td>
<td class="p-2 border text-right text-[#0f5338]">${roundNumber(result.sep_rajal[m].selesai/result.sep_rajal[m].berkas *100,0)} %</td> 
<td class="p-2 border text-right text-[#0f5338]"><button class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 " onclick="excelbelum('${result.sep_rajal[m].kode_poli}')">Download Excel</button></td> 
 `;
   rehtmlBodyrajal += `</tr>`;
                    }
                  
					document.getElementById('table-body-sep-rajal').innerHTML = rehtmlBodyrajal;
					 
                }
            } catch (error) {
                console.error('Error fetching data:', error);
                alert('Gagal mengambil data dari server.');
            } finally {
                btn.innerText = 'TAMPILKAN';
                btn.disabled = false;
            }
        }
function roundNumber(value, decimals) {
  const factor = Math.pow(10, decimals);
  return Math.round(value * factor) / factor;
}
        // Load data awal saat pertama kali halaman terbuka
        document.addEventListener('DOMContentLoaded', loadDataKlaim);
    </script>
</body>
</html>