@php
    $base   = 'display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 12px;font-size:13px;font-weight:600;border:1px solid #E4E2DB;background:#fff;color:#5B6B7E;transition:all .15s;cursor:pointer;';
    $active = 'display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 12px;font-size:13px;font-weight:700;border:1px solid #2451a8;background:#2451a8;color:#fff;';
    $muted  = 'display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 12px;font-size:13px;font-weight:600;border:1px solid #EEECE4;background:#FBFAF7;color:#cbd5e1;cursor:not-allowed;';
    $solo   = 'display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;font-size:13px;font-weight:600;border:1px solid #E4E2DB;border-radius:9px;background:#fff;color:#5B6B7E;cursor:pointer;';
    $soloMuted = 'display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;font-size:13px;font-weight:600;border:1px solid #EEECE4;border-radius:9px;background:#FBFAF7;color:#cbd5e1;cursor:not-allowed;';
    $hoverIn  = "this.style.background='#f4f8ff';this.style.color='#2451a8'";
    $hoverOut = "this.style.background='#fff';this.style.color='#5B6B7E'";
@endphp
@if ($paginator->hasPages())
<nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between gap-3 flex-wrap">
    <p class="text-xs" style="color:#8594A6;">
        Menampilkan
        @if ($paginator->firstItem())
            <span class="font-semibold" style="color:#5B6B7E;">{{ $paginator->firstItem() }}</span>–<span class="font-semibold" style="color:#5B6B7E;">{{ $paginator->lastItem() }}</span>
        @else
            {{ $paginator->count() }}
        @endif
        dari <span class="font-semibold" style="color:#5B6B7E;">{{ $paginator->total() }}</span> data
    </p>

    {{-- ── Mobile: Sebelumnya / Hal X / Y / Berikutnya (ringkas) ── --}}
    <div class="flex sm:hidden items-center gap-2">
        @if ($paginator->onFirstPage())
            <span style="{{ $soloMuted }}" aria-disabled="true">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
        @else
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet ?? '' }}" wire:loading.attr="disabled" style="{{ $solo }}" aria-label="Sebelumnya">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </button>
        @endif

        <span class="text-xs font-semibold whitespace-nowrap" style="color:#5B6B7E;">Hal {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet ?? '' }}" wire:loading.attr="disabled" style="{{ $solo }}" aria-label="Berikutnya">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
            </button>
        @else
            <span style="{{ $soloMuted }}" aria-disabled="true">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
            </span>
        @endif
    </div>

    {{-- ── Desktop: strip nomor lengkap ── --}}
    <div class="hidden sm:inline-flex items-center" style="border-radius:9px;overflow:hidden;box-shadow:0 1px 2px rgba(14,31,51,.04);">
        {{-- Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <span style="{{ $muted }}border-top-left-radius:9px;border-bottom-left-radius:9px;" aria-disabled="true">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
        @else
            <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet ?? '' }}" wire:loading.attr="disabled"
                style="{{ $base }}border-top-left-radius:9px;border-bottom-left-radius:9px;" onmouseover="{{ $hoverIn }}" onmouseout="{{ $hoverOut }}" aria-label="Sebelumnya">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </button>
        @endif

        {{-- Nomor halaman --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span style="{{ $base }}border-left:0;color:#94a3b8;" aria-disabled="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span style="{{ $active }}border-left:0;" aria-current="page">{{ $page }}</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet ?? '' }}"
                            style="{{ $base }}border-left:0;" onmouseover="{{ $hoverIn }}" onmouseout="{{ $hoverOut }}" aria-label="Halaman {{ $page }}">{{ $page }}</button>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Berikutnya --}}
        @if ($paginator->hasMorePages())
            <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet ?? '' }}" wire:loading.attr="disabled"
                style="{{ $base }}border-left:0;border-top-right-radius:9px;border-bottom-right-radius:9px;" onmouseover="{{ $hoverIn }}" onmouseout="{{ $hoverOut }}" aria-label="Berikutnya">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
            </button>
        @else
            <span style="{{ $muted }}border-left:0;border-top-right-radius:9px;border-bottom-right-radius:9px;" aria-disabled="true">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
            </span>
        @endif
    </div>
</nav>
@endif
