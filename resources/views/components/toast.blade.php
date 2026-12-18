@props([
    'id' => 'action-toast',
    'textId' => 'action-toast-text',
    'closeId' => 'btn-close-toast',
    'defaultMessage' => 'Data berhasil diperbarui.',
])

<div id="{{ $id }}" role="status" aria-live="polite" hidden
    class="rounded-xl border border-border-soft bg-ice-mint text-on-ice-mint px-4 py-2.5 flex items-center justify-between gap-4">
    <div class="flex items-center gap-2 text-xs font-semibold">
        <span class="material-symbols-outlined text-base text-accent" aria-hidden="true">check_circle</span>
        <span id="{{ $textId }}">{{ $defaultMessage }}</span>
    </div>
    <button id="{{ $closeId }}" type="button" aria-label="Tutup notifikasi" class="text-muted hover:text-ink">
        <span class="material-symbols-outlined text-base" aria-hidden="true">close</span>
    </button>
</div>
