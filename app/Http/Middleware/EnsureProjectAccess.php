<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;

class EnsureProjectAccess
{
    public function handle(Request $request, Closure $next)
    {
        $project = $request->route('project');
        if ($project instanceof Project) {
            abort_unless($project->canView($request->user()), 404);
            $request->attributes->set('project_role', $project->roleFor($request->user()));
        }

        return $next($request);
    }
}
