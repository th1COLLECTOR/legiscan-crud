@extends('layouts.app')

@section('title', 'Settings & Offline Backup')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Settings &amp; SQLite Offline Backup</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Local storage diagnostics, symlink verification, and offline JSON export for the Municipality of Sulop archive.
            </p>
        </div>

        @if($canBackup)
            <a href="{{ route('records.backup.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition">
                Download SQLite JSON Snapshot
            </a>
        @else
            <span class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 px-3.5 py-2 text-xs font-semibold text-slate-500">
                Backup Export Restricted for {{ $roleMeta['label'] }}
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Database Engine</div>
            <div class="text-lg font-bold text-forest-800 mt-1">SQLite (Offline)</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $sqliteSizeKb }} KB on disk</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Legislative Records</div>
            <div class="text-lg font-bold text-slate-900 mt-1 tabular-nums">{{ $recordCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Indexed in SQLite</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Stored Document Files</div>
            <div class="text-lg font-bold text-slate-900 mt-1 tabular-nums">{{ $attachmentCount }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $storageSizeKb }} KB in public/storage</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <div class="text-xs font-semibold text-slate-500">Storage Symlink Status</div>
            <div class="text-lg font-bold {{ $storageLinked ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                {{ $storageLinked ? 'Linked & Ready' : 'Missing Link' }}
            </div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $auditCount }} Audit events stored</div>
        </div>
    </div>

    <section class="rounded-2xl bg-white border border-slate-200/90 p-5 shadow-sm space-y-3">
        <h2 class="text-sm font-bold text-slate-900">Offline Environment Details</h2>
        <dl class="divide-y divide-slate-100 text-xs">
            <div class="py-2.5 flex flex-wrap justify-between gap-4">
                <dt class="text-slate-500 font-medium">SQLite Database Path</dt>
                <dd class="font-mono text-slate-800">{{ $sqlitePath }}</dd>
            </div>
            <div class="py-2.5 flex flex-wrap justify-between gap-4">
                <dt class="text-slate-500 font-medium">PHP / Laravel Runtime</dt>
                <dd class="font-semibold text-slate-800">PHP {{ PHP_VERSION }} &bull; Laravel {{ app()->version() }}</dd>
            </div>
            <div class="py-2.5 flex flex-wrap justify-between gap-4">
                <dt class="text-slate-500 font-medium">Duplicate Engine</dt>
                <dd class="font-semibold text-emerald-700">SHA-256 hash_file() + Exact (Type + Number + Series Year)</dd>
            </div>
        </dl>
    </section>
@endsection
