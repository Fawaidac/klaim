(function () {
    'use strict';

    const fileInput = document.getElementById('excel-upload');
    const fileNameDisplay = document.getElementById('file-name-display');
    const toast = document.getElementById('action-toast');
    const toastText = document.getElementById('action-toast-text');
    const closeToast = document.getElementById('btn-close-toast');

    function showToast(message) {
        if (!toast || !toastText) {
            return;
        }
        toastText.textContent = message;
        toast.removeAttribute('hidden');
    }

    if (fileInput && fileNameDisplay) {
        fileInput.addEventListener('change', function () {
            fileNameDisplay.textContent =
                fileInput.files && fileInput.files.length > 0
                    ? fileInput.files[0].name
                    : 'No file chosen';
        });
    }

    const btnTampilkan = document.getElementById('btn-tampilkan');
    if (btnTampilkan) {
        btnTampilkan.addEventListener('click', function () {
            const jenis = document.getElementById('filter-jenis')?.value ?? 'ALL';
            const unit = document.getElementById('filter-unit')?.value ?? 'All';
            const bulan = document.getElementById('filter-bulan')?.value ?? '';
            showToast(`Filter diterapkan: Layanan ${jenis}, Unit ${unit}, Periode ${bulan}.`);
        });
    }

    const btnKirimData = document.getElementById('btn-kirim-data');
    if (btnKirimData) {
        btnKirimData.addEventListener('click', function () {
            const hasFile = Boolean(fileInput && fileInput.files && fileInput.files.length > 0);
            showToast(
                hasFile
                    ? `Berkas ${fileInput.files[0].name} siap dikirim.`
                    : 'Pilih berkas Excel (.xlsx) terlebih dahulu.'
            );
        });
    }

    const btnSyncKlaim = document.getElementById('btn-sync-klaim');
    if (btnSyncKlaim) {
        btnSyncKlaim.addEventListener('click', function () {
            showToast('Sinkronisasi data klaim INACBG sedang diproses.');
        });
    }

    const btnDownloadIpkbpk = document.getElementById('btn-download-ipkbpk');
    if (btnDownloadIpkbpk) {
        btnDownloadIpkbpk.addEventListener('click', function () {
            showToast('Menyiapkan unduhan Excel untuk 432 berkas belum diterima IPKBPK.');
        });
    }

    if (closeToast && toast) {
        closeToast.addEventListener('click', function () {
            toast.setAttribute('hidden', '');
        });
    }

    const chartDetail = document.getElementById('daily-chart-detail');
    const barGroups = document.querySelectorAll('.daily-bar-group');

    if (chartDetail && barGroups.length > 0) {
        barGroups.forEach(function (group) {
            group.addEventListener('mouseenter', function () {
                const day = group.getAttribute('data-day') ?? '';
                const sep = group.getAttribute('data-sep') ?? '0';
                const inacbg = group.getAttribute('data-inacbg') ?? 'Rp 0';

                const leftSpan = document.createElement('span');
                leftSpan.className = 'font-semibold text-on-ice-mint';
                leftSpan.textContent = `Tanggal ${day} 2026`;

                const rightSpan = document.createElement('span');
                rightSpan.className = 'font-bold text-on-blush tabular-nums';
                rightSpan.textContent = `SEP: ${sep} kasus · INACBG: ${inacbg}`;

                chartDetail.replaceChildren(leftSpan, rightSpan);
            });
        });
    }

    document.querySelectorAll('.btn-dl-unit').forEach(function (button) {
        button.addEventListener('click', function () {
            const unitName = button.getAttribute('data-unit') ?? '';
            showToast(`Menyiapkan unduhan Excel SEP KRS untuk ${unitName}.`);
        });
    });
})();
