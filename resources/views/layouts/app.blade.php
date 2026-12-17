<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Sangguniang Bayan — Sulop, Davao del Sur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            950: '#0a291a',
                            900: '#0d3622',
                            800: '#12462c',
                            700: '#185939',
                            600: '#1f6f47',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            color-scheme: light;
        }

        :where(a:any-link, button, input, select, textarea, [tabindex="0"]):focus-visible {
            outline: 2px solid #15803d;
            outline-offset: 2px;
        }

        /* Prevent page scroll chaining when modal dialog is open */
        dialog:modal {
            overscroll-behavior: contain;
        }
        dialog::backdrop {
            background: rgb(10 41 26 / 0.55);
            backdrop-filter: blur(2px);
            overflow: hidden;
            overscroll-behavior: contain;
        }

        /* Validate inputs only after interaction */
        :is(input, select, textarea):is(:user-invalid, .user-invalid-fallback) {
            border-color: #dc2626 !important;
            background-color: #fef2f2 !important;
        }
        :is(input, select, textarea):user-valid {
            border-color: #16a34a;
        }

        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            width: 1px !important;
            height: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        .table-wrapper {
            overflow-x: auto;
            max-inline-size: 100%;
            container-type: inline-size;
            scrollbar-gutter: stable;
        }

        @container (width < 720px) {
            .compact-responsive-table,
            .compact-responsive-table thead,
            .compact-responsive-table tbody,
            .compact-responsive-table tr,
            .compact-responsive-table th,
            .compact-responsive-table td {
                display: block;
                width: 100%;
            }

            .compact-responsive-table thead {
                display: none;
            }

            .compact-responsive-table tbody tr {
                padding: 0.85rem 1rem;
                border-bottom: 1px solid #e2e8f0;
            }

            .compact-responsive-table tbody td {
                padding: 0.25rem 0;
                text-align: left !important;
                white-space: normal !important;
            }

            .compact-responsive-table tbody td[data-label]::before {
                content: attr(data-label) ": ";
                font-size: 0.6875rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                color: #64748b;
                margin-inline-end: 0.35rem;
            }

            .compact-responsive-table tbody td.actions-cell > div {
                justify-content: flex-start;
                margin-top: 0.25rem;
            }
        }

        @supports not selector(:popover-open) {
            [popover]:not(.\:popover-open) {
                display: none;
            }
        }

        @supports (position-area: block-end) {
            #user-profile-menu,
            #alerts-popover {
                position: fixed;
                inset: auto;
                margin: 0;
                margin-block-start: 0.5rem;
                position-area: block-end span-inline-start;
                position-try-fallbacks: flip-block, flip-inline, flip-block flip-inline;
            }
        }

        @supports not (position-area: block-end) {
            #user-profile-menu,
            #alerts-popover {
                position: fixed;
                inset: 4rem 1rem auto auto;
                margin: 0;
            }
        }

        .print-only {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                background: #ffffff !important;
                color: #0f172a !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
            .print-card {
                box-shadow: none !important;
                border-color: #cbd5e1 !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-[#f3f6f4] text-slate-800 antialiased min-h-screen flex flex-col">

    <a href="#main-content" class="visually-hidden bg-white text-forest-900 font-semibold px-4 py-2 rounded shadow-lg z-50 top-2 left-2">
        Skip to main content
    </a>

    <!-- TOP HEADER BAR -->
    <header class="no-print bg-gradient-to-r from-[#0c3521] via-[#11432a] to-[#0e3924] text-white border-b border-emerald-900/60 shadow-sm sticky top-0 z-30">
        <div class="px-4 lg:px-6 h-16 flex items-center justify-between gap-4">
            <!-- Left Branding -->
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    id="mobile-sidebar-toggle"
                    class="lg:hidden inline-flex items-center justify-center rounded-lg p-2 text-emerald-100 hover:bg-white/10"
                    aria-label="Open navigation menu"
                    aria-expanded="false"
                    aria-controls="primary-sidebar"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Municipal Seal SVG (Sulop, Davao del Sur) -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0 group">
                    <div class="h-10 w-10 rounded-full bg-white/95 p-0.5 shadow-sm ring-2 ring-amber-300/60 flex items-center justify-center shrink-0">
                        <svg viewBox="0 0 64 64" class="h-9 w-9" role="img" aria-label="Municipality of Sulop Seal">
                            <circle cx="32" cy="32" r="30" fill="#14532d" stroke="#eab308" stroke-width="2.5"/>
                            <circle cx="32" cy="32" r="24" fill="#ffffff"/>
                            <path d="M12 34h40v12a20 20 0 0 1-40 0V34z" fill="#1d4ed8" opacity="0.16"/>
                            <path d="M20 36l12-16 12 16H20z" fill="#15803d"/>
                            <circle cx="32" cy="18" r="4" fill="#eab308"/>
                            <rect x="22" y="36" width="20" height="8" rx="1" fill="#b91c1c"/>
                            <path d="M18 46h28" stroke="#eab308" stroke-width="2" stroke-linecap="round"/>
                            <circle cx="32" cy="32" r="27" fill="none" stroke="#15803d" stroke-width="1" stroke-dasharray="2 2"/>
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <div class="font-bold text-base tracking-tight text-white">Sangguniang Bayan</div>
                        <div class="text-[11px] text-emerald-100/85 font-medium">Municipality of Sulop, Davao del Sur</div>
                    </div>
                </a>

                <div class="hidden md:block h-8 w-px bg-emerald-600/50 mx-2" aria-hidden="true"></div>

                <div class="hidden md:block leading-tight min-w-0">
                    <div class="font-semibold text-sm text-white truncate">Automated Legislative Records Management System</div>
                    <div class="text-[11px] text-emerald-200/80 truncate">Office of the Secretary to the Sangguniang Bayan</div>
                </div>
            </div>

            <!-- Right Controls -->
            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                @if($isAdmin || $isSecretariat)
                    <!-- Alert Notification Bell -->
                    <div class="relative">
                        <button
                            type="button"
                            id="alerts-button"
                            popovertarget="alerts-popover"
                            class="relative inline-flex items-center justify-center h-9 w-9 rounded-full bg-white/10 hover:bg-white/20 text-emerald-50 transition"
                            aria-label="Duplicate and mismatch notifications ({{ $alertCount }})"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($alertCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 h-4 min-w-[1rem] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                                    {{ $alertCount }}
                                </span>
                            @endif
                        </button>

                        <div id="alerts-popover" popover="auto" anchor="alerts-button" class="m-0 w-72 rounded-xl border border-slate-200 bg-white p-3 shadow-xl text-slate-800">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-2">
                                <span class="text-xs font-bold text-slate-900">Duplicate &amp; Mismatch Alerts</span>
                                <span class="rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-[11px] font-bold">{{ $alertCount }}</span>
                            </div>
                            <p class="text-xs text-slate-600 mb-3">
                                {{ $alertCount > 0 ? 'Records with duplicate numbers, SHA-256 hash matches, or erratum holds need review.' : 'All verified documents are currently clear.' }}
                            </p>
                            <a href="{{ route('records.duplicates') }}" class="block w-full text-center rounded-lg bg-forest-800 hover:bg-forest-700 text-white text-xs font-semibold py-2 transition">
                                Open Duplicate Review
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Authenticated User Profile Menu -->
                @if($currentUser)
                    <div class="relative">
                        <button
                            type="button"
                            id="user-profile-button"
                            popovertarget="user-profile-menu"
                            aria-controls="user-profile-menu"
                            class="inline-flex items-center gap-2.5 rounded-full bg-white/10 hover:bg-white/15 border border-emerald-400/20 pl-1.5 pr-3 py-1 text-left transition"
                        >
                            <span class="h-7 w-7 rounded-full bg-emerald-100 text-forest-900 font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                                {{ strtoupper(substr($currentUser->name, 0, 2)) }}
                            </span>
                            <span class="hidden sm:block leading-tight">
                                <span class="block text-xs font-semibold text-white">{{ $currentUser->name }}</span>
                                <span class="block text-[10px] text-emerald-200">{{ $roleMeta['label'] }} &bull; {{ $roleMeta['subtitle'] }}</span>
                            </span>
                            <svg class="w-3.5 h-3.5 text-emerald-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div id="user-profile-menu" popover="auto" anchor="user-profile-button" class="w-64 rounded-xl border border-slate-200 bg-white p-2.5 shadow-xl text-slate-800 z-50">
                            <div class="px-2 py-2 border-b border-slate-100 space-y-1">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $currentUser->name }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $currentUser->email }}</p>
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $roleMeta['badge'] }}">
                                    {{ $roleMeta['full'] }}
                                </span>
                            </div>

                            @if($isAdmin)
                                <div class="py-1.5 border-b border-slate-100">
                                    <a href="{{ route('records.rbac') }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        <svg class="w-4 h-4 text-forest-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span>Manage Users &amp; Roles</span>
                                    </a>
                                </div>
                            @endif

                            <div class="pt-1.5">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs text-rose-700 hover:bg-rose-50 transition font-semibold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                        </svg>
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <!-- APP WORKSPACE SHELL -->
    <div class="flex flex-1 min-h-0 relative">

        <!-- LEFT SIDEBAR -->
        <aside
            id="primary-sidebar"
            class="no-print fixed lg:static inset-y-0 left-0 z-40 w-64 bg-[#0d3522] text-emerald-50 flex flex-col justify-between border-r border-emerald-950 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out pt-16 lg:pt-0"
        >
            <div class="p-3.5 space-y-1 overflow-y-auto">
                <nav aria-label="Primary">
                    <ul class="space-y-1">
                        <li>
                            <a
                                href="{{ route('dashboard') }}"
                                @if(request()->routeIs('dashboard')) aria-current="page" @endif
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-amber-300' : 'text-emerald-300/80' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        @if($isAdmin || $isSecretariat)
                            @php
                                $fromDuplicates = request()->query('from') === 'duplicates';
                                $isDocsNavActive = request()->routeIs('records.index') || (request()->routeIs('records.show') && ! $fromDuplicates);
                                $isVerifyNavActive = request()->routeIs('records.create') || (request()->routeIs('records.edit') && ! $fromDuplicates);
                                $isDupNavActive = request()->routeIs('records.duplicates') || ($fromDuplicates && request()->routeIs('records.show', 'records.edit'));
                            @endphp
                            <li>
                                <div class="flex items-center justify-between rounded-lg {{ $isDocsNavActive ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}">
                                    <a
                                        href="{{ route('records.index') }}"
                                        @if($isDocsNavActive) aria-current="page" @endif
                                        class="flex-1 flex items-center gap-3 px-3 py-2.5 text-sm font-medium"
                                    >
                                        <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Documents</span>
                                    </a>
                                    <button
                                        type="button"
                                        id="documents-submenu-toggle"
                                        class="p-2.5 text-emerald-200 hover:text-white"
                                        aria-expanded="{{ request()->routeIs('records.index') ? 'true' : 'false' }}"
                                        aria-controls="documents-submenu"
                                        aria-label="Toggle document type quick filters"
                                    >
                                        <svg class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                </div>
                                <ul id="documents-submenu" class="mt-1 ml-7 space-y-0.5 border-l border-emerald-700/60 pl-3 text-xs {{ request()->routeIs('records.index') ? '' : 'hidden' }}">
                                    <li><a href="{{ route('records.index') }}" class="block py-1.5 text-emerald-100/80 hover:text-white">All Records</a></li>
                                    <li><a href="{{ route('records.index', ['type' => 'Ordinance']) }}" class="block py-1.5 text-emerald-100/80 hover:text-white">Ordinances</a></li>
                                    <li><a href="{{ route('records.index', ['type' => 'Resolution']) }}" class="block py-1.5 text-emerald-100/80 hover:text-white">Resolutions</a></li>
                                    <li><a href="{{ route('records.index', ['type' => 'Committee Report']) }}" class="block py-1.5 text-emerald-100/80 hover:text-white">Committee Reports</a></li>
                                </ul>
                            </li>

                            <li>
                                <a
                                    href="{{ route('records.create') }}"
                                    @if($isVerifyNavActive) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isVerifyNavActive ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/>
                                    </svg>
                                    <span>Split-Screen Verify</span>
                                </a>
                            </li>

                            <li>
                                <a
                                    href="{{ route('records.duplicates') }}"
                                    @if($isDupNavActive) aria-current="page" @endif
                                    class="flex items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isDupNavActive ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                                >
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Duplicate Review</span>
                                    </span>
                                    @if($alertCount > 0)
                                        <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-rose-500 text-white text-[11px] font-bold">
                                            {{ $alertCount }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif

                        <li>
                            <a
                                href="{{ route('records.reports') }}"
                                @if(request()->routeIs('records.reports')) aria-current="page" @endif
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('records.reports') ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                            >
                                <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>Monthly Reports</span>
                            </a>
                        </li>

                        @if($isAdmin)
                            <li>
                                <a
                                    href="{{ route('records.audit') }}"
                                    @if(request()->routeIs('records.audit')) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('records.audit') ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Audit Trail</span>
                                </a>
                            </li>

                            <li>
                                <a
                                    href="{{ route('records.rbac') }}"
                                    @if(request()->routeIs('records.rbac')) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('records.rbac') ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>Users &amp; Roles (RBAC)</span>
                                </a>
                            </li>

                            <li>
                                <a
                                    href="{{ route('records.settings') }}"
                                    @if(request()->routeIs('records.settings')) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('records.settings') ? 'bg-[#2a5941] text-white border-l-4 border-amber-300 shadow-sm' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' }}"
                                >
                                    <svg class="w-4 h-4 shrink-0 text-emerald-300/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>Settings &amp; Backup</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>
            </div>

            <!-- Sidebar Bottom Municipal Building Illustration -->
            <div class="p-4 border-t border-emerald-900/70 text-center">
                <div class="mx-auto w-36 mb-2 opacity-90">
                    <svg viewBox="0 0 180 96" class="w-full h-auto" aria-hidden="true">
                        <rect x="14" y="84" width="152" height="5" rx="2" fill="#d4b46a" opacity="0.45"/>
                        <rect x="24" y="42" width="132" height="42" rx="2" fill="#e7dec3" opacity="0.88"/>
                        <rect x="18" y="46" width="22" height="38" fill="#d8cca9" opacity="0.85"/>
                        <rect x="140" y="46" width="22" height="38" fill="#d8cca9" opacity="0.85"/>
                        <polygon points="90,14 48,42 132,42" fill="#f3ebd3"/>
                        <polygon points="90,20 60,40 120,40" fill="#23573d" opacity="0.75"/>
                        <circle cx="90" cy="31" r="4.5" fill="#eab308"/>
                        <rect x="56" y="42" width="68" height="42" fill="#f6f0dc"/>
                        <rect x="62" y="46" width="6" height="34" fill="#d5c9a7"/>
                        <rect x="75" y="46" width="6" height="34" fill="#d5c9a7"/>
                        <rect x="99" y="46" width="6" height="34" fill="#d5c9a7"/>
                        <rect x="112" y="46" width="6" height="34" fill="#d5c9a7"/>
                        <rect x="84" y="61" width="12" height="23" rx="6" fill="#184b31"/>
                        <rect x="25" y="54" width="8" height="10" rx="1" fill="#1f583a" opacity="0.7"/>
                        <rect x="147" y="54" width="8" height="10" rx="1" fill="#1f583a" opacity="0.7"/>
                        <path d="M16 84c4-9 12-9 16 0M148 84c4-9 12-9 16 0" fill="#3a8158"/>
                    </svg>
                </div>
                <p class="text-xs font-bold tracking-wide text-emerald-50">Sangguniang Bayan</p>
                <p class="text-[11px] text-emerald-200/75">Offline Desktop System</p>
            </div>
        </aside>

        <!-- MAIN WORKSPACE -->
        <main id="main-content" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-7 space-y-5">
            @if($isCouncil)
                <div class="no-print rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-2" role="status">
                    <span>
                        <strong>Read-Only View Active ({{ $roleMeta['full'] }}):</strong> You can review the dashboard, search &amp; download archived documents, and print monthly reports. Encoding, editing, and deleting records are restricted.
                    </span>
                </div>
            @endif

            @if(session('success'))
                <div class="no-print rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 flex items-center justify-between gap-3 shadow-sm" role="status">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-600 text-white text-xs font-bold" aria-hidden="true">✓</span>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="no-print rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 flex items-center gap-2.5 shadow-sm" role="alert">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-rose-600 text-white text-xs font-bold" aria-hidden="true">!</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- ACCESSIBLE NATIVE DELETE CONFIRMATION MODAL -->
    <dialog
        id="delete-confirm-dialog"
        closedby="any"
        aria-labelledby="delete-dialog-title"
        class="no-print rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl max-w-md w-[92vw] m-auto"
    >
        <div class="p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="h-10 w-10 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h1 id="delete-dialog-title" class="text-base font-bold text-slate-900">Delete Legislative Record?</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        You are about to permanently delete <strong id="delete-dialog-label" class="text-slate-900"></strong> and its attached document file from the offline SQLite archive.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                <form method="dialog">
                    <button type="submit" value="cancel" autofocus class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                </form>
                <form id="delete-dialog-form" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-semibold text-white">
                        Confirm Delete
                    </button>
                </form>
            </div>
        </div>
    </dialog>

    <script>
        (() => {
            // Mobile sidebar drawer toggle
            const mobileBtn = document.getElementById('mobile-sidebar-toggle');
            const sidebar = document.getElementById('primary-sidebar');
            if (mobileBtn && sidebar) {
                mobileBtn.addEventListener('click', () => {
                    const isHidden = sidebar.classList.contains('-translate-x-full');
                    sidebar.classList.toggle('-translate-x-full', !isHidden);
                    mobileBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                });
            }

            // Documents sidebar submenu toggle
            const docsToggle = document.getElementById('documents-submenu-toggle');
            const docsSubmenu = document.getElementById('documents-submenu');
            if (docsToggle && docsSubmenu) {
                docsToggle.addEventListener('click', () => {
                    const isHidden = docsSubmenu.classList.toggle('hidden');
                    docsToggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                });
            }

            // Native delete confirmation modal wiring
            const deleteDialog = document.getElementById('delete-confirm-dialog');
            const deleteForm = document.getElementById('delete-dialog-form');
            const deleteLabel = document.getElementById('delete-dialog-label');

            if (deleteDialog && deleteForm && deleteLabel) {
                document.addEventListener('click', (event) => {
                    const trigger = event.target.closest('[data-delete-url]');
                    if (!trigger) return;
                    event.preventDefault();
                    deleteForm.action = trigger.dataset.deleteUrl;
                    deleteLabel.textContent = trigger.dataset.deleteLabel || 'this record';
                    deleteDialog.showModal();
                });

                deleteDialog.addEventListener('close', () => {
                    deleteDialog.returnValue = '';
                });

                if (!('closedBy' in HTMLDialogElement.prototype)) {
                    const outside = (e, dlg) => {
                        const r = dlg.getBoundingClientRect();
                        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                    };
                    let pressedOutside = false;
                    deleteDialog.addEventListener('pointerdown', (e) => { pressedOutside = outside(e, deleteDialog); });
                    deleteDialog.addEventListener('pointerup', (e) => { if (pressedOutside && outside(e, deleteDialog)) deleteDialog.close(); });
                }
            }

            // Conditional popover polyfill for older browsers
            if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
                import('https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js');
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
