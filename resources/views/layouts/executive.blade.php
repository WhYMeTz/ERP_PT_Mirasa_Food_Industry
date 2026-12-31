<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#dc2626">
    <title>@yield('title', 'Executive Portal - PT Mirasa Food Industry')</title>

    <!-- Preconnect for Performance -->
    <link rel="preconnect" href="https://googleapis.com">
    <link rel="preconnect" href="https://gstatic.com" crossorigin>
    
    <!-- Google Font: Plus Jakarta Sans -->
    <link href="https://googleapis.com" rel="stylesheet">

    <!-- Zero-Flicker Early Script -->
    <script>
        (function() {
            try {
                if (localStorage.getItem('mirasa_exec_sidebar_collapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch(e) {}
        })();
    </script>

    <!-- Executive Portal CSS -->
    <link rel="stylesheet" href="{{ asset('css/approval/executive-dashboard.css') }}?v={{ filemtime(public_path('css/approval/executive-dashboard.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-review.css') }}?v={{ filemtime(public_path('css/gudang/po/po-review.css')) }}">

    <!-- Tambahan CSS Perapian Brand & Header -->
    <style>
        /* Brand Identity Header di Sidebar */
        .macos-brand-header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px 12px 14px;
            margin-bottom: 4px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        }
        .macos-brand-logo {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 8px;
            background: #ffffff;
            padding: 3px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            flex-shrink: 0;
        }
        .macos-brand-text {
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .macos-brand-title {
            font-size: 13px;
            font-weight: 800;
            color: #18181b;
            line-height: 1.2;
            letter-spacing: -0.01em;
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
        }
        .macos-brand-sub {
            font-size: 10.5px;
            font-weight: 600;
            color: #71717a;
            letter-spacing: 0.02em;
        }

        /* Perapian Weather Card agar tidak bertumpuk */
        .macos-header-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px !important;
        }
        .macos-weather-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 6px;
            padding: 2px 7px;
            background: rgba(0, 0, 0, 0.04);
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #52525b;
        }

        /* Merapikan Top Bar Kanan (Search + Notif sejajar rapi) */
        .exec-top-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 24px 0 24px;
            margin-bottom: 8px;
        }
        .exec-top-header-bar .top-nav-search-bar {
            flex: 1;
            padding: 0 !important;
            margin: 0 !important;
        }
        .exec-top-header-bar .search-box-wrap {
            max-width: 480px;
        }

        /* Penyesuaian saat sidebar di-collapse */
        html.sidebar-collapsed .macos-brand-header {
            justify-content: center;
            padding: 8px 0 12px 0;
        }
        html.sidebar-collapsed .macos-brand-text {
            display: none;
        }
    </style>
    @stack('styles')
