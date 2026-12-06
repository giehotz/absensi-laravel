<?php

namespace App\Providers;

use App\Models\AttendanceSetting;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
use App\Policies\CbtQuestionBankPolicy;
use App\Policies\CbtRecapPolicy;
use App\Policies\CbtSchedulePolicy;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists(app_path('Helpers/LetterheadHelper.php'))) {
            require_once app_path('Helpers/LetterheadHelper.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));
        Gate::policy(CbtQuestionBank::class, CbtQuestionBankPolicy::class);
        Gate::policy(CbtRecap::class, CbtRecapPolicy::class);
        Gate::policy(CbtSchedule::class, CbtSchedulePolicy::class);

        View::composer(['layouts.*', 'auth.*', 'welcome'], function ($view) {
            static $setting = false;
            if ($setting === false) {
                try {
                    $setting = Schema::hasTable('attendance_settings') ? AttendanceSetting::first() : null;
                } catch (\Throwable $e) {
                    $setting = null;
                }
            }
            $view->with('schoolSetting', $setting);
        });
    }
}
