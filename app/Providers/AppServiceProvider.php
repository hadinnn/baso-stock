<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\PasswordResetRequest;
use App\Models\TransactionRequest;
use App\Models\User;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('pagination.app');

        $this->defineGates();

        View::composer('components.layouts.app', function ($view) {
            $user = auth()->user();

            $view->with([
                'activeBranch' => BranchContext::current($user),
                'branchOptions' => BranchContext::canSwitch($user) ? Branch::where('is_active', true)->orderBy('name')->get() : collect(),
                'pendingRequestCount' => $user?->isOwner()
                    ? TransactionRequest::withoutGlobalScopes()->where('status', TransactionRequest::STATUS_PENDING)->count()
                        + PasswordResetRequest::where('status', PasswordResetRequest::STATUS_PENDING)->where('expires_at', '>', now())->count()
                    : 0,
            ]);
        });
    }

    /** Hak akses 2 peran: Owner (pengelola utama) dan PIC/Pegawai (pencatat transaksi). */
    private function defineGates(): void
    {
        Gate::define('manage-items', fn (User $u) => $u->isOwner());
        Gate::define('manage-stock', fn (User $u) => $u->isOwner());
        Gate::define('record-transactions', fn (User $u) => $u->isPic());
        Gate::define('view-mutation-report', fn (User $u) => $u->isOwner());
        Gate::define('view-stock-report', fn (User $u) => $u->isOwner() || $u->isPic());
        Gate::define('export-reports', fn (User $u) => $u->isOwner() || $u->isPic());
        Gate::define('manage-users', fn (User $u) => $u->isOwner());
        Gate::define('manage-branches', fn (User $u) => $u->isOwner());
        Gate::define('manage-distributors', fn (User $u) => $u->isOwner());
        Gate::define('request-transaction-change', fn (User $u) => $u->isPic());
        Gate::define('review-transaction-requests', fn (User $u) => $u->isOwner());
        Gate::define('view-transaction-requests', fn (User $u) => $u->isOwner() || $u->isPic());
        Gate::define('view-logs', fn (User $u) => $u->isOwner());
    }
}