</head>
<body class="executive-body">

    @php
        $user = Auth::user();
        $pendingCount = \App\Models\Gudang\DatPoHdr::where('deleted_st', false)
            ->where('status_cd', 'PENDING_APPROVAL')
            ->count();
        $revisionCount = \App\Models\Gudang\DatPoHdr::where('deleted_st', false)
            ->where('status_cd', 'REVISION')
            ->count();
        $activeView = request('view', 'dashboard');
        $activeStatus = request('status');

        $subBatch = \App\Models\Gudang\DatStokBatch::where('deleted_st', false)
            ->where('sisa_qty', '>', 0)
            ->selectRaw('barang_id, SUM(sisa_qty) as total_sisa')
            ->groupBy('barang_id');
        $lowStockCount = \App\Models\MasterData\MstBarang::active()
            ->whereHas('jenisBarang', fn ($q) => $q->whereNotIn('jenis_barang_cd', ['WIP', 'FG']))
            ->leftJoinSub($subBatch, 's', 'mst_barang.barang_id', '=', 's.barang_id')
            ->whereRaw('COALESCE(s.total_sisa, 0) > 0 AND COALESCE(s.total_sisa, 0) <= mst_barang.batas_minimum_qty')
            ->count();

        $jatuhTempoCount = \App\Models\Keuangan\DatHutangHdr::where('deleted_st', false)
            ->whereIn('status_pembayaran', ['BELUM_LUNAS', 'SEBAGIAN'])
            ->where('tgl_jatuh_tempo', '<', now()->startOfDay())
            ->count();

        $selisihProduksiCount = \Illuminate\Support\Facades\DB::table('dat_produksi_dtl as d')
            ->join('dat_produksi_hdr as h', 'h.produksi_id', '=', 'd.produksi_id')
            ->where('h.deleted_st', false)
            ->where('d.deleted_st', false)
            ->whereRaw('COALESCE(d.atasan_reviewed_st, false) = false')
            ->where(function ($q) {
                $q->whereRaw('ABS(COALESCE(d.selisih_qty, 0)) > 0.0001')
                  ->orWhere('d.verif_status', 'REVISI');
            })
            ->count();

        if (\Illuminate\Support\Facades\Schema::hasColumn('dat_packaging_hdr', 'selisih_karton')) {
            $selisihProduksiCount += \Illuminate\Support\Facades\DB::table('dat_packaging_hdr as p')
                ->where('p.deleted_st', false)
                ->where('p.status_cd', '!=', 'VOID')
                ->whereRaw('COALESCE(p.atasan_reviewed_st, false) = false')
                ->where(function ($q) {
                    $q->whereRaw('ABS(COALESCE(p.selisih_karton, 0)) > 0.0001')
                      ->orWhere('p.verif_status', 'REVISI');
                })
                ->count();
        }
        
        $pendingSoCount = \App\Models\Penjualan\DatSoHdr::where('deleted_st', false)
            ->where('status_cd', 'PENDING_APPROVAL')
            ->count();

        $unreviewedReturCount = \App\Models\Penjualan\DatSoReturHdr::where('deleted_st', false)
            ->where('status_cd', 'CONFIRMED')
            ->whereRaw('COALESCE(atasan_reviewed_st, false) = false')
            ->count();

    @endphp

    <div class="exec-layout-shell">

        {{-- MACOS SIDEBAR --}}
        <aside class="exec-sidebar" id="execSidebar">
            
            {{-- 1. Window Controls Header --}}
            <div class="macos-window-header">
                <div class="macos-traffic-lights" title="macOS Controls">
                    <span class="traffic-dot dot-close" title="Close"></span>
                    <span class="traffic-dot dot-minimize" id="macMinimizeBtn" title="Minimize / Expand Sidebar"></span>
                    <span class="traffic-dot dot-expand" title="Expand"></span>
                </div>
                <button type="button" class="btn-macos-toggle" id="execSidebarToggle" title="Toggle Sidebar (Ctrl/Cmd + B)">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="18" height="18" rx="3" ry="3"></rect>
                        <line x1="9" y1="3" x2="9" y2="21"></line>
                    </svg>
                </button>
            </div>

            {{-- 2. BRAND LOGO PT. MIRASA FOOD INDUSTRY --}}
            <div class="macos-brand-header">
                <img src="{{ asset('images/logo.png') }}" alt="Logo PT. Mirasa Food Industry" class="macos-brand-logo" onerror="this.style.display='none'">
                <div class="macos-brand-text">
                    <span class="macos-brand-title">PT. Mirasa Food Industry</span>
                    <span class="macos-brand-sub">Executive Approval Portal</span>
                </div>
            </div>

            {{-- 3. Date Meta & Weather Sketch --}}
            @php
                $weather = app(\App\Services\Common\WeatherService::class)->getCurrentWeather();
            @endphp
            <div class="macos-header-card sidebar-hide-on-collapse">
                <div class="macos-date-col">
                    <div class="macos-day-title">{{ now()->translatedFormat('l') }}</div>
                    <div class="macos-full-date">{{ now()->translatedFormat('d M Y') }}</div>
                    <div class="macos-weather-tag" title="{{ $weather['label'] }}{{ $weather['is_live'] ? ' • Live' : '' }}">
                        <span>{{ $weather['location'] }}</span>
                        <span>•</span>
                        @if($weather['condition'] === 'clear')
                            <svg width="11" height="11" fill="none" stroke="#f59e0b" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
                        @elseif($weather['condition'] === 'rain' || $weather['condition'] === 'storm')
                            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 13v8M8 13v8M12 15v8M20 16.58A5 5 0 0018 7h-1.26A8 8 0 104 15.25"/></svg>
                        @else
                            <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/></svg>
                        @endif
                        <span>{{ $weather['temp'] }}°C</span>
                    </div>
                </div>

                {{-- 4. Dynamic Hand-Drawn Weather Sketch matching live WeatherService condition --}}
                <div class="macos-sketch-col" title="{{ $weather['label'] }} • {{ $weather['location'] }}">
                    @if($weather['condition'] === 'storm')
                        <svg width="68" height="44" viewBox="0 -6 100 66" fill="none" stroke="#27272a" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Storm Cloud -->
                            <path d="M26 32 H74 A11 11 0 0 0 72 11 A16 16 0 0 0 41 9 A12 12 0 0 0 26 32 Z" fill="#27272a" fill-opacity="0.1" />
                            <!-- Lightning Bolt -->
                            <path d="M52 28 L46 40 H53 L48 52" stroke-width="1.5" />
                            <!-- Slanted Rain Streaks -->
                            <line x1="34" y1="37" x2="30" y2="46" stroke-dasharray="2 2.5" />
                            <line x1="63" y1="37" x2="59" y2="46" stroke-dasharray="2 2.5" />
                            <line x1="72" y1="37" x2="68" y2="45" stroke-dasharray="2 2.5" />
                        </svg>
                    @elseif($weather['condition'] === 'rain')
                        <svg width="68" height="44" viewBox="0 -6 100 66" fill="none" stroke="#27272a" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Rain Cloud -->
                            <path d="M26 31 H74 A11 11 0 0 0 72 10 A16 16 0 0 0 41 8 A12 12 0 0 0 26 31 Z" fill="#27272a" fill-opacity="0.09" />
                            <!-- Falling Raindrops -->
                            <line x1="34" y1="36" x2="30" y2="46" stroke-dasharray="3 2.5" />
                            <line x1="44" y1="37" x2="40" y2="49" stroke-dasharray="3 2.5" />
                            <line x1="54" y1="36" x2="50" y2="47" stroke-dasharray="3 2.5" />
                            <line x1="64" y1="37" x2="60" y2="49" stroke-dasharray="3 2.5" />
                            <line x1="73" y1="36" x2="69" y2="45" stroke-dasharray="3 2.5" />
                            <!-- Ground Ripples -->
                            <line x1="22" y1="53" x2="78" y2="53" stroke-dasharray="4 4" stroke-opacity="0.55" />
                        </svg>
                    @elseif($weather['condition'] === 'cloudy')
                        <svg width="68" height="44" viewBox="0 -6 100 66" fill="none" stroke="#27272a" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Peeking Sun -->
                            <path d="M64 22 A11 11 0 1 1 78 30" fill="#27272a" fill-opacity="0.08" />
                            <line x1="72" y1="7" x2="72" y2="3" stroke-dasharray="1.5 2" />
                            <line x1="84" y1="12" x2="88" y2="9" stroke-dasharray="1.5 2" />
                            <line x1="89" y1="23" x2="94" y2="23" stroke-dasharray="1.5 2" />
                            <!-- Layered Cloud -->
                            <path d="M22 42 H70 A10 10 0 0 0 68 23 A15 15 0 0 0 39 20 A11 11 0 0 0 22 42 Z" fill="#ffffff" />
                            <path d="M22 42 H70 A10 10 0 0 0 68 23 A15 15 0 0 0 39 20 A11 11 0 0 0 22 42 Z" fill="#27272a" fill-opacity="0.08" />
                            <line x1="16" y1="49" x2="82" y2="49" stroke-dasharray="4 4" stroke-opacity="0.45" />
                        </svg>
                    @else
                        <svg width="68" height="42" viewBox="0 0 100 60" fill="none" stroke="#27272a" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round">
                            <!-- Birds in sky -->
                            <path d="M12 12 Q16 9 20 12 Q24 9 28 12" />
                            <path d="M74 8 Q78 5 82 8 Q86 5 90 8" />
                            <path d="M82 14 Q85 12 88 14 Q91 12 94 14" />
                            <!-- Sun Rays -->
                            <line x1="28" y1="28" x2="18" y2="24" stroke-dasharray="1 2.5" />
                            <line x1="34" y1="20" x2="26" y2="12" stroke-dasharray="1 2.5" />
                            <line x1="43" y1="15" x2="39" y2="6" stroke-dasharray="1 2.5" />
                            <line x1="53" y1="13" x2="53" y2="4" stroke-dasharray="1 2.5" />
                            <line x1="63" y1="15" x2="67" y2="6" stroke-dasharray="1 2.5" />
                            <line x1="72" y1="20" x2="80" y2="12" stroke-dasharray="1 2.5" />
                            <line x1="78" y1="28" x2="88" y2="24" stroke-dasharray="1 2.5" />
                            <!-- Sun Half Circle with fine hatch -->
                            <path d="M35 34 A 18 18 0 0 1 71 34" fill="#27272a" fill-opacity="0.12" />
                            <path d="M33 34 A 20 20 0 0 1 73 34" stroke-width="1.3" />
                            <!-- Ocean Horizon & Ripples -->
                            <line x1="8" y1="34" x2="96" y2="34" stroke-width="1.5" />
                            <line x1="16" y1="38" x2="90" y2="38" stroke-dasharray="4 3" />
                            <line x1="24" y1="42" x2="82" y2="42" stroke-dasharray="5 4" />
                            <line x1="32" y1="46" x2="74" y2="46" stroke-dasharray="3 3" />
                            <line x1="42" y1="50" x2="64" y2="50" stroke-dasharray="2 3" />
                        </svg>
                    @endif
                </div>
            </div>

            {{-- 5. Primary Action Button (Black Pill with subtle shadow) --}}
            @if ($user && $user->canPortalPo())
            <div class="macos-action-btn-wrap">
                <a href="{{ route('gudang.po.approval_center', ['status' => 'PENDING_APPROVAL']) }}" 
                   class="macos-primary-btn" 
                   data-tooltip="Tinjau Dokumen Urgent">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span class="sidebar-hide-on-collapse">Tinjau PO Urgent</span>
                    @if($pendingCount > 0)
                        <span class="macos-circle-badge red sidebar-hide-on-collapse" style="margin-left: 6px;">{{ $pendingCount }}</span>
                    @endif
                </a>
            </div>
            @endif

            {{-- 6. Scrollable Nav Container --}}
            <div class="macos-nav-scroll-area">
                @php
                    $canSectionApproval = $user && (
                        $user->canPortalPo() || $user->canPortalSo() || $user->canPortalHutang() || $user->canPortalBayar() || $user->canPortalPiutang()
                    );
                    $canSectionMonitoring = $user && (
                        $user->canPortalStok() || $user->canPortalProduksi() || $user->canPortalHpp() || $user->canPortalPenjualan()
                        || $user->canPortalRetur() || $user->canPortalSelisih() || $user->canPortalHutang() || $user->canPortalRingkasan()
                    );
                @endphp

                {{-- SECTION 1: PUSAT PERSETUJUAN (APPROVAL HUB) --}}
                @if ($canSectionApproval)
                <div class="macos-section-header sidebar-hide-on-collapse">
                    <span>Pusat Persetujuan</span>
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <ul class="macos-nav-group">
                    {{-- 1. PO Pembelian --}}
                    @if ($user->canPortalPo())
                    <li>
                        <a href="{{ route('gudang.po.approval_center') }}" 
                           data-nav="po"
                           class="macos-nav-item {{ (request()->routeIs('gudang.po.approval_center') || request()->routeIs('gudang.po.review')) ? 'active' : '' }}"
                           data-tooltip="PO Pembelian">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="sidebar-hide-on-collapse">PO Pembelian</span>
                            @if($pendingCount > 0)
                                <span class="macos-circle-badge red">{{ $pendingCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 2. PO Penjualan --}}
                    @if ($user->canPortalSo())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.so') }}" 
                           data-nav="so"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.so*') ? 'active' : '' }}"
                           data-tooltip="PO Penjualan">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                            <span class="sidebar-hide-on-collapse">PO Penjualan</span>
                            @if($pendingSoCount > 0)
                                <span class="macos-circle-badge red">{{ $pendingSoCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 3. Pengeluaran Kas & Hutang --}}
                    @if ($user->canPortalHutang())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.hutang') }}" 
                           data-nav="hutang"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.hutang') && request('tempo') !== 'lewat' ? 'active' : '' }}"
                           data-tooltip="Pengeluaran & Hutang">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span class="sidebar-hide-on-collapse">Pengeluaran &amp; Hutang</span>
                            @if($jatuhTempoCount > 0)
                                <span class="macos-circle-badge red">{{ $jatuhTempoCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 4. Persetujuan Pembayaran Supplier --}}
                    @if ($user->canPortalBayar())
                    @php $menungguBayar = \App\Models\Keuangan\DatPengajuanBayarHutang::where('status', 'MENUNGGU')->count(); @endphp
                    <li>
                        <a href="{{ route('gudang.po.approval_center.hutang_bayar') }}"
                           data-nav="hutang_bayar"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.hutang_bayar*') ? 'active' : '' }}"
                           data-tooltip="Persetujuan Bayar">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="sidebar-hide-on-collapse">Persetujuan Bayar</span>
                            @if($menungguBayar > 0)
                                <span class="macos-circle-badge red">{{ $menungguBayar }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 5. Monitoring Piutang Usaha (hanya lihat) --}}
                    @if ($user->canPortalPiutang())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.piutang') }}"
                           data-nav="piutang"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.piutang') ? 'active' : '' }}"
                           data-tooltip="Piutang Usaha">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span class="sidebar-hide-on-collapse">Piutang Usaha</span>
                        </a>
                    </li>
                    @endif
                </ul>
                @endif

                {{-- SECTION 2: MONITORING & AUDIT --}}
                @if ($canSectionMonitoring)
                <div class="macos-section-header sidebar-hide-on-collapse">
                    <span>Monitoring &amp; Audit</span>
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <ul class="macos-nav-group">
                    {{-- 1. Stok Bahan Gudang --}}
                    @if ($user->canPortalStok())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.stok_bahan') }}"
                           data-nav="stok_bahan"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.stok_bahan') ? 'active' : '' }}"
                           data-tooltip="Stok Bahan Gudang">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <span class="sidebar-hide-on-collapse">Stok Bahan Gudang</span>
                            @if($lowStockCount > 0)
                                <span class="macos-circle-badge amber">{{ $lowStockCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 2. Hasil Produksi (WIP &amp; FG) --}}
                    @if ($user->canPortalProduksi())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.hasil_produksi') }}"
                           data-nav="hasil_produksi"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.hasil_produksi*') ? 'active' : '' }}"
                           data-tooltip="Hasil Produksi (WIP &amp; FG)">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3v18h18M7 16v-4m4 4V8m4 8v-6m4 6V5"/></svg>
                            <span class="sidebar-hide-on-collapse">Hasil Produksi</span>
                        </a>
                    </li>
                    @endif

                    {{-- 3. Laporan HPP Terpadu (WIP &amp; FG) --}}
                    @if ($user->canPortalHpp())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.hpp') }}"
                           data-nav="laporan_hpp"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.hpp*') ? 'active' : '' }}"
                           data-tooltip="Laporan HPP Terpadu (WIP &amp; FG)">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span class="sidebar-hide-on-collapse">Laporan HPP</span>
                        </a>
                    </li>
                    @endif

                    {{-- 4. Laporan Penjualan (PO, Langsung &amp; BP) --}}
                    @if ($user->canPortalPenjualan())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.laporan_penjualan') }}"
                           data-nav="laporan_penjualan"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.laporan_penjualan*') ? 'active' : '' }}"
                           data-tooltip="Laporan Penjualan (PO, Langsung &amp; BP)">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="sidebar-hide-on-collapse">Laporan Penjualan</span>
                        </a>
                    </li>
                    @endif

                    {{-- 5. Retur & Pemusnahan Penjualan --}}
                    @if ($user->canPortalRetur())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.retur_penjualan') }}"
                           data-nav="retur_penjualan"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.retur_penjualan*') ? 'active' : '' }}"
                           data-tooltip="Retur &amp; Pemusnahan Penjualan">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                            <span class="sidebar-hide-on-collapse">Retur &amp; Pemusnahan</span>
                            @if($unreviewedReturCount > 0)
                                <span class="macos-circle-badge red" id="sidebarReturBadge" title="{{ $unreviewedReturCount }} retur menunggu tinjauan atasan">{{ $unreviewedReturCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 6. Selisih Serah Terima --}}
                    @if ($user->canPortalSelisih())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.selisih_produksi_page') }}" 
                           data-nav="selisih_produksi"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.selisih_produksi_page') ? 'active' : '' }}" 
                           data-tooltip="Selisih Serah Terima (WIP &amp; FG)">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                            <span class="sidebar-hide-on-collapse">Selisih Serah Terima</span>
                            @if($selisihProduksiCount > 0)
                                <span class="macos-circle-badge red" id="sidebarSelisihBadge">{{ $selisihProduksiCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 7. Jatuh Tempo Hutang Dagang --}}
                    @if ($user->canPortalHutang())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.hutang', ['tab' => 'hutang', 'tempo' => 'lewat']) }}" 
                           data-nav="hutang_jatuh_tempo"
                           class="macos-nav-item {{ (request()->routeIs('gudang.po.approval_center.hutang') && request('tempo') === 'lewat') ? 'active' : '' }}" 
                           data-tooltip="Jatuh Tempo Hutang Dagang">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="sidebar-hide-on-collapse">Jatuh Tempo Hutang</span>
                            @if($jatuhTempoCount > 0)
                                <span class="macos-circle-badge red">{{ $jatuhTempoCount }}</span>
                            @endif
                        </a>
                    </li>
                    @endif

                    {{-- 8. Ringkasan Eksekutif --}}
                    @if ($user->canPortalRingkasan())
                    <li>
                        <a href="{{ route('gudang.po.approval_center.ringkasan_eksekutif') }}" 
                           data-nav="summary"
                           class="macos-nav-item {{ request()->routeIs('gudang.po.approval_center.ringkasan_eksekutif*') ? 'active' : '' }}" 
                           data-tooltip="Ringkasan Eksekutif">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="sidebar-hide-on-collapse">Ringkasan Eksekutif</span>
                        </a>
                    </li>
                    @endif
                </ul>
                @endif

            </div>

            {{-- 4. macOS Bottom Utility Bar --}}
            <div class="macos-bottom-bar">
                <div class="macos-bottom-left">
                    <button type="button" class="macos-bar-icon-btn" title="Refresh Sync Indeks" onclick="window.location.reload();">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                    <button type="button" class="macos-bar-icon-btn" title="Filter &amp; Pengaturan">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    </button>
                </div>
                <div class="macos-bottom-right">
                    <a href="{{ route('gudang.po.index') }}" class="macos-bar-icon-btn" title="Kembali ke ERP Biasa">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </a>
                </div>
            </div>
        </aside>

        {{-- MAIN CANVAS (RIGHT) --}}
        <main class="exec-main-wrapper" id="execMainWrapper">
            <div id="macosProgressBar" class="macos-top-progress-bar"></div>
            <div id="execContentArea">
                <div class="exec-top-header-bar">
                    @if(!request()->routeIs('gudang.po.approval_center.hasil_produksi*') && !request()->routeIs('gudang.po.approval_center.selisih_produksi_page') && !request()->routeIs('gudang.po.approval_center.hpp*') && !request()->routeIs('gudang.po.approval_center.so*') && !request()->routeIs('gudang.po.approval_center.laporan_penjualan*') && !request()->routeIs('gudang.po.approval_center.retur_penjualan*') && !request()->routeIs('gudang.po.approval_center.hutang*') && !request()->routeIs('gudang.po.approval_center.piutang') && !request()->routeIs('gudang.po.approval_center.ringkasan_eksekutif*'))
                    <div class="top-nav-search-bar">
                        <div class="search-box-wrap">
                            <svg width="16" height="16" fill="none" stroke="#71717a" viewBox="0 0 24 24" class="search-icon-pos"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <input type="text" id="execPoSearch" class="search-input-macos" placeholder="Search file, supplier, or PO number...">
                        </div>
                    </div>
                    @else
                    <div></div>
                    @endif
                    <div class="exec-top-notif-slot">
                        @include('approval.hutang.partials.notif-hutang')
                    </div>
                </div>
                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://jsdelivr.net"></script>
    <script src="{{ asset('js/approval/executive-dashboard.js') }}?v={{ filemtime(public_path('js/approval/executive-dashboard.js')) }}"></script>
    @stack('scripts')
</body>
</html>