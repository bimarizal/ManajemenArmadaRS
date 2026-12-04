<?php

namespace App\Providers;

use App\Models\Driver;
use App\Models\FuelLog;
use App\Models\ProblemReport;
use App\Models\ServiceRecord;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use App\Models\VehicleUsage;
use App\Policies\DriverPolicy;
use App\Policies\FuelLogPolicy;
use App\Policies\ProblemReportPolicy;
use App\Policies\ServiceRecordPolicy;
use App\Policies\ServiceRequestPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehicleDocumentPolicy;
use App\Policies\VehiclePolicy;
use App\Policies\VehicleUsagePolicy;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Driver::class, DriverPolicy::class);
        Gate::policy(FuelLog::class, FuelLogPolicy::class);
        Gate::policy(VehicleUsage::class, VehicleUsagePolicy::class);
        Gate::policy(ProblemReport::class, ProblemReportPolicy::class);
        Gate::policy(ServiceRequest::class, ServiceRequestPolicy::class);
        Gate::policy(ServiceRecord::class, ServiceRecordPolicy::class);
        Gate::policy(VehicleDocument::class, VehicleDocumentPolicy::class);

        Gate::define('manage-users', fn (User $user) => $user->can('users.manage'));
        Gate::define('manage-settings', fn (User $user) => $user->can('settings.manage'));
        Gate::define('view-audit', fn (User $user) => $user->can('audit.view'));
        Gate::define('view-all-reports', fn (User $user) => $user->can('reports.view'));
        Gate::define('approve-service', fn (User $user) => $user->can('services.approve'));
        Gate::define('verify-fuel', fn (User $user) => $user->can('fuel.verify'));

        Blade::if('role', function (string ...$roles) {
            return auth()->check() && auth()->user()->hasAnyRole($roles);
        });
    }
}
