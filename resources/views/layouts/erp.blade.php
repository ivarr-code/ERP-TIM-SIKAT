<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — PT Megah Abadi ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Plus Jakarta Sans', 'system-ui', '-apple-system', 'sans-serif'],
                        display: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
                        mono: ['JetBrains Mono', 'Consolas', 'monospace'],
                    },
                    colors: {
                        shell: '#1b2a3b',
                    },
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        #erp-top-loader {
            position: fixed;
            top: 0;
            left: 0;
            height: 2.5px;
            width: 0%;
            background: linear-gradient(90deg, #f59e0b, #38bdf8, #2563eb);
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: width 260ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease;
        }
        #erp-top-loader.active { opacity: 1; }
        .erp-btn-loading { opacity: 0.72; pointer-events: none; cursor: wait; }
        [x-cloak] { display: none !important; }
        body { background-color: #f1f5f9; color: #0f172a; font-family: 'Inter', system-ui, sans-serif; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .erp-card {
            background: #ffffff;
            border: 1px solid rgba(226, 232, 240, 0.9);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.05), 0 1px 2px -1px rgba(15, 23, 42, 0.04);
        }
        .erp-input {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            background: #ffffff;
            color: #0f172a;
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }
        .erp-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        /* Semantic Buttons */
        .erp-btn-primary, .erp-btn-sd {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #2563eb; color: #ffffff;
            font-size: 0.8125rem; font-weight: 600;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            transition: background-color 140ms ease, box-shadow 140ms ease;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
        }
        .erp-btn-primary:hover, .erp-btn-sd:hover { background: #1d4ed8; }

        .erp-btn-mm {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #059669; color: #ffffff;
            font-size: 0.8125rem; font-weight: 600;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            transition: background-color 140ms ease;
            box-shadow: 0 1px 2px rgba(5, 150, 105, 0.25);
        }
        .erp-btn-mm:hover { background: #047857; }

        .erp-btn-amber {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #f59e0b; color: #ffffff;
            font-size: 0.8125rem; font-weight: 600;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            transition: background-color 140ms ease;
            box-shadow: 0 1px 2px rgba(245, 158, 11, 0.25);
        }
        .erp-btn-amber:hover { background: #d97706; }

        .erp-btn-danger {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #e11d48; color: #ffffff;
            font-size: 0.8125rem; font-weight: 600;
            padding: 0.5rem 1rem; border-radius: 0.5rem;
            transition: background-color 140ms ease;
        }
        .erp-btn-danger:hover { background: #be123c; }

        .erp-btn-pdf {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #1e293b; color: #ffffff;
            font-size: 0.8125rem; font-weight: 600;
            padding: 0.5rem 0.9rem; border-radius: 0.5rem;
            transition: background-color 140ms ease;
        }
        .erp-btn-pdf:hover { background: #0f172a; }

        .erp-btn-secondary {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem;
            background: #ffffff; color: #334155;
            border: 1px solid #cbd5e1;
            font-size: 0.8125rem; font-weight: 500;
            padding: 0.5rem 0.875rem; border-radius: 0.5rem;
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .erp-btn-secondary:hover { background: #f8fafc; border-color: #94a3b8; }

        .erp-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .erp-table td {
            padding: 0.875rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.84rem;
            vertical-align: middle;
        }
        .erp-table tbody tr:last-child td { border-bottom: none; }
        .erp-table tbody tr:hover { background: rgba(248, 250, 252, 0.85); }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.3); border-radius: 99px; }
        @media print { .no-print { display: none !important; } }
    </style>
    @stack('styles')
</head>
@php
    $user = auth()->user();
    $role = $user->role;

    $pengadaanLinks = array_values(array_filter([
        in_array($role, ['admin', 'purchasing', 'manager'], true)
            ? ['route' => 'mm.pr.*', 'url' => route('mm.pr.index'), 'label' => $role === 'manager' ? 'Persetujuan PR' : 'Permintaan (PR)', 'badge' => $navBadges['pr_pending'] ?? 0, 'badgeTone' => 'amber']
            : null,
        in_array($role, ['admin', 'purchasing', 'manager'], true)
            ? ['route' => 'mm.po.*', 'url' => route('mm.po.index'), 'label' => 'Pesanan (PO)', 'badge' => $navBadges['po_overdue'] ?? 0, 'badgeTone' => 'rose']
            : null,
        in_array($role, ['admin', 'warehouse', 'sales'], true)
            ? ['route' => 'mm.migo.*', 'url' => $role === 'sales' ? route('mm.migo.index', ['tab' => 'gr_sto']) : route('mm.migo.index'), 'label' => $role === 'sales' ? 'Terima STO' : 'Terima Barang (GR)', 'badge' => $role === 'sales' ? ($navBadges['sto_transit'] ?? 0) : 0, 'badgeTone' => 'amber']
            : null,
        in_array($role, ['admin', 'purchasing', 'manager'], true)
            ? ['route' => 'mm.miro.*', 'url' => route('mm.miro.index'), 'label' => 'Verifikasi Tagihan', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
    ]));

    $gudangLinks = array_values(array_filter([
        ['route' => 'mm.stock.*', 'url' => route('mm.stock.index'), 'label' => 'Cek Stok Realtime', 'badge' => 0, 'badgeTone' => 'slate'],
        in_array($role, ['admin', 'warehouse', 'sales'], true)
            ? ['route' => 'mm.sto.*', 'url' => route('mm.sto.index'), 'label' => 'Pindah Stok (STO)', 'badge' => $navBadges['sto_transit'] ?? 0, 'badgeTone' => 'amber']
            : null,
        in_array($role, ['admin', 'warehouse', 'manager'], true)
            ? ['route' => 'mm.opname.*', 'url' => route('mm.opname.index'), 'label' => 'Stock Opname', 'badge' => $navBadges['opname_pending'] ?? 0, 'badgeTone' => 'amber']
            : null,
    ]));

    $penjualanLinks = array_values(array_filter([
        in_array($role, ['admin', 'sales'], true)
            ? ['route' => 'sd.so.*', 'url' => route('sd.so.index'), 'label' => 'Kasir / Sales Order', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
        in_array($role, ['admin', 'sales', 'warehouse'], true)
            ? ['route' => 'sd.delivery.*', 'url' => route('sd.delivery.index'), 'label' => 'Pengiriman & PGI', 'badge' => $navBadges['do_pending'] ?? 0, 'badgeTone' => 'sky']
            : null,
        in_array($role, ['admin', 'sales', 'manager'], true)
            ? ['route' => 'sd.billing.*', 'url' => route('sd.billing.index'), 'label' => 'Invoice & Piutang', 'badge' => $navBadges['ar_unpaid'] ?? 0, 'badgeTone' => 'amber']
            : null,
        in_array($role, ['admin', 'sales', 'manager'], true)
            ? ['route' => 'sd.docflow.*', 'url' => route('sd.docflow.index'), 'label' => 'Riwayat Dokumen', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
    ]));

    $masterLinks = array_values(array_filter([
        in_array($role, ['admin', 'purchasing', 'warehouse'], true)
            ? ['route' => 'mm.materials.*', 'url' => route('mm.materials.index'), 'label' => 'Material', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
        in_array($role, ['admin', 'purchasing'], true)
            ? ['route' => 'mm.suppliers.*', 'url' => route('mm.materials.index', ['tab' => 'suppliers']), 'label' => 'Pemasok', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
        in_array($role, ['admin', 'sales'], true)
            ? ['route' => 'sd.customers.*', 'url' => route('sd.customers.index'), 'label' => 'Pelanggan', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
        in_array($role, ['admin', 'manager', 'sales'], true)
            ? ['route' => 'sd.pricing.*', 'url' => route('sd.pricing.index'), 'label' => 'Harga Logam Harian', 'badge' => 0, 'badgeTone' => 'slate']
            : null,
    ]));

    $pengadaanActive = request()->routeIs('mm.pr.*', 'mm.po.*', 'mm.migo.*', 'mm.miro.*');
    $gudangActive = request()->routeIs('mm.stock.*', 'mm.sto.*', 'mm.opname.*');
    $penjualanActive = request()->routeIs('sd.so.*', 'sd.delivery.*', 'sd.billing.*', 'sd.docflow.*');
    $masterActive = request()->routeIs('mm.materials.*', 'sd.customers.*', 'sd.pricing.*');

    $pengadaanBadge = collect($pengadaanLinks)->sum('badge');
    $pengadaanHasRose = collect($pengadaanLinks)->contains(fn ($i) => ($i['badge'] ?? 0) > 0 && ($i['badgeTone'] ?? '') === 'rose');
    $gudangBadge = collect($gudangLinks)->sum('badge');
    $penjualanBadge = collect($penjualanLinks)->sum('badge');
@endphp
<body class="min-h-screen flex flex-col bg-slate-100 text-slate-900 antialiased"
      x-data="erpShell()"
      @keydown.window.ctrl.k.prevent="openPalette()"
      @keydown.window.meta.k.prevent="openPalette()">

    {{-- INSTANT TOP NAVIGATION / SUBMIT PROGRESS BAR --}}
    <div id="erp-top-loader" class="no-print"></div>

    {{-- UNIFIED FULL-WIDTH TOP SHELL BAR (ZERO SEAM BETWEEN LOGO & NAVBAR) --}}
    <header class="no-print sticky top-0 z-30 h-16 w-full relative overflow-visible bg-[#162231] text-white border-b border-amber-400/35 shadow-sm">
        {{-- Inner Clipped Background Wrapper (dropdowns remain unclipped) --}}
        <div class="absolute inset-0 overflow-hidden pointer-events-none select-none">
            <img src="{{ asset('images/branding/EMAS 2.webp') }}" alt="" decoding="async"
                 class="w-full h-full object-cover object-center opacity-55 brightness-90 saturate-110">
            <div class="absolute inset-0"
                 style="background: linear-gradient(90deg, rgba(22,34,49,0.97) 0%, rgba(22,34,49,0.93) 18%, rgba(22,34,49,0.72) 38%, rgba(28,36,46,0.45) 65%, rgba(36,30,18,0.40) 100%);"></div>
        </div>

        {{-- Foreground Content --}}
        <div class="relative z-10 flex items-center h-full">
            {{-- Left Brand Block (No background, no vertical seam) --}}
            <a href="{{ route('dashboard') }}" class="w-auto lg:w-[240px] shrink-0 px-4 flex items-center gap-3 group">
                <div class="w-8 h-8 rounded-lg bg-amber-500 text-slate-900 flex items-center justify-center shadow-sm shrink-0 group-hover:bg-amber-400 transition">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L3 9l9 13 9-13-9-7zm0 3.2L17.4 9 12 16.8 6.6 9 12 5.2z"/>
                    </svg>
                </div>
                <div class="leading-tight min-w-0">
                    <div class="font-display text-[14px] font-bold text-white truncate">PT Megah Abadi</div>
                    <div class="text-[11px] text-amber-200/75 font-medium">ERP MM · SD</div>
                </div>
            </a>

            {{-- Center & Right Navbar --}}
            <div class="flex-1 min-w-0 flex items-center justify-between gap-4 px-3 lg:px-6">
                {{-- Hamburger Toggle + Breadcrumb --}}
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = !sidebarOpen" type="button" aria-label="Toggle Menu"
                            class="p-1.5 rounded-lg text-slate-200 hover:text-white hover:bg-slate-950/45 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div class="flex items-center gap-1.5 text-xs text-slate-300 truncate [&>a]:text-slate-200 [&>a:hover]:text-amber-300 [&>span:last-child]:text-white [&>span:last-child]:font-semibold">
                        @hasSection('breadcrumb')
                            @yield('breadcrumb')
                        @else
                            <span class="font-semibold text-white">@yield('title', 'Beranda')</span>
                        @endif
                    </div>
                </div>

                {{-- Frosted Dark Search Bar --}}
                <button type="button" @click="openPalette()"
                        class="hidden sm:flex items-center justify-between gap-4 w-full max-w-sm h-9 px-3.5 rounded-lg bg-slate-950/78 hover:bg-slate-950/90 border border-amber-300/20 text-xs text-slate-100 transition shadow-xs">
                    <span class="flex items-center gap-2 truncate">
                        <svg class="w-3.5 h-3.5 text-amber-300/90 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span class="truncate">Cari Transaksi / T-Code...</span>
                    </span>
                    <kbd class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-900/90 border border-amber-300/25 text-amber-200 shrink-0">Ctrl + K</kbd>
                </button>

                {{-- Right: Frosted Role Switcher Pill + Crisp White Avatar --}}
                <div class="flex items-center gap-2.5 shrink-0 overflow-visible">
                    <form action="{{ route('switch-role') }}" method="POST">
                        @csrf
                        <select name="role" onchange="window.erpStartLoader && window.erpStartLoader(); this.form.submit()" aria-label="Ganti Role"
                                class="h-8 text-xs font-medium rounded-full bg-slate-950/78 hover:bg-slate-950/90 border border-amber-300/25 text-white pl-3 pr-7 focus:outline-none focus:border-amber-300 cursor-pointer transition shadow-xs">
                            @foreach(\App\Models\User::ROLES as $roleKey => $roleLabel)
                                <option value="{{ $roleKey }}" @selected($user->role === $roleKey) class="bg-[#162231] text-white">{{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="relative overflow-visible" x-data="{ userOpen: false }" @click.away="userOpen = false">
                        @php
                            $nameParts = preg_split('/\s+/', trim($user->name));
                            $avatarInitials = count($nameParts) >= 2
                                ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
                                : strtoupper(substr($user->name, 0, 2));
                        @endphp
                        <button type="button" @click="userOpen = !userOpen"
                                class="w-8 h-8 rounded-full bg-white text-slate-900 text-xs font-bold flex items-center justify-center ring-2 ring-amber-300/50 hover:ring-amber-300 transition shadow-sm">
                            {{ $avatarInitials }}
                        </button>
                        <div x-show="userOpen" x-cloak x-transition.opacity.duration.120ms
                             class="absolute right-0 mt-2 w-56 bg-white text-slate-900 rounded-xl shadow-xl border border-slate-200 py-2 z-50">
                            <div class="px-3.5 py-2 border-b border-slate-100">
                                <div class="text-xs font-semibold text-slate-900">{{ $user->name }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $user->email }}</div>
                                <div class="text-[10.5px] font-mono text-slate-400 mt-0.5">{{ $user->location?->name ?? 'Head Office' }}</div>
                            </div>
                            <form action="{{ route('logout') }}" method="POST" class="p-1.5">
                                @csrf
                                <button type="submit" class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-medium text-rose-600 hover:bg-rose-50 transition">
                                    Keluar (Logout)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- BODY SHELL BELOW HEADER (SIDEBAR + MAIN CONTENT) --}}
    <div class="flex flex-1 min-h-0">
        {{-- MOBILE SIDEBAR BACKDROP --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak
             class="fixed inset-0 top-16 bg-slate-950/55 z-20 lg:hidden"></div>

        {{-- DEEP NAVY SIDEBAR WITH SOFT-FADED GOLD BULLION BACKGROUND --}}
        <aside :class="sidebarOpen ? 'translate-x-0 w-[240px]' : '-translate-x-full lg:translate-x-0 lg:w-0 lg:border-r-0 lg:overflow-hidden'"
               class="no-print fixed lg:sticky top-16 left-0 z-20 h-[calc(100vh-4rem)] bg-[#162231] text-slate-200 border-r border-slate-700/60 shrink-0 transition-all duration-200 flex flex-col">
            <div class="w-[240px] h-full relative flex flex-col justify-between overflow-hidden">
                {{-- Bottom Decorative Gold Bars Layer with Vertical Alpha Mask --}}
                <div class="absolute inset-x-0 bottom-0 h-72 pointer-events-none select-none overflow-hidden">
                    <img src="{{ asset('images/branding/EMAS.jpg') }}" alt="" decoding="async"
                         class="w-full h-full object-cover object-bottom opacity-65 brightness-75 saturate-95"
                         style="-webkit-mask-image: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.65) 35%, rgba(0,0,0,0.18) 70%, transparent 100%); mask-image: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0.65) 35%, rgba(0,0,0,0.18) 70%, transparent 100%);">
                    <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-[#111b27]/90 via-[#111b27]/45 to-transparent"></div>
                </div>

                {{-- Navigation Tree (All Groups Strictly Collapsed by Default) --}}
                <nav class="relative z-10 flex-1 overflow-y-auto sidebar-scroll p-3 space-y-2.5">
                    {{-- 1. Beranda --}}
                    <div class="pb-1">
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13px] transition {{ request()->routeIs('dashboard') ? 'bg-slate-700/75 text-white font-semibold border-l-[3px] border-sky-400' : 'text-slate-200 hover:bg-slate-800/80 hover:text-white font-medium' }}">
                            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-sky-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Beranda</span>
                        </a>
                    </div>

                    {{-- 2. Pengadaan (MM) --}}
                    @if(! empty($pengadaanLinks))
                        <div>
                            <button type="button" @click="sec.pengadaan = !sec.pengadaan"
                                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-semibold uppercase tracking-wider transition {{ $pengadaanActive ? 'border-l-2 border-amber-400 text-amber-300 bg-slate-800/60' : 'text-sky-400/85 hover:text-sky-300 hover:bg-slate-800/60' }}">
                                <span class="flex items-center gap-2 truncate">
                                    <span>Pengadaan</span>
                                    @if($pengadaanBadge > 0)
                                        <span x-show="!sec.pengadaan"
                                              class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $pengadaanHasRose ? 'bg-rose-500/25 text-rose-300' : 'bg-amber-500/20 text-amber-300' }}">
                                            {{ $pengadaanBadge }}
                                        </span>
                                    @endif
                                </span>
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="sec.pengadaan ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <div x-show="sec.pengadaan" x-cloak x-transition.opacity.duration.150ms class="mt-1 space-y-0.5 p-1 rounded-lg bg-[#162231]/92">
                                @foreach($pengadaanLinks as $item)
                                    @php $active = request()->routeIs($item['route']); @endphp
                                    <a href="{{ $item['url'] }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition {{ $active ? 'bg-slate-700/80 text-white font-semibold border-l-[3px] border-sky-400' : 'text-slate-200 hover:bg-slate-800/85 hover:text-white font-medium' }}">
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if($item['badge'] > 0)
                                            <span class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full {{ $item['badgeTone'] === 'rose' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300' }}">{{ $item['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 3. Gudang & Stok (MM) --}}
                    @if(! empty($gudangLinks))
                        <div>
                            <button type="button" @click="sec.gudang = !sec.gudang"
                                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-semibold uppercase tracking-wider transition {{ $gudangActive ? 'border-l-2 border-amber-400 text-amber-300 bg-slate-800/60' : 'text-sky-400/85 hover:text-sky-300 hover:bg-slate-800/60' }}">
                                <span class="flex items-center gap-2 truncate">
                                    <span>Gudang &amp; Stok</span>
                                    @if($gudangBadge > 0)
                                        <span x-show="!sec.gudang"
                                              class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300">
                                            {{ $gudangBadge }}
                                        </span>
                                    @endif
                                </span>
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="sec.gudang ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <div x-show="sec.gudang" x-cloak x-transition.opacity.duration.150ms class="mt-1 space-y-0.5 p-1 rounded-lg bg-[#162231]/92">
                                @foreach($gudangLinks as $item)
                                    @php $active = request()->routeIs($item['route']); @endphp
                                    <a href="{{ $item['url'] }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition {{ $active ? 'bg-slate-700/80 text-white font-semibold border-l-[3px] border-sky-400' : 'text-slate-200 hover:bg-slate-800/85 hover:text-white font-medium' }}">
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if($item['badge'] > 0)
                                            <span class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300">{{ $item['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 4. Penjualan (SD) --}}
                    @if(! empty($penjualanLinks))
                        <div>
                            <button type="button" @click="sec.penjualan = !sec.penjualan"
                                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-semibold uppercase tracking-wider transition {{ $penjualanActive ? 'border-l-2 border-amber-400 text-amber-300 bg-slate-800/60' : 'text-sky-400/85 hover:text-sky-300 hover:bg-slate-800/60' }}">
                                <span class="flex items-center gap-2 truncate">
                                    <span>Penjualan</span>
                                    @if($penjualanBadge > 0)
                                        <span x-show="!sec.penjualan"
                                              class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-sky-500/20 text-sky-300">
                                            {{ $penjualanBadge }}
                                        </span>
                                    @endif
                                </span>
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="sec.penjualan ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <div x-show="sec.penjualan" x-cloak x-transition.opacity.duration.150ms class="mt-1 space-y-0.5 p-1 rounded-lg bg-[#162231]/92">
                                @foreach($penjualanLinks as $item)
                                    @php $active = request()->routeIs($item['route']); @endphp
                                    <a href="{{ $item['url'] }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition {{ $active ? 'bg-slate-700/80 text-white font-semibold border-l-[3px] border-sky-400' : 'text-slate-200 hover:bg-slate-800/85 hover:text-white font-medium' }}">
                                        <span class="truncate">{{ $item['label'] }}</span>
                                        @if($item['badge'] > 0)
                                            <span class="text-[10.5px] font-semibold px-2 py-0.5 rounded-full {{ $item['badgeTone'] === 'sky' ? 'bg-sky-500/20 text-sky-300' : 'bg-amber-500/20 text-amber-300' }}">{{ $item['badge'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 5. Master Data --}}
                    @if(! empty($masterLinks))
                        <div class="pt-2 border-t border-slate-700/60">
                            <button type="button" @click="sec.master = !sec.master"
                                    class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-[11px] font-semibold uppercase tracking-wider transition {{ $masterActive ? 'border-l-2 border-amber-400 text-amber-300 bg-slate-800/60' : 'text-sky-400/85 hover:text-sky-300 hover:bg-slate-800/60' }}">
                                <span>Master Data</span>
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="sec.master ? 'rotate-90' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <div x-show="sec.master" x-cloak x-transition.opacity.duration.150ms class="mt-1 space-y-0.5 p-1 rounded-lg bg-[#162231]/92">
                                @foreach($masterLinks as $item)
                                    @php
                                        $isSuppliersTab = $item['label'] === 'Pemasok' && request()->routeIs('mm.materials.index') && request('tab') === 'suppliers';
                                        $isMatNormal = $item['label'] === 'Material' && request()->routeIs('mm.materials.*') && request('tab') !== 'suppliers';
                                        $active = $item['label'] === 'Pemasok' ? $isSuppliersTab : ($item['label'] === 'Material' ? $isMatNormal : request()->routeIs($item['route']));
                                    @endphp
                                    <a href="{{ $item['url'] }}"
                                       class="flex items-center justify-between px-3 py-2 rounded-lg text-[13px] transition {{ $active ? 'bg-slate-700/80 text-white font-semibold border-l-[3px] border-sky-400' : 'text-slate-200 hover:bg-slate-800/85 hover:text-white font-medium' }}">
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </nav>

                {{-- Crisp Footer over Soft-Faded Gold Bullion --}}
                <div class="relative z-10 px-4 py-3 border-t border-slate-700/50 flex items-center justify-between text-[11px] text-slate-200/90">
                    <span class="font-mono font-semibold tracking-wide">{{ $user->location?->code ?? 'HO' }}</span>
                    <span class="font-mono">{{ now()->format('d M Y') }}</span>
                </div>
            </div>
        </aside>

        {{-- MAIN PAGE COLUMN --}}
        <div class="flex-1 min-w-0 flex flex-col">

        {{-- MAIN PAGE CANVAS (bg-slate-100) --}}
        <main class="flex-1 w-full max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            {{-- Flash Toasts --}}
            @if(session('success') || session('warning') || session('error') || $errors->any())
                <div class="space-y-2 no-print">
                    @if(session('success'))
                        <div x-data="{ show: true }" x-show="show"
                             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-[13px] shadow-xs">
                            <span>{!! session('success') !!}</span>
                            <button @click="show = false" class="text-emerald-700 hover:text-emerald-950 text-xs font-bold">✕</button>
                        </div>
                    @endif
                    @if(session('warning'))
                        <div x-data="{ show: true }" x-show="show"
                             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-[13px] shadow-xs">
                            <span>{!! session('warning') !!}</span>
                            <button @click="show = false" class="text-amber-700 hover:text-amber-950 text-xs font-bold">✕</button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div x-data="{ show: true }" x-show="show"
                             class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-[13px] shadow-xs">
                            <span>{{ session('error') }}</span>
                            <button @click="show = false" class="text-rose-700 hover:text-rose-950 text-xs font-bold">✕</button>
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 text-xs">
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Page Header Bar --}}
            @hasSection('page-header')
                <div>
                    @yield('page-header')
                </div>
            @endif

            {{-- Page Content --}}
            <div>
                @yield('content')
            </div>
        </main>
        </div>
    </div>

    {{-- COMMAND PALETTE MODAL (Ctrl+K) --}}
    <div x-show="paletteOpen" x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="paletteOpen = false"
         class="no-print fixed inset-0 z-50 flex items-start justify-center pt-[12vh] bg-slate-950/60 p-4">
        <div @click.away="paletteOpen = false"
             class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
            <form @submit.prevent="submitTCode()" class="flex items-center border-b border-slate-100 px-4">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input x-ref="paletteInput"
                       x-model="tcodeQuery"
                       @input="activeIdx = 0"
                       @keydown.arrow-down.prevent="moveDown()"
                       @keydown.arrow-up.prevent="moveUp()"
                       type="text"
                       autocomplete="off"
                       placeholder="Ketik nama menu atau T-Code (ME51N, MIGO, VA01, VF01)..."
                       class="w-full h-12 px-3 text-sm text-slate-900 placeholder-slate-400 focus:outline-none">
                <kbd class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500">ESC</kbd>
            </form>

            <div class="max-h-80 overflow-y-auto divide-y divide-slate-50">
                <template x-for="(item, idx) in filteredTCodes()" :key="item.code">
                    <a :href="item.url"
                       @mouseenter="activeIdx = idx"
                       :class="activeIdx === idx ? 'bg-blue-50' : 'hover:bg-slate-50'"
                       class="flex items-center justify-between px-4 py-2.5 transition">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded-md shrink-0"
                                  :class="{
                                      'bg-emerald-100 text-emerald-700': item.module === 'MM',
                                      'bg-blue-100 text-blue-700': item.module === 'SD',
                                      'bg-amber-100 text-amber-800': item.module === 'INT',
                                      'bg-slate-200 text-slate-700': item.module === 'ERP',
                                  }"
                                  x-text="item.code"></span>
                            <div class="truncate">
                                <div class="text-[13px] font-medium text-slate-800 truncate" x-text="item.title"></div>
                                <div class="text-[11px] text-slate-400 truncate" x-text="item.subtitle"></div>
                            </div>
                        </div>
                        <span class="text-[10.5px] text-slate-400 shrink-0 ml-2">↵</span>
                    </a>
                </template>
                <div x-show="filteredTCodes().length === 0" class="px-4 py-8 text-center text-xs text-slate-400">
                    Transaksi tidak ditemukan.
                </div>
            </div>

            @if(isset($shellMetalPrices['gold']) || isset($shellMetalPrices['silver']))
                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                    <div class="flex items-center gap-3 font-mono">
                        <span>Au 999: <strong class="text-amber-700">{{ \App\Support\ErpFormat::rupiah($shellMetalPrices['gold']->price_per_gram ?? 0) }}/g</strong></span>
                        <span>Ag 999: <strong class="text-slate-700">{{ \App\Support\ErpFormat::rupiah($shellMetalPrices['silver']->price_per_gram ?? 0) }}/g</strong></span>
                    </div>
                    <span>↑↓ navigasi • Enter buka</span>
                </div>
            @endif
        </div>
    </div>

    {{-- GLOBAL BARCODE SIMULATOR & CAMERA MODALS --}}
    @include('components.barcode-scanner-modal')

    <script>
        function erpShell() {
            return {
                sidebarOpen: window.innerWidth >= 1024,
                sec: {
                    pengadaan: false,
                    gudang: false,
                    penjualan: false,
                    master: false,
                },
                paletteOpen: false,
                tcodeQuery: '',
                activeIdx: 0,
                tcodes: @json($tcodeFrontend ?? []),
                openPalette() {
                    this.paletteOpen = true;
                    this.tcodeQuery = '';
                    this.activeIdx = 0;
                    this.$nextTick(() => this.$refs.paletteInput?.focus());
                },
                filteredTCodes() {
                    const q = this.tcodeQuery.trim().replace(/^\/[nNoO]/, '').toLowerCase();
                    if (!q) return this.tcodes;
                    return this.tcodes.filter(t =>
                        t.code.toLowerCase().includes(q) ||
                        t.title.toLowerCase().includes(q) ||
                        t.subtitle.toLowerCase().includes(q)
                    );
                },
                moveDown() {
                    const len = this.filteredTCodes().length;
                    if (len > 0) this.activeIdx = (this.activeIdx + 1) % len;
                },
                moveUp() {
                    const len = this.filteredTCodes().length;
                    if (len > 0) this.activeIdx = (this.activeIdx - 1 + len) % len;
                },
                submitTCode() {
                    const list = this.filteredTCodes();
                    const clean = this.tcodeQuery.trim().replace(/^\/[nNoO]/, '').toUpperCase();
                    const exact = this.tcodes.find(t => t.code === clean || (clean === 'STO' && t.code === 'ME27'));
                    if (exact) { window.location.href = exact.url; return; }
                    if (list.length > 0 && list[this.activeIdx]) { window.location.href = list[this.activeIdx].url; return; }
                    window.location.href = "{{ route('api.tcode.jump') }}?code=" + encodeURIComponent(this.tcodeQuery);
                }
            }
        }

        // Instant Perceived Speed: lightweight top loading bar & double-submit protection
        (function () {
            const bar = document.getElementById('erp-top-loader');
            let timer = null;

            window.erpStartLoader = function () {
                if (!bar) return;
                clearTimeout(timer);
                bar.classList.add('active');
                bar.style.width = '32%';
                timer = setTimeout(() => { bar.style.width = '78%'; }, 160);
            };

            window.addEventListener('pageshow', () => {
                if (!bar) return;
                clearTimeout(timer);
                bar.classList.remove('active');
                bar.style.width = '0%';
                document.querySelectorAll('.erp-btn-loading').forEach(btn => {
                    btn.classList.remove('erp-btn-loading');
                    btn.disabled = false;
                });
            });

            document.addEventListener('click', (e) => {
                const a = e.target.closest('a[href]');
                if (!a) return;
                const href = a.getAttribute('href') || '';
                if (
                    a.target === '_blank' ||
                    a.hasAttribute('download') ||
                    e.ctrlKey || e.metaKey || e.shiftKey || e.altKey ||
                    href === '' || href.startsWith('#') || href.startsWith('javascript:')
                ) return;
                window.erpStartLoader();
            });

            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form || form.hasAttribute('data-no-loader')) return;
                window.erpStartLoader();
                const submitBtn = e.submitter || form.querySelector('button[type="submit"]:not([disabled])');
                if (submitBtn && !submitBtn.dataset.loadingBound) {
                    submitBtn.dataset.loadingBound = '1';
                    submitBtn.classList.add('erp-btn-loading');
                    // Defer disable by 1 tick so submitter name/value still posts cleanly
                    setTimeout(() => { submitBtn.disabled = true; }, 0);
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
