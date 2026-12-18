(function () {
    'use strict';

    const controlBar = document.getElementById('control-bar');
    const unitsUrl = controlBar?.getAttribute('data-units-url') ?? '/klaim/units';
    const exportUrl = controlBar?.getAttribute('data-export-url') ?? '/klaim/export-excel';

    const jenisSelect = document.getElementById('filter-jenis');
    const unitSelect = document.getElementById('filter-unit');
    const bulanInput = document.getElementById('filter-bulan');
    const filterForm = document.getElementById('filter-form');

    const btnTampilkan = document.getElementById('btn-tampilkan');
    const btnTampilkanIcon = document.getElementById('btn-tampilkan-icon');
    const btnTampilkanSpinner = document.getElementById('btn-tampilkan-spinner');
    const btnTampilkanLabel = document.getElementById('btn-tampilkan-label');
    const loadingOverlay = document.getElementById('filter-loading-overlay');

    const MONTH_NAMES_FULL = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    function setFilterLoading(isLoading) {
        if (btnTampilkan) {
            btnTampilkan.disabled = isLoading;
        }
        if (btnTampilkanIcon) {
            if (isLoading) {
                btnTampilkanIcon.setAttribute('hidden', '');
            } else {
                btnTampilkanIcon.removeAttribute('hidden');
            }
        }
        if (btnTampilkanSpinner) {
            if (isLoading) {
                btnTampilkanSpinner.removeAttribute('hidden');
            } else {
                btnTampilkanSpinner.setAttribute('hidden', '');
            }
        }
        if (btnTampilkanLabel) {
            btnTampilkanLabel.textContent = isLoading ? 'Memuat...' : 'Tampilkan';
        }
        if (loadingOverlay) {
            if (isLoading) {
                loadingOverlay.removeAttribute('hidden');
            } else {
                loadingOverlay.setAttribute('hidden', '');
            }
        }
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function () {
            setFilterLoading(true);
        });
    }

    window.addEventListener('pageshow', function () {
        setFilterLoading(false);
    });

    function initCustomMonthPicker() {
        const picker = document.querySelector('.custom-month-picker');
        if (!picker || !bulanInput) {
            return;
        }

        const pickerId = picker.getAttribute('data-picker-id') || 'filter-bulan';
        const trigger = document.getElementById(`${pickerId}-trigger`);
        const display = document.getElementById(`${pickerId}-display`);
        const popover = document.getElementById(`${pickerId}-popover`);
        const yearLabel = document.getElementById(`${pickerId}-year-label`);
        const monthButtons = picker.querySelectorAll('.month-option');

        if (!trigger || !popover || !yearLabel) {
            return;
        }

        const now = new Date();
        const nowYear = now.getFullYear();
        const nowMonth = now.getMonth() + 1;

        function parseValue(val) {
            const match = /^(\d{4})-(\d{2})$/.exec(val || '');
            if (match) {
                return {
                    year: parseInt(match[1], 10),
                    month: Math.min(12, Math.max(1, parseInt(match[2], 10))),
                };
            }
            return { year: nowYear, month: nowMonth };
        }

        let selected = parseValue(bulanInput.value);
        let viewYear = selected.year;

        function renderPicker() {
            yearLabel.textContent = String(viewYear);

            if (display) {
                display.textContent = `${MONTH_NAMES_FULL[selected.month - 1]} ${selected.year}`;
            }

            monthButtons.forEach(function (btn) {
                const m = parseInt(btn.getAttribute('data-month') || '1', 10);
                const isSelected = (viewYear === selected.year && m === selected.month);
                const isCurrentMonth = (viewYear === nowYear && m === nowMonth);

                btn.className = 'month-option rounded-xl py-2 px-2 text-xs transition-colors text-center ';
                if (isSelected) {
                    btn.className += 'bg-accent text-white font-bold shadow-sm';
                } else if (isCurrentMonth) {
                    btn.className += 'bg-blush text-on-blush font-semibold border border-accent-soft/50 hover:bg-accent hover:text-white';
                } else {
                    btn.className += 'bg-canvas text-ink font-medium hover:bg-blush hover:text-on-blush';
                }
            });
        }

        function setOpen(isOpen) {
            if (isOpen) {
                selected = parseValue(bulanInput.value);
                viewYear = selected.year;
                renderPicker();
                popover.removeAttribute('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                popover.setAttribute('hidden', '');
                trigger.setAttribute('aria-expanded', 'false');
            }
        }

        function selectYearMonth(year, month) {
            selected = { year: year, month: month };
            viewYear = year;
            bulanInput.value = `${year}-${String(month).padStart(2, '0')}`;
            renderPicker();
            setOpen(false);
        }

        trigger.addEventListener('click', function () {
            const isCurrentlyOpen = !popover.hasAttribute('hidden');
            setOpen(!isCurrentlyOpen);
        });

        monthButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const month = parseInt(btn.getAttribute('data-month') || '1', 10);
                selectYearMonth(viewYear, month);
            });
        });

        picker.querySelectorAll('[data-picker-action]').forEach(function (actionBtn) {
            actionBtn.addEventListener('click', function () {
                const action = actionBtn.getAttribute('data-picker-action');
                if (action === 'prev-year') {
                    viewYear -= 1;
                    renderPicker();
                } else if (action === 'next-year') {
                    viewYear += 1;
                    renderPicker();
                } else if (action === 'today') {
                    selectYearMonth(nowYear, nowMonth);
                } else if (action === 'close') {
                    setOpen(false);
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!popover.hasAttribute('hidden') && !picker.contains(event.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !popover.hasAttribute('hidden')) {
                setOpen(false);
                trigger.focus();
            }
        });

        renderPicker();
    }

    initCustomMonthPicker();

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

    function getCurrentFilterParams() {
        const periodeVal = bulanInput?.value || '';
        const parts = periodeVal.split('-');
        const tahun = parts[0] || String(new Date().getFullYear());
        const bulan = parts[1] || String(new Date().getMonth() + 1).padStart(2, '0');

        return {
            tahun: tahun,
            bulan: bulan,
            jenis: jenisSelect?.value ?? '',
            unit: unitSelect?.value ?? '',
        };
    }

    function openExport(extraParams) {
        const base = getCurrentFilterParams();
        const params = new URLSearchParams(Object.assign({}, base, extraParams));
        window.open(`${exportUrl}?${params.toString()}`, '_blank');
    }

    async function loadUnitsForJenis(jenis, selectedUnit) {
        if (!unitSelect) {
            return;
        }

        unitSelect.innerHTML = '';
        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'All';
        unitSelect.appendChild(defaultOption);

        if (!jenis) {
            return;
        }

        try {
            const params = new URLSearchParams({ jenis: jenis });
            const response = await fetch(`${unitsUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                return;
            }

            const result = await response.json();
            if (result.status === 'success' && Array.isArray(result.units)) {
                result.units.forEach(function (item) {
                    const option = document.createElement('option');
                    option.value = item.id;
                    option.textContent = item.nama;
                    if (selectedUnit && String(item.id) === String(selectedUnit)) {
                        option.selected = true;
                    }
                    unitSelect.appendChild(option);
                });
            }
        } catch (error) {
            console.error('Gagal memuat unit layanan:', error);
        }
    }

    if (jenisSelect) {
        jenisSelect.addEventListener('change', function () {
            loadUnitsForJenis(jenisSelect.value, '');
        });
    }

    if (fileInput && fileNameDisplay) {
        fileInput.addEventListener('change', function () {
            fileNameDisplay.textContent =
                fileInput.files && fileInput.files.length > 0
                    ? fileInput.files[0].name
                    : 'No file chosen';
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
            showToast('Menyiapkan unduhan Excel berkas belum diterima IPKBPK.');
            openExport({ status: 'belumditerima' });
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
                leftSpan.textContent = `Tanggal ${day}`;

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
            const kodePoli = button.getAttribute('data-kode-poli') ?? '';
            showToast(`Menyiapkan unduhan Excel SEP KRS belum final untuk ${unitName}.`);
            openExport({ status: 'belum', kode_poli: kodePoli });
        });
    });
})();
