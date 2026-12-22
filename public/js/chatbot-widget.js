(function () {
    'use strict';

    const REQUEST_TIMEOUT_MS = 45000;

    const widget = document.getElementById('chatbot-widget');
    const toggleBtn = document.getElementById('btn-toggle-chatbot');
    const resetBtn = document.getElementById('btn-reset-chatbot');
    const closeBtn = document.getElementById('btn-close-chatbot');
    const popup = document.getElementById('chatbot-popup');
    const fabIcon = document.getElementById('chatbot-fab-icon');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const sendBtn = document.getElementById('btn-send-chatbot');
    const messagesContainer = document.getElementById('chatbot-messages');

    if (!widget || !toggleBtn || !popup || !messagesContainer) {
        return;
    }

    const diagnoseUrl = widget.getAttribute('data-diagnose-url') || '/api/klaim/diagnosa-ai';
    const csrfToken =
        widget.getAttribute('data-csrf') ||
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
        '';

    const STEPS = [
        {
            field: 'keluhan_utama',
            placeholder: 'Langkah 1/3: Tulis keluhan utama...',
            promptSegments: [
                { text: 'Halo! Saya ' },
                { text: 'Soesie', bold: true },
                { text: ', asisten rekomendasi kode ICD-10 & ICD-9. Kita mulai dengan ' },
                { text: 'Langkah 1/3', bold: true, accent: true },
                { text: ': apa ' },
                { text: 'keluhan utama', bold: true },
                { text: ' pasien saat ini?' },
            ],
            quickPrompts: [
                { label: 'Penurunan kesadaran', value: 'Penurunan kesadaran' },
                { label: 'Demam tinggi & batuk', value: 'Demam tinggi & batuk' },
                { label: 'Nyeri dada menjalar', value: 'Nyeri dada menjalar' },
            ],
        },
        {
            field: 'riwayat_penyakit_dahulu',
            placeholder: 'Langkah 2/3: Tulis riwayat penyakit dahulu...',
            promptSegments: [
                { text: 'Baik, dicatat. Lanjut ke ' },
                { text: 'Langkah 2/3', bold: true, accent: true },
                { text: ': bagaimana ' },
                { text: 'riwayat penyakit dahulu (RPD)', bold: true },
                { text: ' pasien?' },
            ],
            quickPrompts: [
                { label: 'Tidak ada', value: 'Tidak ada' },
                { label: 'HT tidak terkontrol', value: 'Hipertensi tidak terkontrol' },
                { label: 'Diabetes melitus', value: 'Diabetes melitus' },
            ],
        },
        {
            field: 'riwayat_penyakit_sekarang',
            placeholder: 'Langkah 3/3: Tulis riwayat penyakit sekarang...',
            promptSegments: [
                { text: 'Terakhir, ' },
                { text: 'Langkah 3/3', bold: true, accent: true },
                { text: ': ceritakan singkat ' },
                { text: 'riwayat penyakit sekarang (RPS)', bold: true },
                { text: ' atau kronologi keluhan pasien.' },
            ],
            quickPrompts: [
                { label: 'Tidak ada', value: 'Tidak ada' },
                { label: 'Tidak sadar sejak pagi', value: 'Pasien datang dengan keluhan tidak sadar sejak pagi' },
                { label: 'Demam 3 hari memberat', value: 'Demam tinggi sejak 3 hari lalu disertai batuk berdahak' },
            ],
        },
    ];

    let sessionId = generateSessionId();
    let step = 0;
    let answers = createEmptyAnswers();
    let lastPayload = null;
    let isSubmitting = false;
    let activeAbortController = null;
    let activeTimerId = null;

    function generateSessionId() {
        const rand = Math.random().toString(36).substring(2, 6).padEnd(4, '0');
        return `cek-${Date.now()}-${rand}`;
    }

    function createEmptyAnswers() {
        return {
            keluhan_utama: '',
            riwayat_penyakit_dahulu: '',
            riwayat_penyakit_sekarang: '',
        };
    }

    function scrollToBottom() {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function setOpen(isOpen) {
        if (isOpen) {
            popup.removeAttribute('hidden');
            toggleBtn.setAttribute('aria-expanded', 'true');
            toggleBtn.setAttribute('aria-label', 'Tutup Asisten Chatbot');
            if (fabIcon) {
                fabIcon.textContent = 'close';
            }
            if (input && !input.disabled) {
                input.focus();
            }
        } else {
            popup.setAttribute('hidden', '');
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.setAttribute('aria-label', 'Buka Asisten Chatbot');
            if (fabIcon) {
                fabIcon.textContent = 'chat';
            }
        }
    }

    function isPopupOpen() {
        return !popup.hasAttribute('hidden');
    }

    function setInputState(disabled, placeholderText) {
        if (input) {
            input.disabled = disabled;
            if (typeof placeholderText === 'string') {
                input.placeholder = placeholderText;
            }
        }
        if (sendBtn) {
            sendBtn.disabled = disabled;
        }
    }

    function removeQuickPrompts() {
        const existing = messagesContainer.querySelectorAll('.chatbot-quick-prompts-wrap');
        existing.forEach(function (el) {
            el.remove();
        });
        const initialQuick = document.getElementById('chatbot-quick-prompts');
        if (initialQuick) {
            initialQuick.remove();
        }
    }

    function appendQuickPrompts(prompts) {
        removeQuickPrompts();
        if (!Array.isArray(prompts) || prompts.length === 0) {
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'chatbot-quick-prompts-wrap flex flex-wrap gap-1.5 mt-1';

        prompts.forEach(function (item) {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className =
                'chatbot-quick-prompt rounded-full border border-border-soft bg-card px-3 py-1 text-[11px] font-semibold text-on-blush hover:bg-blush hover:border-accent-soft transition-colors';
            btn.setAttribute('data-prompt', item.value);
            btn.textContent = item.label;
            btn.addEventListener('click', function () {
                handleUserInput(item.value);
            });
            wrap.appendChild(btn);
        });

        messagesContainer.appendChild(wrap);
        scrollToBottom();
    }

    function appendUserBubble(text) {
        const bubble = document.createElement('div');
        bubble.className =
            'bg-accent text-white rounded-2xl rounded-tr-sm px-3.5 py-2.5 text-xs leading-relaxed shadow-sm max-w-[85%] self-end break-words';
        bubble.textContent = text;
        messagesContainer.appendChild(bubble);
        scrollToBottom();
    }

    function appendBotPromptBubble(segments) {
        const bubble = document.createElement('div');
        bubble.className =
            'bg-card border border-border-soft text-ink rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs leading-relaxed shadow-sm max-w-[85%] self-start';

        segments.forEach(function (seg) {
            if (seg.bold) {
                const strong = document.createElement('strong');
                strong.className = seg.accent ? 'font-bold text-on-blush' : 'font-bold';
                strong.textContent = seg.text;
                bubble.appendChild(strong);
            } else {
                bubble.appendChild(document.createTextNode(seg.text));
            }
        });

        messagesContainer.appendChild(bubble);
        scrollToBottom();
    }

    function appendInlineBoldText(parent, text) {
        const regex = /\*\*([^*]+)\*\*/g;
        let lastIndex = 0;
        let match;

        while ((match = regex.exec(text)) !== null) {
            if (match.index > lastIndex) {
                parent.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
            }
            const strong = document.createElement('strong');
            strong.className = 'font-bold text-ink';
            strong.textContent = match[1];
            parent.appendChild(strong);
            lastIndex = regex.lastIndex;
        }

        if (lastIndex < text.length) {
            parent.appendChild(document.createTextNode(text.slice(lastIndex)));
        }
    }

    function buildFormattedNarasi(narasiText) {
        const container = document.createElement('div');
        container.className = 'flex flex-col gap-1.5 text-xs text-ink leading-relaxed';

        const lines = String(narasiText || '').split(/\r?\n/);
        let currentList = null;

        lines.forEach(function (rawLine) {
            const line = rawLine.trim();

            if (!line) {
                currentList = null;
                return;
            }

            if (line.startsWith('- ')) {
                if (!currentList) {
                    currentList = document.createElement('ul');
                    currentList.className = 'flex flex-col gap-1 pl-3.5 list-disc marker:text-accent';
                    container.appendChild(currentList);
                }
                const li = document.createElement('li');
                appendInlineBoldText(li, line.slice(2).trim());
                currentList.appendChild(li);
            } else {
                currentList = null;
                const p = document.createElement('p');
                appendInlineBoldText(p, line);
                container.appendChild(p);
            }
        });

        return container;
    }

    async function copyCodeToClipboard(code, feedbackEl) {
        const text = String(code || '').trim();
        if (!text) {
            return;
        }

        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const temp = document.createElement('textarea');
                temp.value = text;
                temp.setAttribute('readonly', '');
                temp.style.position = 'absolute';
                temp.style.left = '-9999px';
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
            }

            if (feedbackEl) {
                const original = feedbackEl.textContent;
                feedbackEl.textContent = 'Tersalin';
                window.setTimeout(function () {
                    feedbackEl.textContent = original;
                }, 1400);
            }
        } catch (_err) {
            // Clipboard permission denied; ignore silently
        }
    }

    function createLoadingBubble() {
        const bubble = document.createElement('div');
        bubble.className =
            'bg-card border border-border-soft text-ink rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs shadow-sm max-w-[90%] self-start flex items-center gap-2.5';

        const spinner = document.createElement('span');
        spinner.className =
            'inline-block w-4 h-4 rounded-full border-2 border-blush border-t-accent animate-spin shrink-0';
        spinner.setAttribute('aria-hidden', 'true');

        const textWrap = document.createElement('div');
        textWrap.className = 'flex items-center gap-1.5 flex-wrap';

        const label = document.createElement('span');
        label.className = 'font-semibold text-ink';
        label.textContent = 'Soesie sedang menganalisis...';

        const timerSpan = document.createElement('span');
        timerSpan.className = 'font-mono text-[11px] text-on-blush bg-blush px-2 py-0.5 rounded-full tabular-nums';
        timerSpan.textContent = '0s';

        textWrap.appendChild(label);
        textWrap.appendChild(timerSpan);
        bubble.appendChild(spinner);
        bubble.appendChild(textWrap);

        messagesContainer.appendChild(bubble);
        scrollToBottom();

        let seconds = 0;
        activeTimerId = window.setInterval(function () {
            seconds += 1;
            timerSpan.textContent = `${seconds}s`;
        }, 1000);

        return bubble;
    }

    function clearLoadingBubble(bubble) {
        if (activeTimerId !== null) {
            window.clearInterval(activeTimerId);
            activeTimerId = null;
        }
        if (bubble && bubble.parentNode) {
            bubble.remove();
        }
    }

    function formatRupiahDot(amount) {
        const numeric = Number(amount);
        if (!Number.isFinite(numeric)) {
            return '-';
        }
        return `Rp. ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(numeric)}`;
    }

    function buildCopyableChipsSection(titleText, items, chipClass, emptyText) {
        const list = Array.isArray(items) ? items : [];
        if (list.length === 0 && !emptyText) {
            return null;
        }

        const wrap = document.createElement('div');
        wrap.className = 'flex flex-col gap-1.5';

        const titleEl = document.createElement('span');
        titleEl.className = 'text-[10px] font-bold uppercase tracking-wider text-muted';
        titleEl.textContent = titleText;
        wrap.appendChild(titleEl);

        if (list.length === 0) {
            const emptyBadge = document.createElement('span');
            emptyBadge.className =
                'inline-flex items-center self-start rounded-full bg-canvas border border-border-soft px-2.5 py-1 text-[11px] text-muted italic';
            emptyBadge.textContent = emptyText;
            wrap.appendChild(emptyBadge);
            return wrap;
        }

        const chipRow = document.createElement('div');
        chipRow.className = 'flex flex-wrap gap-1.5';

        list.forEach(function (kode) {
            const codeValue =
                typeof kode === 'object' && kode !== null
                    ? String(kode.kode ?? kode.code ?? JSON.stringify(kode))
                    : String(kode);
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = chipClass;

            const codeText = document.createElement('span');
            codeText.textContent = codeValue;

            const chipIcon = document.createElement('span');
            chipIcon.className = 'material-symbols-outlined text-[11px] text-muted';
            chipIcon.setAttribute('aria-hidden', 'true');
            chipIcon.textContent = 'content_copy';

            chip.appendChild(codeText);
            chip.appendChild(chipIcon);
            chip.addEventListener('click', function () {
                copyCodeToClipboard(codeValue, codeText);
            });
            chipRow.appendChild(chip);
        });

        wrap.appendChild(chipRow);
        return wrap;
    }

    function renderResultCard(data) {
        const card = document.createElement('div');
        card.className =
            'bg-card border border-border-soft rounded-2xl rounded-tl-sm p-3.5 shadow-sm max-w-[95%] self-start flex flex-col gap-3';

        // 1. Status & Source Header
        const topRow = document.createElement('div');
        topRow.className = 'flex flex-wrap items-center justify-between gap-2';

        const isWarning = data.is_uncertain === true || data.source !== 'ml';
        const statusBadge = document.createElement('span');
        statusBadge.className = isWarning
            ? 'inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 px-2.5 py-0.5 text-[11px] font-bold'
            : 'inline-flex items-center gap-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 px-2.5 py-0.5 text-[11px] font-bold';

        const statusIcon = document.createElement('span');
        statusIcon.className = 'material-symbols-outlined text-xs';
        statusIcon.setAttribute('aria-hidden', 'true');
        statusIcon.textContent = isWarning ? 'warning' : 'verified';

        const statusText = document.createElement('span');
        if (data.is_uncertain === true && data.source !== 'ml') {
            statusText.textContent = `Perlu Verifikasi (${String(data.source || 'fallback').toUpperCase()})`;
        } else if (data.is_uncertain === true) {
            statusText.textContent = 'Keyakinan Rendah · Perlu Verifikasi';
        } else if (data.source !== 'ml') {
            statusText.textContent = `Fallback: ${String(data.source || 'non-ml').toUpperCase()}`;
        } else {
            statusText.textContent = 'Prediksi ML Stabil';
        }

        statusBadge.appendChild(statusIcon);
        statusBadge.appendChild(statusText);
        topRow.appendChild(statusBadge);

        const sessionTag = document.createElement('span');
        sessionTag.className = 'font-mono text-[10px] text-muted';
        sessionTag.textContent = data.session_id || sessionId;
        topRow.appendChild(sessionTag);
        card.appendChild(topRow);

        // 2. Primer Badge + Copy Button
        const primerCode = data.diagnosa_primer?.kode || '-';
        const primerBox = document.createElement('div');
        primerBox.className =
            'rounded-xl bg-blush border border-accent-soft/40 px-3 py-2.5 flex items-center justify-between gap-2';

        const primerLeft = document.createElement('div');
        primerLeft.className = 'flex flex-col gap-0.5';

        const primerLabel = document.createElement('span');
        primerLabel.className = 'text-[10px] font-bold uppercase tracking-wider text-on-blush';
        primerLabel.textContent = 'Kandidat Primer';

        const primerCodeEl = document.createElement('span');
        primerCodeEl.className = 'font-mono text-sm font-extrabold text-ink';
        primerCodeEl.textContent = primerCode;

        primerLeft.appendChild(primerLabel);
        primerLeft.appendChild(primerCodeEl);

        const copyPrimerBtn = document.createElement('button');
        copyPrimerBtn.type = 'button';
        copyPrimerBtn.className =
            'inline-flex items-center gap-1 rounded-lg bg-card border border-border-soft px-2.5 py-1 text-[11px] font-semibold text-on-blush hover:border-accent-soft transition-colors shrink-0';

        const copyIcon = document.createElement('span');
        copyIcon.className = 'material-symbols-outlined text-xs';
        copyIcon.setAttribute('aria-hidden', 'true');
        copyIcon.textContent = 'content_copy';

        const copyLabel = document.createElement('span');
        copyLabel.textContent = 'Salin';

        copyPrimerBtn.appendChild(copyIcon);
        copyPrimerBtn.appendChild(copyLabel);
        copyPrimerBtn.addEventListener('click', function () {
            copyCodeToClipboard(primerCode, copyLabel);
        });

        primerBox.appendChild(primerLeft);
        primerBox.appendChild(copyPrimerBtn);
        card.appendChild(primerBox);

        // 3. Sekunder ICD-10 & Prosedur ICD-9 Chips (klik untuk copy)
        const sekunderSection = buildCopyableChipsSection(
            'Kandidat Sekunder ICD-10 (klik untuk salin)',
            data.kandidat_sekunder,
            'inline-flex items-center gap-1 rounded-full bg-canvas border border-border-soft px-2.5 py-1 font-mono text-[11px] font-semibold text-ink hover:bg-blush hover:text-on-blush hover:border-accent-soft transition-colors'
        );
        if (sekunderSection) {
            card.appendChild(sekunderSection);
        }

        const prosedurSection = buildCopyableChipsSection(
            'Kandidat Prosedur ICD-9-CM (klik untuk salin)',
            data.kandidat_prosedur,
            'inline-flex items-center gap-1 rounded-full bg-ice-mint border border-border-soft px-2.5 py-1 font-mono text-[11px] font-semibold text-on-ice-mint hover:bg-blush hover:text-on-blush hover:border-accent-soft transition-colors',
            Array.isArray(data.kandidat_prosedur) ? 'Belum ada rekomendasi prosedur dari server AI' : null
        );
        if (prosedurSection) {
            card.appendChild(prosedurSection);
        }

        // 4. Narasi (safe formatter)
        if (data.narasi) {
            const narasiBox = document.createElement('div');
            narasiBox.className = 'rounded-xl bg-canvas border border-border-soft p-3';
            narasiBox.appendChild(buildFormattedNarasi(data.narasi));
            card.appendChild(narasiBox);
        }

        // 5. Metadata ringkas
        const metaRow = document.createElement('div');
        metaRow.className =
            'grid grid-cols-2 gap-1.5 rounded-xl bg-ice-mint px-3 py-2 text-[11px] text-on-ice-mint tabular-nums';

        const metaItems = [
            ['Source', String(data.source ?? '-')],
            ['Confidence', typeof data.confidence === 'number' ? `${(data.confidence * 100).toFixed(1)}%` : '-'],
            ['Margin', typeof data.margin === 'number' ? data.margin.toFixed(4) : '-'],
            ['Latency', typeof data.latency_ms === 'number' ? `${data.latency_ms} ms` : '-'],
        ];

        metaItems.forEach(function (pair) {
            const item = document.createElement('div');
            item.className = 'flex items-center justify-between gap-1';
            const k = document.createElement('span');
            k.className = 'text-muted';
            k.textContent = pair[0];
            const v = document.createElement('span');
            v.className = 'font-bold font-mono';
            v.textContent = pair[1];
            item.appendChild(k);
            item.appendChild(v);
            metaRow.appendChild(item);
        });
        card.appendChild(metaRow);

        // 6. Collapsible Referensi Kasus
        const refs = Array.isArray(data.referensi_kasus) ? data.referensi_kasus : [];
        if (refs.length > 0) {
            const details = document.createElement('details');
            details.className = 'rounded-xl border border-border-soft bg-canvas px-3 py-2 text-xs';

            const summary = document.createElement('summary');
            summary.className = 'cursor-pointer font-bold text-on-blush select-none';
            summary.textContent = `Referensi Kasus Serupa (${refs.length})`;
            details.appendChild(summary);

            const refList = document.createElement('div');
            refList.className = 'mt-2 flex flex-col gap-1.5';

            refs.forEach(function (ref) {
                const refItem = document.createElement('div');
                refItem.className =
                    'rounded-lg bg-card border border-border-soft px-2.5 py-2 flex flex-col gap-1.5 text-[11px]';

                // Header row: Kunjungan #ID + jnsrawat badge on left, similarity on right
                const refTop = document.createElement('div');
                refTop.className = 'flex items-center justify-between gap-2';

                const topLeft = document.createElement('div');
                topLeft.className = 'flex items-center gap-1.5 flex-wrap min-w-0';

                const idEl = document.createElement('span');
                idEl.className = 'font-mono text-[10px] text-muted';
                idEl.textContent = `Kunjungan #${ref.kunjungan_id ?? '-'}`;
                topLeft.appendChild(idEl);

                if (ref.jnsrawat) {
                    const isRanap = String(ref.jnsrawat).toLowerCase().includes('inap');
                    const jenisBadge = document.createElement('span');
                    jenisBadge.className = isRanap
                        ? 'rounded-full bg-blush text-on-blush px-2 py-0.5 text-[10px] font-bold'
                        : 'rounded-full bg-ice-mint text-on-ice-mint px-2 py-0.5 text-[10px] font-bold';
                    jenisBadge.textContent = String(ref.jnsrawat);
                    topLeft.appendChild(jenisBadge);
                }

                const simEl = document.createElement('span');
                simEl.className =
                    'rounded-full bg-blush text-on-blush px-2 py-0.5 font-mono font-bold text-[10px] shrink-0 tabular-nums';
                simEl.textContent =
                    typeof ref.similarity === 'number' ? `${(ref.similarity * 100).toFixed(1)}%` : '-';

                refTop.appendChild(topLeft);
                refTop.appendChild(simEl);
                refItem.appendChild(refTop);

                // Codes info (ICD-10 & ICD-9)
                const codesWrap = document.createElement('div');
                codesWrap.className = 'min-w-0 flex flex-col gap-0.5';

                const rawEl = document.createElement('span');
                rawEl.className = 'font-mono font-semibold text-ink break-all';
                rawEl.textContent = `ICD-10: ${ref.diagnosa_raw ?? '-'}`;
                codesWrap.appendChild(rawEl);

                const procText = ref.procedure_raw
                    || (Array.isArray(ref.procedure_tindakan) && ref.procedure_tindakan.length > 0
                        ? ref.procedure_tindakan.join('#')
                        : '');
                if (procText) {
                    const procEl = document.createElement('span');
                    procEl.className = 'font-mono text-[10px] text-on-ice-mint break-all';
                    procEl.textContent = `ICD-9: ${procText}`;
                    codesWrap.appendChild(procEl);
                }
                refItem.appendChild(codesWrap);

                // Footer row: Total Klaim
                if (ref.total_klaim !== undefined && ref.total_klaim !== null) {
                    const klaimRow = document.createElement('div');
                    klaimRow.className =
                        'pt-1 border-t border-border-soft/70 flex items-center justify-between gap-2 text-[10px]';

                    const klaimLabel = document.createElement('span');
                    klaimLabel.className = 'text-muted font-medium';
                    klaimLabel.textContent = 'Total Klaim';

                    const klaimValue = document.createElement('span');
                    klaimValue.className = 'font-mono font-bold text-ink tabular-nums';
                    klaimValue.textContent = formatRupiahDot(ref.total_klaim);

                    klaimRow.appendChild(klaimLabel);
                    klaimRow.appendChild(klaimValue);
                    refItem.appendChild(klaimRow);
                }

                refList.appendChild(refItem);
            });

            details.appendChild(refList);
            card.appendChild(details);
        }

        // 7. Catatan Klinis & Disclaimer
        if (data.catatan_klinis) {
            const noteBox = document.createElement('div');
            noteBox.className = 'text-[11px] text-ink leading-relaxed border-t border-border-soft pt-2';

            const noteLabel = document.createElement('span');
            noteLabel.className = 'font-bold text-on-blush block mb-0.5';
            noteLabel.textContent = 'Catatan Klinis';

            const noteBody = document.createElement('p');
            noteBody.textContent = String(data.catatan_klinis);

            noteBox.appendChild(noteLabel);
            noteBox.appendChild(noteBody);
            card.appendChild(noteBox);
        }

        if (data.disclaimer) {
            const disc = document.createElement('p');
            disc.className = 'text-[10px] text-muted italic border-t border-border-soft pt-2 leading-relaxed';
            disc.textContent = String(data.disclaimer);
            card.appendChild(disc);
        }

        messagesContainer.appendChild(card);
        scrollToBottom();
    }

    function renderErrorBubble(errorMessage) {
        const bubble = document.createElement('div');
        bubble.className =
            'bg-blush border border-accent-soft/60 text-on-blush rounded-2xl rounded-tl-sm px-3.5 py-3 text-xs shadow-sm max-w-[90%] self-start flex flex-col gap-2.5';

        const header = document.createElement('div');
        header.className = 'flex items-start gap-2';

        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined text-base text-accent shrink-0';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = 'error';

        const msg = document.createElement('span');
        msg.className = 'leading-relaxed font-medium';
        msg.textContent = errorMessage;

        header.appendChild(icon);
        header.appendChild(msg);
        bubble.appendChild(header);

        const actionRow = document.createElement('div');
        actionRow.className = 'flex items-center gap-2';

        const retryBtn = document.createElement('button');
        retryBtn.type = 'button';
        retryBtn.className =
            'inline-flex items-center gap-1 rounded-xl bg-accent text-white px-3 py-1.5 text-[11px] font-bold hover:opacity-90 transition-opacity';

        const retryIcon = document.createElement('span');
        retryIcon.className = 'material-symbols-outlined text-sm';
        retryIcon.setAttribute('aria-hidden', 'true');
        retryIcon.textContent = 'replay';

        const retryLabel = document.createElement('span');
        retryLabel.textContent = 'Coba Lagi';

        retryBtn.appendChild(retryIcon);
        retryBtn.appendChild(retryLabel);
        retryBtn.addEventListener('click', function () {
            if (lastPayload && !isSubmitting) {
                bubble.remove();
                submitDiagnosis(lastPayload);
            }
        });

        actionRow.appendChild(retryBtn);
        bubble.appendChild(actionRow);

        messagesContainer.appendChild(bubble);
        scrollToBottom();
    }

    async function submitDiagnosis(payload) {
        if (isSubmitting) {
            return;
        }

        isSubmitting = true;
        lastPayload = payload;
        setInputState(true, 'Soesie sedang menganalisis...');
        const loadingBubble = createLoadingBubble();

        const controller = new AbortController();
        activeAbortController = controller;
        const timeoutId = window.setTimeout(function () {
            controller.abort();
        }, REQUEST_TIMEOUT_MS);

        try {
            const response = await fetch(diagnoseUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
                signal: controller.signal,
            });

            const data = await response.json().catch(function () {
                return null;
            });

            if (!response.ok || !data) {
                const errMsg =
                    (data && data.message) ||
                    `Gagal mendapatkan rekomendasi (HTTP ${response.status}).`;
                throw new Error(errMsg);
            }

            clearLoadingBubble(loadingBubble);
            renderResultCard(data);
            setInputState(true, 'Sesi selesai · Klik Reset untuk sesi baru');
        } catch (error) {
            clearLoadingBubble(loadingBubble);
            const message =
                error && error.name === 'AbortError'
                    ? 'Permintaan melebihi batas waktu 45 detik. Silakan coba lagi.'
                    : error?.message || 'Terjadi kesalahan saat menghubungi server diagnosa.';
            renderErrorBubble(message);
            setInputState(true, 'Klik Coba Lagi atau Reset untuk sesi baru');
        } finally {
            window.clearTimeout(timeoutId);
            activeAbortController = null;
            isSubmitting = false;
        }
    }

    function handleUserInput(rawText) {
        if (isSubmitting || step >= 3) {
            return;
        }

        const trimmed = String(rawText || '').trim();
        if (!trimmed) {
            return;
        }

        const currentStep = STEPS[step];
        if (!currentStep) {
            return;
        }

        removeQuickPrompts();
        appendUserBubble(trimmed);
        answers[currentStep.field] = trimmed;
        step += 1;

        if (step < STEPS.length) {
            const nextStep = STEPS[step];
            appendBotPromptBubble(nextStep.promptSegments);
            appendQuickPrompts(nextStep.quickPrompts);
            setInputState(false, nextStep.placeholder);
            if (input) {
                input.focus();
            }
            return;
        }

        // Step 3: kirim 1x POST
        const payload = {
            session_id: sessionId,
            keluhan_utama: answers.keluhan_utama,
            riwayat_penyakit_dahulu: answers.riwayat_penyakit_dahulu,
            riwayat_penyakit_sekarang: answers.riwayat_penyakit_sekarang,
        };
        submitDiagnosis(payload);
    }

    function resetSession() {
        if (activeAbortController) {
            activeAbortController.abort();
            activeAbortController = null;
        }
        if (activeTimerId !== null) {
            window.clearInterval(activeTimerId);
            activeTimerId = null;
        }

        isSubmitting = false;
        sessionId = generateSessionId();
        step = 0;
        answers = createEmptyAnswers();
        lastPayload = null;

        messagesContainer.replaceChildren();
        appendBotPromptBubble(STEPS[0].promptSegments);
        appendQuickPrompts(STEPS[0].quickPrompts);
        setInputState(false, STEPS[0].placeholder);

        if (input) {
            input.value = '';
            if (isPopupOpen()) {
                input.focus();
            }
        }
    }

    // Bind initial quick prompts rendered from Blade
    messagesContainer.querySelectorAll('.chatbot-quick-prompt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const promptText = btn.getAttribute('data-prompt') ?? '';
            handleUserInput(promptText);
        });
    });

    toggleBtn.addEventListener('click', function () {
        setOpen(!isPopupOpen());
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            resetSession();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setOpen(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isPopupOpen()) {
            setOpen(false);
            toggleBtn.focus();
        }
    });

    if (form && input) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const val = input.value;
            input.value = '';
            handleUserInput(val);
        });
    }
})();
