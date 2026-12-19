<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\TimeLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Blade::directive('hours', fn ($e) => "<?php echo \\App\\Models\\TimeLog::format({$e}); ?>");

        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            if (! $user) {
                return;
            }
            $view->with([
                'unreadCount' => $user->unreadNotifications()->count(),
                'runningTimer' => $user->timer()->with('project')->first(),
                'navProjects' => Project::visibleTo($user)->where('is_archived', false)->where('is_template', false)
                    ->where('status', 'active')->orderBy('name')->limit(12)->get(['projects.id', 'projects.name', 'projects.color', 'projects.key']),
            ]);
        });
    }
}
