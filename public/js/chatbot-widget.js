(function () {
    'use strict';

    const toggleBtn = document.getElementById('btn-toggle-chatbot');
    const closeBtn = document.getElementById('btn-close-chatbot');
    const popup = document.getElementById('chatbot-popup');
    const fabIcon = document.getElementById('chatbot-fab-icon');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const messagesContainer = document.getElementById('chatbot-messages');

    if (!toggleBtn || !popup) {
        return;
    }

    function setOpen(isOpen) {
        if (isOpen) {
            popup.removeAttribute('hidden');
            toggleBtn.setAttribute('aria-expanded', 'true');
            toggleBtn.setAttribute('aria-label', 'Tutup Asisten Chatbot');
            if (fabIcon) {
                fabIcon.textContent = 'close';
            }
            if (input) {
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

    function appendMessage(text, sender) {
        if (!messagesContainer) {
            return;
        }

        const bubble = document.createElement('div');
        bubble.className =
            sender === 'user'
                ? 'bg-accent text-white rounded-2xl rounded-tr-sm px-3.5 py-2.5 text-xs leading-relaxed shadow-sm max-w-[85%] self-end'
                : 'bg-card border border-border-soft text-ink rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs leading-relaxed shadow-sm max-w-[85%] self-start';
        bubble.textContent = text;

        messagesContainer.appendChild(bubble);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function getReply(message) {
        const q = message.toLowerCase();

        if (q.includes('ringkasan') || q.includes('bulan ini') || q.includes('nominal')) {
            return 'Pada Desember 2026 tercatat 7.336 SEP terbit, 6.108 SEP KRS (83,3%), dan 5.168 berkas final dengan total tarif Rp 5.560.284.380.';
        }

        if (q.includes('ipkbpk') || q.includes('belum diterima')) {
            return 'Saat ini ada 432 berkas yang belum diterima IPKBPK (27 RANAP dan 405 RAJAL), dengan tingkat kelengkapan 92,9% dari total SEP KRS.';
        }

        if (q.includes('excel') || q.includes('unggah') || q.includes('upload')) {
            return 'Klik "Pilih File (.xlsx)" di panel kontrol atas, pilih berkas Excel Anda, lalu tekan tombol "Kirim Data".';
        }

        if (q.includes('sinkron') || q.includes('sync')) {
            return 'Gunakan tombol "Sinkron Data Klaim" di kanan atas panel kontrol untuk memperbarui data klaim INACBG terbaru.';
        }

        return 'Terima kasih atas pertanyaannya. Anda dapat memantau detail harian SEP, status IPKBPK, atau mengunduh Excel per unit melalui dashboard ini.';
    }

    function sendUserMessage(text) {
        const trimmed = text.trim();
        if (!trimmed) {
            return;
        }

        appendMessage(trimmed, 'user');

        window.setTimeout(function () {
            appendMessage(getReply(trimmed), 'bot');
        }, 250);
    }

    toggleBtn.addEventListener('click', function () {
        setOpen(!isPopupOpen());
    });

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
            sendUserMessage(input.value);
            input.value = '';
        });
    }

    document.querySelectorAll('.chatbot-quick-prompt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const promptText = btn.getAttribute('data-prompt') ?? '';
            sendUserMessage(promptText);
        });
    });
})();
