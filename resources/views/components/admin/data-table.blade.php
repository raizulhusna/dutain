@props([
    'title'             => 'Data',
    'paginator'         => null,
    'colCount'          => 5,
    'noResultsText'     => 'Tidak ada data ditemukan.',
    'searchPlaceholder' => 'Cari…',
])

@once
<style>
    /* ── Shared DataTable styles (black & white) ── */
    .dt-wrap { font-size: 11.5px; }
    .dt-wrap table { border: 1px solid #d1d5db; }
    .dt-wrap table thead th {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        background: #111827 !important;
        color: #ffffff !important;
        white-space: nowrap;
        padding: 7px 10px;
        border-bottom: none;
        border-right: 1px solid #374151;
    }
    .dt-wrap table tbody td {
        padding: 5px 10px;
        vertical-align: middle;
        border-color: #e5e7eb;
        font-size: 11.5px;
    }
    .dt-wrap table tbody tr:hover { background: #f9fafb; }
    .dt-wrap table tbody tr:nth-child(even) { background: #f9fafb; }
    .dt-wrap table tbody tr:nth-child(even):hover { background: #f3f4f6; }

    /* Badges — semua hitam putih, override inline style */
    .dt-badge {
        display: inline-block !important;
        padding: 2px 7px !important;
        border-radius: 3px !important;
        font-size: 10.5px !important;
        font-weight: 600 !important;
        letter-spacing: .02em !important;
        background: #f3f4f6 !important;
        color: #111827 !important;
        border: 1px solid #d1d5db !important;
    }

    /* Code chip */
    .dt-code {
        font-family: 'SFMono-Regular', Consolas, monospace;
        font-size: 10.5px;
        color: #111827;
        background: #f3f4f6;
        border: 1px solid #d1d5db;
        padding: 1px 5px;
        border-radius: 3px;
    }

    /* Action button */
    .dt-btn {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 8px !important;
        font-size: 11px !important;
        background: #ffffff !important;
        color: #111827 !important;
        border: 1px solid #d1d5db !important;
        border-radius: 4px !important;
        text-decoration: none !important;
        cursor: pointer;
        transition: background .15s;
    }
    .dt-btn:hover { background: #f3f4f6 !important; color: #111827 !important; }

    /* Toggle switch */
    .dt-switch { position: relative; display: inline-block; width: 36px; height: 20px; }
    .dt-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
    .dt-slider {
        position: absolute; inset: 0;
        background: #d1d5db; border-radius: 20px;
        transition: background .2s; cursor: pointer;
    }
    .dt-slider::before {
        content: '';
        position: absolute;
        width: 14px; height: 14px;
        left: 3px; top: 3px;
        background: #fff; border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0,0,0,.25);
        transition: transform .2s;
    }
    .dt-switch input:checked + .dt-slider { background: #111827; }
    .dt-switch input:checked + .dt-slider::before { transform: translateX(16px); }
    .dt-switch input:disabled + .dt-slider { opacity: .5; cursor: wait; }

    /* Pagination */
    .dt-pager .pagination { margin: 0; }
    .dt-pager .page-link { font-size: 11.5px; padding: 3px 8px; line-height: 1.4; color: #111827; }
    .dt-pager .page-item.active .page-link { background: #111827; border-color: #111827; color: #fff; }
    .dt-pager .page-link:hover { background: #f3f4f6; color: #111827; }
    .dt-pager .page-link:focus { box-shadow: 0 0 0 2px rgba(0,0,0,.15); }
    .dt-pager p.small { font-size: 11px; margin: 0; }
</style>
@endonce

<div>

    {{-- ── Stats bar (optional) ── --}}
    @isset($stats)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 px-3">
            {{ $stats }}
        </div>
    </div>
    @endisset

    {{-- ── Main card ── --}}
    <div class="card border-0 shadow-sm">

        {{-- Toolbar --}}
        <div class="card-header bg-white border-bottom py-2 px-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-semibold" style="font-size:12.5px;">{{ $title }}</span>
            </div>
            <div class="row g-2 align-items-center">
                {{-- Search (always present) --}}
                <div class="col-12 col-sm-5 col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="fas fa-search text-muted" style="font-size:11px;"></i>
                        </span>
                        <input type="text"
                               wire:model.live.debounce.400ms="search"
                               class="form-control border-start-0 bg-light"
                               placeholder="{{ $searchPlaceholder }}"
                               style="font-size:11.5px;">
                    </div>
                </div>

                {{-- Extra filters (slot — caller wraps each in col-*) --}}
                @isset($filters)
                    {{ $filters }}
                @endisset

                {{-- Per page --}}
                <div class="col-auto ms-auto">
                    <select wire:model.live="perPage"
                            class="form-select form-select-sm"
                            style="font-size:11.5px; min-width:90px;">
                        <option value="25">25 / hal</option>
                        <option value="50">50 / hal</option>
                        <option value="100">100 / hal</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="card-body p-0 dt-wrap">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        {{ $thead }}
                    </thead>
                    <tbody>
                        {{ $tbody }}
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer: info + pagination --}}
        @if($paginator && $paginator->total() > 0)
        <div class="card-footer bg-white border-top py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
                <div class="text-muted" style="font-size:11px;">
                    Menampilkan
                    <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
                    dari <strong>{{ number_format($paginator->total()) }}</strong> data
                    @isset($resetLink)
                        &nbsp;•&nbsp;{{ $resetLink }}
                    @endisset
                </div>
                <div class="dt-pager">
                    {{ $paginator->links('livewire::bootstrap') }}
                </div>
            </div>
        </div>
        @endif

    </div>
</div>
