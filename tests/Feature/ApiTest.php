<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function h(string $email = 'admin@example.com'): array
    {
        $r = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])->assertOk();

        return ['Authorization' => 'Bearer '.$r->json('token')];
    }

    public function test_login_and_me(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'admin@example.com', 'password' => 'nope'])->assertStatus(422);
        $this->getJson('/api/v1/me')->assertStatus(401);
        $h = $this->h();
        $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('user.email', 'admin@example.com');
        $this->postJson('/api/v1/auth/logout', [], $h)->assertOk();
        $this->getJson('/api/v1/me', $h)->assertStatus(401);
        $this->assertSame(0, ApiToken::count());
    }

    public function test_inactive_user_token_is_rejected(): void
    {
        $h = $this->h('sam@example.com');
        User::where('email', 'sam@example.com')->update(['active' => false]);
        $this->getJson('/api/v1/me', $h)->assertStatus(401);
    }

    public function test_dashboard_projects_and_tasks(): void
    {
        $h = $this->h();
        $this->getJson('/api/v1/dashboard', $h)->assertOk()->assertJsonStructure(['stats' => ['projects', 'my_open_tasks', 'overdue', 'week_hours'], 'my_tasks', 'milestones']);
        $this->getJson('/api/v1/my-work', $h)->assertOk()->assertJsonStructure(['tasks']);
        $p = $this->getJson('/api/v1/projects', $h)->assertOk()->json('projects');
        $this->assertNotEmpty($p);
        $pid = $p[0]['id'];
        $show = $this->getJson("/api/v1/projects/$pid", $h)->assertOk()->assertJsonStructure(['project' => ['statuses', 'members', 'task_lists', 'progress']])->json('project');
        $this->getJson("/api/v1/projects/$pid/tasks?show=open", $h)->assertOk()->assertJsonStructure(['tasks']);

        $res = $this->postJson("/api/v1/projects/$pid/tasks", ['name' => 'API task', 'priority' => 'high', 'task_list_id' => $show['task_lists'][0]['id'], 'assignees' => [User::where('email', 'admin@example.com')->value('id')]], $h)
            ->assertCreated()->assertJsonPath('task.name', 'API task');
        $tid = $res->json('task.id');
        $this->getJson("/api/v1/projects/$pid/tasks/$tid", $h)->assertOk()->assertJsonPath('task.can_edit', true)->assertJsonStructure(['task' => ['subtasks', 'comments', 'time_logs']]);
        $this->putJson("/api/v1/projects/$pid/tasks/$tid", ['name' => 'Renamed', 'status_id' => $show['statuses'][1]['id']], $h)->assertOk()->assertJsonPath('task.name', 'Renamed');
        $this->postJson("/api/v1/projects/$pid/tasks/$tid/toggle", [], $h)->assertOk()->assertJsonPath('task.is_closed', true);
        $this->postJson("/api/v1/projects/$pid/tasks/$tid/toggle", [], $h)->assertOk()->assertJsonPath('task.is_closed', false);
        $this->postJson('/api/v1/comments', ['type' => 'task', 'id' => $tid, 'body' => 'Hello'], $h)->assertCreated()->assertJsonPath('comment.body', 'Hello');
        $this->postJson("/api/v1/projects/$pid/time-logs", ['duration' => '1:30', 'task_id' => $tid], $h)->assertCreated()->assertJsonPath('log.minutes', 90);
        $this->postJson("/api/v1/projects/$pid/time-logs", ['duration' => 'abc'], $h)->assertStatus(422);
        $this->deleteJson("/api/v1/projects/$pid/tasks/$tid", [], $h)->assertOk();
        $this->assertNull(Task::find($tid));
    }

    public function test_timer_flow(): void
    {
        $h = $this->h();
        $pid = Project::where('is_template', false)->value('id');
        $this->getJson('/api/v1/timer', $h)->assertOk()->assertJsonPath('timer', null);
        $this->postJson('/api/v1/timer/start', ['project_id' => $pid, 'notes' => 'Work'], $h)->assertCreated()->assertJsonPath('timer.project.id', $pid);
        $this->postJson('/api/v1/timer/start', ['project_id' => $pid], $h)->assertStatus(422);
        $this->postJson('/api/v1/timer/stop', [], $h)->assertOk()->assertJsonPath('log.minutes', 1);
        $this->postJson('/api/v1/timer/stop', [], $h)->assertStatus(422);
    }

    public function test_notifications(): void
    {
        $h = $this->h();
        $this->getJson('/api/v1/notifications', $h)->assertOk()->assertJsonStructure(['unread', 'items']);
        $this->postJson('/api/v1/notifications/read-all', [], $h)->assertOk();
    }

    public function test_crm_endpoints(): void
    {
        $h = $this->h();
        $this->getJson('/api/v1/crm/summary', $h)->assertOk()->assertJsonStructure(['summary' => ['open_leads', 'pipeline', 'forecast']]);
        $this->getJson('/api/v1/crm/leads?status=open', $h)->assertOk()->assertJsonStructure(['leads']);
        $lead = $this->postJson('/api/v1/crm/leads', ['last_name' => 'Tester', 'company' => 'ZCo'], $h)->assertCreated()->json('lead');
        $this->getJson('/api/v1/crm/leads/'.$lead['id'], $h)->assertOk()->assertJsonPath('lead.company', 'ZCo');
        $d = $this->getJson('/api/v1/crm/deals', $h)->assertOk()->assertJsonStructure(['stages', 'deals'])->json();
        $deal = $d['deals'][0];
        $target = collect($d['stages'])->firstWhere('id', '!=', $deal['stage']['id']);
        $this->postJson("/api/v1/crm/deals/{$deal['id']}/move", ['stage_id' => $target['id']], $h)->assertOk()->assertJsonPath('deal.stage.id', $target['id']);
        $this->getJson("/api/v1/crm/deals/{$deal['id']}", $h)->assertOk()->assertJsonStructure(['deal' => ['activities']]);
        $a = $this->postJson('/api/v1/crm/activities', ['related' => 'deal', 'related_id' => $deal['id'], 'type' => 'call', 'subject' => 'Ring'], $h)->assertCreated()->json('activity');
        $this->postJson("/api/v1/crm/activities/{$a['id']}/toggle", [], $h)->assertOk()->assertJsonPath('activity.completed', true);
    }

    public function test_client_is_restricted(): void
    {
        $h = $this->h('client@example.com');
        $this->getJson('/api/v1/crm/summary', $h)->assertStatus(403);
        $this->getJson('/api/v1/timer', $h)->assertStatus(403);
        $this->getJson('/api/v1/dashboard', $h)->assertOk();
        $pid = Project::visibleTo(User::where('email', 'client@example.com')->first())->value('projects.id');
        if ($pid) {
            $this->postJson("/api/v1/projects/$pid/tasks", ['name' => 'x'], $h)->assertStatus(403);
            $tasks = $this->getJson("/api/v1/projects/$pid/tasks", $h)->assertOk()->json('tasks');
            foreach ($tasks as $t) {
                $this->assertSame('external', Task::find($t['id'])->list->flag);
            }
        }
    }

    public function test_cannot_touch_another_portal_or_unrelated_project(): void
    {
        $other = Project::where('is_template', false)->get()->first(fn ($p) => ! $p->canView(User::where('email', 'jo@example.com')->first()));
        $h = $this->h('jo@example.com');
        if ($other) {
            $this->getJson("/api/v1/projects/{$other->id}", $h)->assertStatus(404);
        }
        $this->assertTrue(true);
    }
}
