@extends('layouts.app')

@section('title', '403 — Access Denied')

@section('content')
    <div class="mx-auto max-w-xl rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-sm mt-8">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-rose-700" aria-hidden="true">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>

        <p class="text-xs font-bold uppercase tracking-widest text-rose-600">HTTP 403 &bull; Access Denied</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Restricted Resource</h1>
        <p class="mt-2 text-sm text-slate-600">
            {{ $exception?->getMessage() ?: 'Your current role does not have permission to view or perform this action.' }}
        </p>

        @if(auth()->check())
            <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs text-slate-600">
                <span>Signed in as <strong>{{ auth()->user()->name }}</strong></span>
                <span class="rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ auth()->user()->roleMeta()['badge'] }}">
                    {{ auth()->user()->roleShortLabel() }}
                </span>
            </div>
        @endif

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('dashboard') }}" class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                Return to Dashboard
            </a>
            <a href="{{ route('records.archive') }}" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 transition">
                Search &amp; Archive
            </a>
        </div>
    </div>
@endsection
