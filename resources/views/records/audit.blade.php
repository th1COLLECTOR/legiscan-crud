@extends('layouts.app')

@section('title', 'Audit Trail')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">System Audit Trail</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Offline chronological activity log of legislative encoding, erratum holds, duplicate alerts, role changes, and backups.
            </p>
        </div>
        <span class="rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-3 py-1 text-xs font-semibold">
            {{ $logs->count() }} Logged Events
        </span>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200/90 p-4 shadow-sm">
        <search>
            <form action="{{ route('records.audit') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="audit-action" class="block text-xs font-semibold text-slate-700 mb-1">Action Type</label>
                    <select id="audit-action" name="action" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Actions</option>
                        @foreach($actions as $action)
                            <option value="{{ $action }}" @selected($actionFilter === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="audit-role" class="block text-xs font-semibold text-slate-700 mb-1">Actor Role</label>
                    <select id="audit-role" name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700">
                        <option value="">All Roles</option>
                        @foreach($actors as $actor)
                            <option value="{{ $actor }}" @selected($roleFilter === $actor)>{{ $actor }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-lg bg-forest-800 hover:bg-forest-700 text-white text-xs font-semibold px-4 py-2 transition">
                    Filter Log
                </button>

                @if($actionFilter !== '' || $roleFilter !== '')
                    <a href="{{ route('records.audit') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800 underline py-2">
                        Reset
                    </a>
                @endif
            </form>
        </search>
    </div>

    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100">
            <h2 id="audit-table-heading" class="text-sm font-bold text-slate-900">Action History</h2>
        </div>

        <div tabindex="0" role="region" aria-labelledby="audit-table-heading" class="table-wrapper">
            <table class="compact-responsive-table w-full text-left border-collapse text-xs">
                <caption class="visually-hidden">Audit trail of user and system events</caption>
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500">
                        <th scope="col" class="py-3 px-3 whitespace-nowrap">Timestamp</th>
                        <th scope="col" class="py-3 px-3 whitespace-nowrap">Action</th>
                        <th scope="col" class="py-3 px-3 whitespace-nowrap">Actor Role</th>
                        <th scope="col" class="py-3 px-3 whitespace-nowrap">Measure</th>
                        <th scope="col" class="py-3 px-3">Event Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td data-label="Timestamp" class="py-3 px-3 whitespace-nowrap text-slate-500">
                                {{ $log->created_at?->format('M d, Y h:i A') }}
                            </td>
                            <td data-label="Action" class="py-3 px-3 whitespace-nowrap">
                                <span class="rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5 font-semibold text-slate-800">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td data-label="Actor Role" class="py-3 px-3 whitespace-nowrap font-medium text-slate-700">{{ $log->actor_role }}</td>
                            <td data-label="Measure" class="py-3 px-3 whitespace-nowrap font-semibold text-forest-800">{{ $log->document_label ?: 'System' }}</td>
                            <td data-label="Details" class="py-3 px-3 text-slate-600">{{ $log->details }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">No audit log events recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
