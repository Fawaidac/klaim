@props([
    'title' => 'Asisten ICD-10 (Soesie)',
    'subtitle' => 'Online · 3 langkah anamnesis',
])

<div id="chatbot-widget"
    data-diagnose-url="{{ route('klaim.diagnosa-ai') }}"
    data-csrf="{{ csrf_token() }}"
    class="fixed bottom-6 right-6 z-50 flex flex-col items-end gap-3">
    {{-- Chatbot Popup --}}
    <section id="chatbot-popup" role="dialog" aria-modal="false" aria-labelledby="chatbot-title" hidden
        class="w-[calc(100vw-3rem)] sm:w-[400px] h-[min(540px,calc(100vh-7.5rem))] bg-card border border-border-soft rounded-2xl shadow-xl flex flex-col overflow-hidden">
        {{-- Header --}}
        <header class="bg-accent text-white px-4 py-3.5 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl" aria-hidden="true">smart_toy</span>
                </div>
                <div class="min-w-0">
                    <h2 id="chatbot-title" class="text-sm font-bold leading-tight truncate">{{ $title }}</h2>
                    <p class="text-[11px] text-white/85 flex items-center gap-1.5 leading-tight mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 inline-block" aria-hidden="true"></span>
                        <span class="truncate">{{ $subtitle }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button id="btn-reset-chatbot" type="button" aria-label="Reset atau mulai sesi baru" title="Sesi Baru"
                    class="w-8 h-8 rounded-lg hover:bg-white/15 flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">refresh</span>
                </button>
                <button id="btn-close-chatbot" type="button" aria-label="Tutup chatbot" title="Tutup"
                    class="w-8 h-8 rounded-lg hover:bg-white/15 flex items-center justify-center transition-colors">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">close</span>
                </button>
            </div>
        </header>

        {{-- Messages Area --}}
        <div id="chatbot-messages" class="flex-1 overflow-y-auto p-4 bg-canvas flex flex-col gap-3">
            <div
                class="bg-card border border-border-soft text-ink rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs leading-relaxed shadow-sm max-w-[85%] self-start">
                Halo! Saya <strong class="font-bold">Soesie</strong>, asisten rekomendasi kode ICD-10 &amp; ICD-9. Kita mulai dengan <strong class="font-bold text-on-blush">Langkah 1/3</strong>: apa <strong class="font-bold">keluhan utama</strong> pasien saat ini?
            </div>

            {{-- Quick Prompts (Step 1) --}}
            <div id="chatbot-quick-prompts" class="flex flex-wrap gap-1.5 mt-1">
                <button type="button" data-prompt="Penurunan kesadaran"
                    class="chatbot-quick-prompt rounded-full border border-border-soft bg-card px-3 py-1 text-[11px] font-semibold text-on-blush hover:bg-blush hover:border-accent-soft transition-colors">
                    Penurunan kesadaran
                </button>
                <button type="button" data-prompt="Demam tinggi &amp; batuk"
                    class="chatbot-quick-prompt rounded-full border border-border-soft bg-card px-3 py-1 text-[11px] font-semibold text-on-blush hover:bg-blush hover:border-accent-soft transition-colors">
                    Demam tinggi &amp; batuk
                </button>
                <button type="button" data-prompt="Nyeri dada menjalar"
                    class="chatbot-quick-prompt rounded-full border border-border-soft bg-card px-3 py-1 text-[11px] font-semibold text-on-blush hover:bg-blush hover:border-accent-soft transition-colors">
                    Nyeri dada menjalar
                </button>
            </div>
        </div>

        {{-- Input Form --}}
        <form id="chatbot-form" class="p-3 bg-card border-t border-border-soft flex items-center gap-2 shrink-0">
            <label for="chatbot-input" class="sr-only">Tulis jawaban anamnesis</label>
            <input id="chatbot-input" type="text" autocomplete="off" placeholder="Langkah 1/3: Tulis keluhan utama..."
                class="flex-1 min-w-0 rounded-xl border border-border-soft bg-canvas text-ink text-xs px-3.5 py-2.5 focus:border-accent focus:ring-1 focus:ring-accent disabled:opacity-60 disabled:cursor-not-allowed">
            <button id="btn-send-chatbot" type="submit" aria-label="Kirim pesan"
                class="w-9 h-9 rounded-xl bg-accent text-white flex items-center justify-center hover:opacity-90 transition-opacity shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">send</span>
            </button>
        </form>
    </section>

    {{-- Floating Action Button --}}
    <button id="btn-toggle-chatbot" type="button" aria-expanded="false" aria-controls="chatbot-popup"
        aria-label="Buka Asisten Chatbot"
        class="w-14 h-14 rounded-full bg-accent text-white shadow-lg ring-4 ring-blush hover:opacity-95 active:scale-95 transition-all flex items-center justify-center">
        <span id="chatbot-fab-icon" class="material-symbols-outlined text-2xl" aria-hidden="true">chat</span>
    </button>
</div>

@pushOnce('scripts')
    <script src="{{ asset('js/chatbot-widget.js') }}?v={{ filemtime(public_path('js/chatbot-widget.js')) }}" defer></script>
@endPushOnce
