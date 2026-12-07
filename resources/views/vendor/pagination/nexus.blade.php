@if ($paginator->hasPages())
    <style>
        .nx-pag{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:12px;font-size:13px}
        .nx-pag-info{color:#64748b;font-size:12.5px}
        .nx-pag-list{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
        .nx-pg{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 11px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;font-size:13px;font-weight:600;text-decoration:none;transition:.15s}
        a.nx-pg:hover{background:#eff6ff;border-color:#2563eb;color:#1d4ed8}
        .nx-pg.active{background:#2563eb;border-color:#2563eb;color:#fff}
        .nx-pg.disabled{background:#f8fafc;color:#94a3b8;border-color:#e2e8f0;cursor:not-allowed}
    </style>
    <nav class="nx-pag" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <div class="nx-pag-info">
            @if ($paginator->firstItem())
                Showing <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong>
            @else
                Page {{ $paginator->currentPage() }}
            @endif
        </div>

        <div class="nx-pag-list">
            @if ($paginator->onFirstPage())
                <span class="nx-pg disabled" aria-disabled="true">← Prev</span>
            @else
                <a class="nx-pg" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Prev</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="nx-pg disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="nx-pg active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="nx-pg" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="nx-pg" href="{{ $paginator->nextPageUrl() }}" rel="next">Next →</a>
            @else
                <span class="nx-pg disabled" aria-disabled="true">Next →</span>
            @endif
        </div>
    </nav>
@endif
