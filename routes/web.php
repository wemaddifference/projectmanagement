<?php

use App\Http\Controllers\{AttachmentController, AuthController, BugController, CalendarController, CommentController,
    DashboardController, DocumentController, EventController, ExpenseController, InvoiceController, MemberController,
    MilestoneController, NotificationController, PageController, ProfileController, ProjectController, ReportController,
    SearchController, StatusController, TaskController, TaskListController, TimeLogController, TopicController, UserController};
use App\Models\ProjectGroup;
use App\Http\Controllers\Crm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('my-work', [DashboardController::class, 'myWork'])->name('my-work');
    Route::get('search', SearchController::class)->name('search');
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('timesheets', [TimeLogController::class, 'mine'])->name('timesheets');
    Route::post('timer/start', [TimeLogController::class, 'startTimer'])->name('timer.start');
    Route::post('timer/stop', [TimeLogController::class, 'stopTimer'])->name('timer.stop');
    Route::post('timer/discard', [TimeLogController::class, 'discardTimer'])->name('timer.discard');

    Route::get('reports', [ReportController::class, 'portal'])->name('reports');
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::post('project-groups', function (Request $r) {
        abort_unless($r->user()->canCreateProjects(), 403);
        $d = $r->validate(['name' => 'required|string|max:100']);
        ProjectGroup::create($d + ['portal_id' => $r->user()->portal_id]);

        return back()->with('success', 'Group created.');
    })->name('project-groups.store');
    Route::delete('project-groups/{group}', function (Request $r, int $group) {
        abort_unless($r->user()->canCreateProjects(), 403);
        ProjectGroup::where('portal_id', $r->user()->portal_id)->where('id', $group)->delete();

        return back()->with('success', 'Group removed.');
    })->name('project-groups.destroy');

    Route::resource('events', EventController::class)->only(['store', 'update', 'destroy']);
    Route::post('comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');


    // ---- CRM (staff only) ----
    Route::prefix('crm')->name('crm.')->middleware('staff')->group(function () {
        Route::get('/', [Crm\DashboardController::class, 'index'])->name('dashboard');
        Route::post('leads/import', [Crm\LeadController::class, 'import'])->name('leads.import');
        Route::post('leads/{lead}/convert', [Crm\LeadController::class, 'convert'])->name('leads.convert');
        Route::resource('leads', Crm\LeadController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::resource('contacts', Crm\ContactController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::resource('accounts', Crm\AccountController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('deals/{deal}/move', [Crm\DealController::class, 'move'])->name('deals.move');
        Route::post('deals/{deal}/project', [Crm\DealController::class, 'toProject'])->name('deals.project');
        Route::resource('deals', Crm\DealController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::get('activities', [Crm\ActivityController::class, 'index'])->name('activities.index');
        Route::post('activities', [Crm\ActivityController::class, 'store'])->name('activities.store');
        Route::post('activities/{activity}/toggle', [Crm\ActivityController::class, 'toggle'])->name('activities.toggle');
        Route::delete('activities/{activity}', [Crm\ActivityController::class, 'destroy'])->name('activities.destroy');
        Route::get('stages', [Crm\StageController::class, 'index'])->name('stages.index');
        Route::post('stages', [Crm\StageController::class, 'store'])->name('stages.store');
        Route::put('stages/{stage}', [Crm\StageController::class, 'update'])->name('stages.update');
        Route::delete('stages/{stage}', [Crm\StageController::class, 'destroy'])->name('stages.destroy');
        Route::get('export/{type}', Crm\ExportController::class)->name('export');
    });

    Route::resource('projects', ProjectController::class)->only(['index', 'store', 'show', 'edit', 'update', 'destroy'])
        ->middleware('project.access');

    Route::prefix('projects/{project}')->name('projects.')->middleware('project.access')->scopeBindings()->group(function () {
        Route::post('clone', [ProjectController::class, 'clone'])->name('clone');
        Route::post('save-template', [ProjectController::class, 'saveTemplate'])->name('save-template');
        Route::post('archive', [ProjectController::class, 'archive'])->name('archive');

        Route::resource('milestones', MilestoneController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('milestones/{milestone}/toggle', [MilestoneController::class, 'toggle'])->name('milestones.toggle');
        Route::resource('task-lists', TaskListController::class)->parameters(['task-lists' => 'taskList'])->only(['store', 'update', 'destroy']);

        Route::post('tasks/bulk', [TaskController::class, 'bulk'])->name('tasks.bulk');
        Route::resource('tasks', TaskController::class);
        Route::post('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
        Route::post('tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
        Route::post('tasks/{task}/duplicate', [TaskController::class, 'duplicate'])->name('tasks.duplicate');
        Route::post('tasks/{task}/dependencies', [TaskController::class, 'addDependency'])->name('tasks.dependencies.store');
        Route::delete('tasks/{task}/dependencies/{dependency}', [TaskController::class, 'removeDependency'])->name('tasks.dependencies.destroy');

        Route::resource('bugs', BugController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::get('timesheet', [TimeLogController::class, 'index'])->name('timesheet');
        Route::post('time-logs', [TimeLogController::class, 'store'])->name('time-logs.store');
        Route::put('time-logs/{timeLog}', [TimeLogController::class, 'update'])->name('time-logs.update');
        Route::delete('time-logs/{timeLog}', [TimeLogController::class, 'destroy'])->name('time-logs.destroy');
        Route::post('time-logs/{timeLog}/approval', [TimeLogController::class, 'approve'])->name('time-logs.approval');

        Route::get('calendar', [CalendarController::class, 'project'])->name('calendar');

        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('documents/{document}/download/{version?}', [DocumentController::class, 'download'])->name('documents.download');
        Route::post('documents/{document}/versions', [DocumentController::class, 'version'])->name('documents.versions');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
        Route::post('folders', [DocumentController::class, 'storeFolder'])->name('folders.store');
        Route::delete('folders/{folder}', [DocumentController::class, 'destroyFolder'])->name('folders.destroy');

        Route::resource('forums', TopicController::class)->names('topics')->parameters(['forums' => 'topic'])->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::resource('pages', PageController::class)->except(['edit'])->names('pages');
        Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');

        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);

        Route::get('people', [MemberController::class, 'index'])->name('members.index');
        Route::post('people', [MemberController::class, 'store'])->name('members.store');
        Route::put('people/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('people/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

        Route::post('statuses', [StatusController::class, 'store'])->name('statuses.store');
        Route::post('statuses/reorder', [StatusController::class, 'reorder'])->name('statuses.reorder');
        Route::put('statuses/{status}', [StatusController::class, 'update'])->name('statuses.update');
        Route::delete('statuses/{status}', [StatusController::class, 'destroy'])->name('statuses.destroy');

        Route::get('reports', [ReportController::class, 'project'])->name('reports');
        Route::get('reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
    });
});
