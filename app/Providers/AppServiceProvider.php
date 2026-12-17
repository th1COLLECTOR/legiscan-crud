<?php

namespace App\Providers;

use App\Models\Record;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.app', 'records.*', 'records.*.*', 'errors.*'], function (BladeView $view): void {
            $user = Auth::user();
            $activeRole = $user instanceof User ? $user->role : User::ROLE_COUNCIL;
            $roleMeta = User::ROLES[$activeRole] ?? User::ROLES[User::ROLE_COUNCIL];

            $matrix = collect(RolePermission::matrix())->keyBy('key');
            $allows = static fn (string $cap): bool => $user instanceof User && (bool) ($matrix[$cap][$activeRole] ?? false);

            $isCouncil = $user instanceof User && $user->isCouncil();
            $alertCount = (! $isCouncil && Schema::hasTable('records')) ? Record::activeAlerts()->count() : 0;

            $view->with([
                'currentUser' => $user,
                'roles' => User::ROLES,
                'activeRole' => $activeRole,
                'roleMeta' => $roleMeta,
                'isAdmin' => $user instanceof User && $user->isAdmin(),
                'isSecretariat' => $user instanceof User && $user->isSecretariat(),
                'isCouncil' => $isCouncil,
                'canDashboard' => $allows('dashboard'),
                'canViewArchive' => $allows('archive_view'),
                'canPrintReports' => $allows('reports_print'),
                'canEncode' => $allows('encode_upload'),
                'canVerify' => $allows('split_verify'),
                'canResolveErratum' => $allows('erratum_duplicates'),
                'canDelete' => $allows('delete_records'),
                'canAudit' => $user instanceof User && $user->isAdmin(),
                'canBackup' => $user instanceof User && $user->isAdmin(),
                'canWrite' => $user instanceof User && ! $user->isCouncil() && RolePermission::canWrite($activeRole),
                'alertCount' => $alertCount,
            ]);
        });
    }
}
