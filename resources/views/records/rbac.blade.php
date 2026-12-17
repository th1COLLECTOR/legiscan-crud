@extends('layouts.app')

@section('title', 'Users & Roles (RBAC)')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Users &amp; Role-Based Access Control (RBAC)</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Manage user accounts, assign system roles, activate or deactivate access, and configure capability permissions.
            </p>
        </div>

        <button
            type="button"
            id="open-create-user-modal"
            class="inline-flex items-center gap-1.5 rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition"
        >
            <span>+ Add User Account</span>
        </button>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900" role="alert">
            <p class="font-bold mb-1">Please fix the following validation errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Role & Account Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-semibold text-slate-500">Total User Accounts</p>
            <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $users->count() }}</p>
            <p class="text-[11px] text-emerald-700 font-medium mt-1">{{ $users->where('is_active', true)->count() }} active</p>
        </section>

        @foreach($roleOptions as $key => $info)
            <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-500">{{ $info['label'] }}</p>
                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $info['badge'] }}">{{ $info['subtitle'] }}</span>
                </div>
                <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ $users->where('role', $key)->count() }}</p>
                <p class="text-[11px] text-slate-500 mt-1">
                    @if($key === 'admin')
                        Full CRUD, Audit, RBAC &amp; Backup
                    @elseif($key === 'secretariat')
                        Encode, edit, verify &amp; erratum holds
                    @else
                        Read-only dashboard, archive &amp; reports
                    @endif
                </p>
            </section>
        @endforeach
    </div>

    <!-- User Accounts Directory -->
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 id="users-table-heading" class="text-sm font-bold text-slate-900">User Accounts Directory</h2>
                <p class="text-xs text-slate-500">Create accounts, reassign roles, or activate/deactivate access immediately</p>
            </div>
            <span class="text-xs font-semibold text-slate-500">{{ $users->count() }} {{ \Illuminate\Support\Str::plural('account', $users->count()) }}</span>
        </div>

        <div tabindex="0" role="region" aria-labelledby="users-table-heading" class="table-wrapper">
            <table class="compact-responsive-table w-full text-left border-collapse text-xs">
                <caption class="visually-hidden">Registered system users and their assigned RBAC roles</caption>
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500">
                        <th scope="col" class="py-3 px-4">User</th>
                        <th scope="col" class="py-3 px-4">Role</th>
                        <th scope="col" class="py-3 px-4">Status</th>
                        <th scope="col" class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $account)
                        @php
                            $meta = $account->roleMeta();
                            $isSelf = $currentUser && $account->id === $currentUser->id;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td data-label="User" class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <span class="h-8 w-8 rounded-full bg-forest-800/10 text-forest-900 font-bold text-xs flex items-center justify-center shrink-0" aria-hidden="true">
                                        {{ strtoupper(substr($account->name, 0, 2)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                            <span>{{ $account->name }}</span>
                                            @if($isSelf)
                                                <span class="rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[10px] font-bold">You</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500">{{ $account->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Role" class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $meta['badge'] }}">
                                    {{ $meta['full'] }}
                                </span>
                            </td>
                            <td data-label="Status" class="py-3 px-4 whitespace-nowrap">
                                @if($account->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-0.5 text-[11px] font-semibold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 px-2.5 py-0.5 text-[11px] font-semibold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500" aria-hidden="true"></span>
                                        Deactivated
                                    </span>
                                @endif
                            </td>
                            <td data-label="Actions" class="actions-cell py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap items-center justify-end gap-3">
                                    <button
                                        type="button"
                                        class="open-edit-user-modal inline-flex items-center gap-1 text-sky-700 hover:text-sky-900 font-semibold"
                                        data-update-url="{{ route('rbac.users.update', $account) }}"
                                        data-user-name="{{ $account->name }}"
                                        data-user-email="{{ $account->email }}"
                                        data-user-role="{{ $account->role }}"
                                        data-is-self="{{ $isSelf ? '1' : '0' }}"
                                    >
                                        @include('records.partials.action-icon', ['icon' => 'edit'])
                                        <span>Edit / Role</span>
                                    </button>

                                    @if(! $isSelf)
                                        <form action="{{ route('rbac.users.toggle-active', $account) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center gap-1 font-semibold {{ $account->is_active ? 'text-amber-700 hover:text-amber-900' : 'text-emerald-700 hover:text-emerald-900' }}"
                                            >
                                                <span>{{ $account->is_active ? 'Deactivate' : 'Activate' }}</span>
                                            </button>
                                        </form>

                                        <button
                                            type="button"
                                            class="open-delete-user-modal inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 font-semibold"
                                            data-delete-url="{{ route('rbac.users.destroy', $account) }}"
                                            data-user-name="{{ $account->name }}"
                                            data-user-email="{{ $account->email }}"
                                        >
                                            @include('records.partials.action-icon', ['icon' => 'delete'])
                                            <span>Delete</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 px-4 text-center text-slate-400">No user accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Role Permissions Matrix -->
    <section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
        <form id="rbac-reset-form" action="{{ route('records.rbac.reset') }}" method="POST" class="hidden">
            @csrf
        </form>

        <form action="{{ route('records.rbac.update') }}" method="POST">
            @csrf
            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 id="rbac-table-heading" class="text-sm font-bold text-slate-900">Role Permissions Matrix</h2>
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 px-2.5 py-0.5 text-[11px] font-semibold">
                        Administrator Control
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        form="rbac-reset-form"
                        class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 transition"
                    >
                        Reset Defaults
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-1.5 text-xs font-semibold text-white shadow-sm transition"
                    >
                        Save Permissions
                    </button>
                </div>
            </div>

            <div tabindex="0" role="region" aria-labelledby="rbac-table-heading" class="table-wrapper">
                <table class="compact-responsive-table w-full text-left border-collapse text-xs">
                    <caption class="visually-hidden">Permissions matrix across System Administrator, SB Secretary / Secretariat, and Council Member</caption>
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase text-slate-500">
                            <th scope="col" class="py-3 px-4">Module / Capability</th>
                            <th scope="col" class="py-3 px-4 text-center">System Administrator</th>
                            <th scope="col" class="py-3 px-4 text-center">SB Secretary / Secretariat</th>
                            <th scope="col" class="py-3 px-4 text-center">Council Member (Viewer)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($permissionsMatrix as $row)
                            @php
                                $isAdminOnlyCap = in_array($row['key'], \App\Models\RolePermission::ADMIN_ONLY_CAPABILITIES, true);
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td data-label="Capability" class="py-3 px-4 font-semibold text-slate-800">{{ $row['module'] }}</td>
                                @foreach(['admin' => 'System Administrator', 'secretariat' => 'SB Secretary / Secretariat', 'council' => 'Council Member'] as $col => $colLabel)
                                    @php
                                        $isLocked = $col === 'admin'
                                            || $isAdminOnlyCap
                                            || ($col === 'council' && in_array($row['key'], ['encode_upload', 'split_verify', 'erratum_duplicates', 'delete_records'], true));
                                    @endphp
                                    <td data-label="{{ $colLabel }}" class="py-3 px-4 text-center">
                                        @if($isLocked)
                                            @if($row[$col])
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 px-2.5 py-0.5 font-semibold">Allowed</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-200 text-slate-500 px-2.5 py-0.5 font-semibold">Restricted</span>
                                            @endif
                                        @else
                                            <label class="rbac-switch-pill inline-flex items-center gap-2 rounded-full border px-3 py-1 cursor-pointer select-none transition {{ $row[$col] ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-slate-100 border-slate-200 text-slate-500' }}">
                                                <input
                                                    type="checkbox"
                                                    switch
                                                    name="permissions[{{ $row['key'] }}][{{ $col }}]"
                                                    value="1"
                                                    @checked($row[$col])
                                                    aria-label="{{ $row['module'] }} for {{ $colLabel }}"
                                                    class="rbac-switch-input h-3.5 w-3.5 cursor-pointer accent-[#185939]"
                                                >
                                                <span class="rbac-switch-text font-semibold">{{ $row[$col] ? 'Allowed' : 'Restricted' }}</span>
                                            </label>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>Admin-exclusive system modules and Council Member read-only boundaries remain enforced by Route RoleMiddleware.</span>
                <button
                    type="submit"
                    class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-1.5 text-xs font-semibold text-white shadow-sm transition"
                >
                    Save Permissions
                </button>
            </div>
        </form>
    </section>

    <!-- CREATE USER MODAL -->
    <dialog
        id="create-user-dialog"
        closedby="any"
        aria-labelledby="create-user-title"
        class="no-print rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl max-w-md w-[92vw] m-auto"
    >
        <form action="{{ route('rbac.users.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 id="create-user-title" class="text-base font-bold text-slate-900">Create User Account</h2>
                <button type="button" data-close-dialog="create-user-dialog" class="text-xs font-semibold text-slate-400 hover:text-slate-700">Close</button>
            </div>

            <div>
                <label for="create-user-name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                <input id="create-user-name" name="name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="e.g. Hon. Elena R. Gomez">
            </div>

            <div>
                <label for="create-user-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                <input id="create-user-email" name="email" type="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="user@sulop.gov.ph">
            </div>

            <div>
                <label for="create-user-role" class="block text-xs font-semibold text-slate-700 mb-1">Assigned Role</label>
                <select id="create-user-role" name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    @foreach($roleOptions as $key => $info)
                        <option value="{{ $key }}">{{ $info['full'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="create-user-password" class="block text-xs font-semibold text-slate-700 mb-1">Initial Password (min 6 chars)</label>
                <input id="create-user-password" name="password" type="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Enter password">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-dialog="create-user-dialog" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">Cancel</button>
                <button type="submit" class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white">Create User</button>
            </div>
        </form>
    </dialog>

    <!-- EDIT USER MODAL -->
    <dialog
        id="edit-user-dialog"
        closedby="any"
        aria-labelledby="edit-user-title"
        class="no-print rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl max-w-md w-[92vw] m-auto"
    >
        <form id="edit-user-form" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 id="edit-user-title" class="text-base font-bold text-slate-900">Edit User &amp; Role</h2>
                <button type="button" data-close-dialog="edit-user-dialog" class="text-xs font-semibold text-slate-400 hover:text-slate-700">Close</button>
            </div>

            <div>
                <label for="edit-user-name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                <input id="edit-user-name" name="name" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label for="edit-user-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                <input id="edit-user-email" name="email" type="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label for="edit-user-role" class="block text-xs font-semibold text-slate-700 mb-1">Assigned Role</label>
                <select id="edit-user-role" name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    @foreach($roleOptions as $key => $info)
                        <option value="{{ $key }}">{{ $info['full'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="edit-user-password" class="block text-xs font-semibold text-slate-700 mb-1">New Password (leave blank to keep current)</label>
                <input id="edit-user-password" name="password" type="password" minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Optional">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" data-close-dialog="edit-user-dialog" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">Cancel</button>
                <button type="submit" class="rounded-lg bg-forest-700 hover:bg-forest-800 px-4 py-2 text-xs font-semibold text-white">Save Changes</button>
            </div>
        </form>
    </dialog>

    <!-- Delete User Account (2-Step Confirmation Modal) -->
    <dialog
        id="delete-user-dialog"
        closedby="any"
        aria-labelledby="delete-user-title"
        class="no-print rounded-2xl border border-rose-200 bg-white p-0 shadow-2xl max-w-md w-[92vw] m-auto"
    >
        <form id="delete-user-form" action="" method="POST" class="p-6 space-y-4">
            @csrf
            @method('DELETE')
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 id="delete-user-title" class="text-base font-bold text-rose-800">Delete User Account</h2>
                <button type="button" data-close-dialog="delete-user-dialog" class="text-xs font-semibold text-slate-400 hover:text-slate-700">Close</button>
            </div>

            <!-- Step 1 -->
            <div id="delete-user-step-1" class="space-y-4">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-950 space-y-1">
                    <div class="font-bold">Step 1 of 2 &mdash; Initial Confirmation</div>
                    <p>
                        Are you sure you want to delete the account for
                        <strong id="delete-user-name-1"></strong>
                        (<span id="delete-user-email-1" class="font-mono"></span>)?
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" data-close-dialog="delete-user-dialog" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">Cancel</button>
                    <button type="button" id="delete-user-next-btn" class="rounded-lg bg-amber-600 hover:bg-amber-700 px-4 py-2 text-xs font-semibold text-white">Continue &rarr;</button>
                </div>
            </div>

            <!-- Step 2 -->
            <div id="delete-user-step-2" class="hidden space-y-4">
                <div class="rounded-xl border border-rose-300 bg-rose-50 p-3 text-xs text-rose-950 space-y-1">
                    <div class="font-bold">Step 2 of 2 &mdash; Final Confirmation</div>
                    <p>
                        This will permanently remove <strong id="delete-user-name-2"></strong> from the SQLite database. This action cannot be undone.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" id="delete-user-back-btn" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700">&larr; Back</button>
                    <button type="submit" class="rounded-lg bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-semibold text-white">Confirm Delete Account</button>
                </div>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
<script>
    (() => {
        const createDialog = document.getElementById('create-user-dialog');
        const openCreateBtn = document.getElementById('open-create-user-modal');
        if (createDialog && openCreateBtn) {
            openCreateBtn.addEventListener('click', () => createDialog.showModal());
        }

        const editDialog = document.getElementById('edit-user-dialog');
        const editForm = document.getElementById('edit-user-form');
        const editName = document.getElementById('edit-user-name');
        const editEmail = document.getElementById('edit-user-email');
        const editRole = document.getElementById('edit-user-role');
        const editPassword = document.getElementById('edit-user-password');

        document.querySelectorAll('.open-edit-user-modal').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!editDialog || !editForm) return;
                editForm.action = btn.dataset.updateUrl || '';
                editName.value = btn.dataset.userName || '';
                editEmail.value = btn.dataset.userEmail || '';
                editRole.value = btn.dataset.userRole || 'council';
                editPassword.value = '';
                editDialog.showModal();
            });
        });

        const deleteDialog = document.getElementById('delete-user-dialog');
        const deleteForm = document.getElementById('delete-user-form');
        const deleteStep1 = document.getElementById('delete-user-step-1');
        const deleteStep2 = document.getElementById('delete-user-step-2');
        const deleteNextBtn = document.getElementById('delete-user-next-btn');
        const deleteBackBtn = document.getElementById('delete-user-back-btn');

        document.querySelectorAll('.open-delete-user-modal').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!deleteDialog || !deleteForm) return;
                const name = btn.dataset.userName || 'this user';
                const email = btn.dataset.userEmail || '';

                deleteForm.action = btn.dataset.deleteUrl || '';
                document.getElementById('delete-user-name-1').textContent = name;
                document.getElementById('delete-user-email-1').textContent = email;
                document.getElementById('delete-user-name-2').textContent = name;

                deleteStep1.classList.remove('hidden');
                deleteStep2.classList.add('hidden');
                deleteDialog.showModal();
            });
        });

        deleteNextBtn?.addEventListener('click', () => {
            deleteStep1?.classList.add('hidden');
            deleteStep2?.classList.remove('hidden');
        });

        deleteBackBtn?.addEventListener('click', () => {
            deleteStep2?.classList.add('hidden');
            deleteStep1?.classList.remove('hidden');
        });

        document.querySelectorAll('[data-close-dialog]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById(btn.dataset.closeDialog)?.close();
            });
        });

        document.querySelectorAll('.rbac-switch-input').forEach((input) => {
            input.addEventListener('change', () => {
                const pill = input.closest('.rbac-switch-pill');
                const label = pill?.querySelector('.rbac-switch-text');
                if (!pill || !label) return;

                if (input.checked) {
                    label.textContent = 'Allowed';
                    pill.classList.remove('bg-slate-100', 'border-slate-200', 'text-slate-500');
                    pill.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                } else {
                    label.textContent = 'Restricted';
                    pill.classList.remove('bg-emerald-50', 'border-emerald-200', 'text-emerald-700');
                    pill.classList.add('bg-slate-100', 'border-slate-200', 'text-slate-500');
                }
            });
        });

        if (!('switch' in HTMLInputElement.prototype)) {
            import('https://unpkg.com/input-switch-polyfill').catch(() => {});
        }
    })();
</script>
@endpush
