<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Project $web;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->web = Project::where('key', 'WEB')->first();
    }

    private function u(string $e): User
    {
        return User::where('email', $e)->first();
    }

    private function url(string $suffix = ''): string
    {
        return "/projects/{$this->web->id}".$suffix;
    }

    public function test_project_creation_and_permissions(): void
    {
        $admin = $this->u('admin@example.com');
        $this->actingAs($admin)->post('/projects', ['name' => 'Brand New', 'members' => [$this->u('sam@example.com')->id]])->assertRedirect();
        $p = Project::where('name', 'Brand New')->first();
        $this->assertNotNull($p);
        $this->assertSame(4, $p->statuses()->count());
        $this->assertSame('member', $p->members()->where('users.id', $this->u('sam@example.com')->id)->first()->pivot->role);

        $this->actingAs($this->u('sam@example.com'))->post('/projects', ['name' => 'Nope'])->assertForbidden();
        $this->actingAs($this->u('sam@example.com'))->put("/projects/{$this->web->id}", ['name' => 'x', 'status' => 'active'])->assertForbidden();
    }

    public function test_task_numbering_assignees_and_toggle(): void
    {
        $priya = $this->u('priya@example.com');
        $before = $this->web->fresh()->task_seq;
        $this->actingAs($priya)->post($this->url('/tasks'), ['name' => 'New thing', 'assignees' => [$this->u('sam@example.com')->id, $this->u('client@example.com')->id]])->assertRedirect();
        $task = Task::where('name', 'New thing')->first();
        $this->assertSame($before + 1, $task->number);
        $this->assertCount(1, $task->assignees, 'client members cannot be assigned');

        $this->actingAs($priya)->post($this->url("/tasks/{$task->id}/toggle"));
        $this->assertTrue($task->fresh()->load('status')->is_closed);
        $this->actingAs($priya)->post($this->url("/tasks/{$task->id}/toggle"));
        $this->assertFalse($task->fresh()->load('status')->is_closed);
    }

    public function test_recurring_task_spawns_next_occurrence(): void
    {
        $priya = $this->u('priya@example.com');
        $t = Task::where('project_id', $this->web->id)->whereNotNull('recurrence')->first();
        $count = Task::where('project_id', $this->web->id)->count();
        $this->actingAs($priya)->post($this->url("/tasks/{$t->id}/toggle"));
        $this->assertSame($count + 1, Task::where('project_id', $this->web->id)->count());
        $next = Task::where('project_id', $this->web->id)->orderByDesc('id')->first();
        $this->assertEquals($t->due_date->copy()->addWeek()->toDateString(), $next->due_date->toDateString());
    }

    public function test_blocked_tasks_and_cycle_detection(): void
    {
        $priya = $this->u('priya@example.com');
        $qa = Task::where('name', 'Cross-browser QA pass')->first();
        $golive = Task::where('name', 'like', 'Go-live%')->first();
        $this->assertTrue($golive->isBlocked());

        $this->actingAs($priya)->post($this->url("/tasks/{$golive->id}/toggle"))->assertSessionHas('error');
        $this->assertFalse($golive->fresh()->load('status')->is_closed);

        // qa -> depends on golive would create a cycle (golive depends on qa)
        $this->actingAs($priya)->post($this->url("/tasks/{$qa->id}/dependencies"), ['depends_on_id' => $golive->id])->assertSessionHas('error');
        $this->assertFalse($qa->dependencies()->where('tasks.id', $golive->id)->exists());
        $this->actingAs($priya)->post($this->url("/tasks/{$qa->id}/dependencies"), ['depends_on_id' => $qa->id])->assertSessionHas('error');
    }

    public function test_kanban_move_gantt_update_and_bulk(): void
    {
        $priya = $this->u('priya@example.com');
        $t = Task::where('name', 'Contact & lead forms')->first();
        $inProgress = $this->web->statuses()->where('name', 'In Progress')->first();
        $this->actingAs($priya)->postJson($this->url("/tasks/{$t->id}/move"), ['status_id' => $inProgress->id])->assertOk();
        $this->assertSame($inProgress->id, $t->fresh()->status_id);

        $this->actingAs($priya)->putJson($this->url("/tasks/{$t->id}"), ['start_date' => '2030-01-01', 'due_date' => '2030-01-05'])->assertOk();
        $this->assertSame('2030-01-05', $t->fresh()->due_date->toDateString());
        $this->assertSame('Contact & lead forms', $t->fresh()->name, 'partial update keeps other fields');

        $ids = Task::where('project_id', $this->web->id)->limit(3)->pluck('id')->all();
        $this->actingAs($priya)->post($this->url('/tasks/bulk'), ['ids' => $ids, 'action' => 'priority', 'value' => 'low']);
        $this->assertSame(3, Task::whereIn('id', $ids)->where('priority', 'low')->count());
        $this->actingAs($priya)->post($this->url('/tasks/bulk'), ['ids' => $ids, 'action' => 'delete']);
        $this->assertSame(0, Task::whereIn('id', $ids)->count());
    }

    public function test_time_parsing_logging_and_approval(): void
    {
        $this->assertSame(90, TimeLog::parseDuration('1:30'));
        $this->assertSame(90, TimeLog::parseDuration('1.5'));
        $this->assertSame(90, TimeLog::parseDuration('90m'));
        $this->assertSame(135, TimeLog::parseDuration('2h 15m'));
        $this->assertNull(TimeLog::parseDuration('abc'));
        $this->assertSame('1:30', TimeLog::format(90));

        $sam = $this->u('sam@example.com');
        $this->actingAs($sam)->post($this->url('/time-logs'), ['log_date' => today()->toDateString(), 'duration' => '2h 15m', 'billable' => 1]);
        $log = TimeLog::where('user_id', $sam->id)->where('minutes', 135)->first();
        $this->assertNotNull($log);
        $this->assertSame('pending', $log->approval);
        $this->actingAs($sam)->post($this->url("/time-logs/{$log->id}/approval"), ['approval' => 'approved'])->assertForbidden();
        $this->actingAs($this->u('priya@example.com'))->post($this->url("/time-logs/{$log->id}/approval"), ['approval' => 'approved']);
        $this->assertSame('approved', $log->fresh()->approval);
        $this->actingAs($sam)->post($this->url('/time-logs'), ['log_date' => today()->toDateString(), 'duration' => 'nonsense'])->assertSessionHasErrors('duration');
    }

    public function test_timer_start_stop(): void
    {
        $sam = $this->u('sam@example.com');
        $this->actingAs($sam)->post('/timer/start', ['project_id' => $this->web->id]);
        $this->assertTrue($sam->timer()->exists());
        $this->actingAs($sam)->post('/timer/start', ['project_id' => $this->web->id])->assertSessionHas('error');
        $this->assertSame(1, \App\Models\Timer::where('user_id', $sam->id)->count());
        $this->actingAs($sam)->post('/timer/stop');
        $this->assertFalse($sam->timer()->exists());
    }

    public function test_bugs_comments_and_attachments(): void
    {
        Storage::fake();
        $jo = $this->u('jo@example.com');
        $this->actingAs($jo)->post($this->url('/bugs'), ['title' => 'Broken thing', 'severity' => 'major']);
        $bug = $this->web->bugs()->where('title', 'Broken thing')->first();
        $this->assertSame(6, $bug->number);
        $this->actingAs($jo)->post('/comments', ['type' => 'bug', 'id' => $bug->id, 'body' => 'Repro attached'])->assertRedirect();
        $this->assertSame(1, $bug->comments()->count());
        $this->actingAs($jo)->post('/attachments', ['type' => 'bug', 'id' => $bug->id, 'file' => UploadedFile::fake()->create('log.txt', 3)])->assertRedirect();
        $att = $bug->attachments()->first();
        $this->actingAs($jo)->get("/attachments/{$att->id}")->assertOk();
        $this->actingAs($this->u('priya@example.com'))->put($this->url("/bugs/{$bug->id}"), ['title' => 'Broken thing', 'severity' => 'major', 'status' => 'closed']);
        $this->assertNotNull($bug->fresh()->closed_at);
    }

    public function test_documents_versions(): void
    {
        Storage::fake();
        $sam = $this->u('sam@example.com');
        $this->actingAs($sam)->post($this->url('/documents'), ['file' => UploadedFile::fake()->create('spec.pdf', 10)])->assertRedirect();
        $doc = $this->web->documents()->first();
        $this->assertSame(1, $doc->version);
        $this->actingAs($sam)->post($this->url("/documents/{$doc->id}/versions"), ['file' => UploadedFile::fake()->create('spec2.pdf', 12), 'note' => 'rev'])->assertRedirect();
        $this->assertSame(2, $doc->fresh()->version);
        $this->assertSame(2, $doc->versions()->count());
        $this->actingAs($sam)->get($this->url("/documents/{$doc->id}/download/1"))->assertOk();
    }

    public function test_portal_and_project_isolation(): void
    {
        $this->post('/register', ['portal' => 'Other', 'name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $this->get($this->url())->assertNotFound();
        $this->get($this->url('/tasks'))->assertNotFound();
        $task = Task::first();
        $this->post('/comments', ['type' => 'task', 'id' => $task->id, 'body' => 'hi'])->assertNotFound();

        // employee not on project MKT
        $mkt = Project::where('key', 'MKT')->first();
        $this->actingAs($this->u('sam@example.com'))->get("/projects/{$mkt->id}")->assertNotFound();
    }

    public function test_client_limits(): void
    {
        $client = $this->u('client@example.com');
        $internal = Task::where('name', 'Cross-browser QA pass')->first();
        $external = Task::where('name', 'Build homepage')->first();
        $this->actingAs($client)->get($this->url("/tasks/{$internal->id}"))->assertNotFound();
        $this->actingAs($client)->get($this->url("/tasks/{$external->id}"))->assertOk();
        $this->actingAs($client)->post($this->url('/tasks'), ['name' => 'x'])->assertForbidden();
        $this->actingAs($client)->get($this->url('/tasks?view=gantt'))->assertOk()->assertDontSee('Cross-browser QA pass');
        $this->actingAs($client)->get('/search?q=Cross-browser')->assertDontSee('Cross-browser QA pass');
    }

    public function test_clients_cannot_comment_on_or_download_from_internal_tasks(): void
    {
        Storage::fake();
        $client = $this->u('client@example.com');
        $internal = Task::where('name', 'Cross-browser QA pass')->first();
        $this->actingAs($client)->post('/comments', ['type' => 'task', 'id' => $internal->id, 'body' => 'sneaky'])->assertNotFound();
        $att = $internal->attachments()->create(['user_id' => $this->u('jo@example.com')->id, 'name' => 'a.txt', 'path' => 'x', 'size' => 1]);
        $this->actingAs($client)->get("/attachments/{$att->id}")->assertNotFound();
        $this->actingAs($client)->post('/attachments', ['type' => 'task', 'id' => $internal->id, 'file' => UploadedFile::fake()->create('a.txt', 1)])->assertNotFound();
    }

    public function test_clone_and_template(): void
    {
        $admin = $this->u('admin@example.com');
        $this->actingAs($admin)->post($this->url('/clone'), ['name' => 'WEB Clone', 'start_date' => $this->web->start_date->addDays(10)->toDateString()])->assertRedirect();
        $clone = Project::where('name', 'WEB Clone')->first();
        $this->assertSame($this->web->tasks()->count(), $clone->tasks()->count());
        $this->assertSame($this->web->milestones()->count(), $clone->milestones()->count());
        $this->assertEquals($this->web->start_date->copy()->addDays(10)->toDateString(), $clone->start_date->toDateString());
        $this->assertGreaterThan(0, \DB::table('task_dependencies')->whereIn('task_id', $clone->tasks()->pluck('id'))->count());
        $this->assertSame(0, \DB::table('task_user')->whereIn('task_id', $clone->tasks()->pluck('id'))->count());

        $tpl = Project::where('is_template', true)->first();
        $this->actingAs($admin)->post('/projects', ['name' => 'From Tpl', 'template_id' => $tpl->id]);
        $this->assertSame($tpl->tasks()->count(), Project::where('name', 'From Tpl')->first()->tasks()->count());
    }

    public function test_invoices_from_approved_time_and_expenses(): void
    {
        $priya = $this->u('priya@example.com');
        $logs = $this->web->timeLogs()->where('billable', true)->where('approval', 'approved')->pluck('id')->all();
        $exp = $this->web->expenses()->where('billable', true)->pluck('id')->all();
        $this->assertNotEmpty($logs);
        $this->actingAs($priya)->post($this->url('/invoices'), ['issue_date' => today()->toDateString(), 'tax_percent' => 10, 'logs' => $logs, 'expenses' => $exp])->assertRedirect();
        $inv = $this->web->invoices()->first();
        $this->assertSame('WEB-INV-0001', $inv->number);
        $this->assertGreaterThan(0, $inv->total);
        $this->assertEqualsWithDelta($inv->subtotal * 1.1, $inv->total, 0.02);
        $this->assertSame(count($logs), \App\Models\TimeLog::where('invoice_id', $inv->id)->count());
        $this->actingAs($priya)->delete($this->url("/invoices/{$inv->id}"));
        $this->assertSame(0, \App\Models\TimeLog::whereNotNull('invoice_id')->count());
    }

    public function test_events_crud(): void
    {
        $priya = $this->u('priya@example.com');
        $this->actingAs($priya)->post('/events', ['title' => 'Standup', 'start_at' => now()->addDay()->format('Y-m-d\TH:i'), 'attendees' => [$this->u('sam@example.com')->id]])->assertRedirect();
        $e = \App\Models\Event::where('title', 'Standup')->first();
        $this->assertCount(1, $e->attendees);
        $this->actingAs($priya)->put("/events/{$e->id}", ['title' => 'Standup 2', 'start_at' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->assertSame('Standup 2', $e->fresh()->title);
        $this->actingAs($priya)->delete("/events/{$e->id}");
        $this->assertNull(\App\Models\Event::find($e->id));
    }

    public function test_status_management_and_user_management(): void
    {
        $priya = $this->u('priya@example.com');
        $this->actingAs($priya)->post($this->url('/statuses'), ['name' => 'Blocked']);
        $this->assertSame(5, $this->web->statuses()->count());
        $s = $this->web->statuses()->where('name', 'Blocked')->first();
        $this->actingAs($priya)->delete($this->url("/statuses/{$s->id}"));
        $this->assertSame(4, $this->web->statuses()->count());
        $closed = $this->web->statuses()->where('is_closed', true)->first();
        $this->actingAs($priya)->put($this->url("/statuses/{$closed->id}"), ['name' => 'Closed'])->assertSessionHas('error');

        $admin = $this->u('admin@example.com');
        $this->actingAs($admin)->post('/users', ['name' => 'Zed', 'email' => 'zed@example.com', 'password' => 'password1', 'role' => 'employee'])->assertRedirect();
        $this->assertTrue((bool) User::where('email', 'zed@example.com')->first()->active);
        $this->actingAs($this->u('sam@example.com'))->post('/users', ['name' => 'Q', 'email' => 'q@example.com', 'password' => 'password1', 'role' => 'admin'])->assertForbidden();
    }

    public function test_reminders_command_notifies_assignees(): void
    {
        $this->artisan('projecthub:remind')->assertSuccessful();
        $this->assertGreaterThan(0, $this->u('priya@example.com')->notifications()->count());
    }

    public function test_csv_export_neutralises_formulas(): void
    {
        $priya = $this->u('priya@example.com');
        $this->actingAs($priya)->post($this->url('/tasks'), ['name' => '=HYPERLINK("x")']);
        $csv = $this->actingAs($priya)->get($this->url('/reports/export/tasks'))->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
