<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_admin_can_open_every_page(): void
    {
        $admin = $this->u('admin@example.com');
        $p = Project::where('key', 'WEB')->first();
        $task = $p->tasks()->first();
        $bug = $p->bugs()->first();
        $topic = $p->topics()->first();
        $page = $p->pages()->first();
        $urls = [
            '/', '/my-work', '/my-work?show=closed', '/my-work?show=created', '/search?q=home', '/calendar', '/calendar?month=2026-01', '/profile', '/notifications',
            '/timesheets', '/reports', '/users', '/projects', '/projects?filter=all', '/projects?filter=templates', '/projects?filter=archived',
            "/projects/{$p->id}", "/projects/{$p->id}/edit", "/projects/{$p->id}/milestones",
            "/projects/{$p->id}/tasks", "/projects/{$p->id}/tasks?view=board", "/projects/{$p->id}/tasks?view=gantt", "/projects/{$p->id}/tasks/{$task->id}",
            "/projects/{$p->id}/bugs", "/projects/{$p->id}/bugs/{$bug->id}", "/projects/{$p->id}/timesheet", "/projects/{$p->id}/calendar",
            "/projects/{$p->id}/documents", "/projects/{$p->id}/forums", "/projects/{$p->id}/forums/{$topic->id}",
            "/projects/{$p->id}/pages", "/projects/{$p->id}/pages/{$page->id}", "/projects/{$p->id}/pages/create", "/projects/{$p->id}/pages/{$page->id}/edit",
            "/projects/{$p->id}/expenses", "/projects/{$p->id}/invoices", "/projects/{$p->id}/invoices/create",
            "/projects/{$p->id}/people", "/projects/{$p->id}/reports",
            "/projects/{$p->id}/reports/export/tasks", "/projects/{$p->id}/reports/export/bugs", "/projects/{$p->id}/reports/export/timelogs",
        ];
        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_employee_and_client_pages(): void
    {
        $p = Project::where('key', 'WEB')->first();
        $sam = $this->u('sam@example.com');
        foreach (['/', '/my-work', '/calendar', '/timesheets', "/projects/{$p->id}", "/projects/{$p->id}/tasks", "/projects/{$p->id}/bugs"] as $url) {
            $this->actingAs($sam)->get($url)->assertOk();
        }
        $this->actingAs($sam)->get('/users')->assertForbidden();
        $this->actingAs($sam)->get('/reports')->assertForbidden();

        $client = $this->u('client@example.com');
        foreach (['/', '/my-work', '/calendar', "/projects/{$p->id}", "/projects/{$p->id}/tasks", "/projects/{$p->id}/milestones", "/projects/{$p->id}/calendar"] as $url) {
            $this->actingAs($client)->get($url)->assertOk();
        }
        foreach (['bugs', 'timesheet', 'documents', 'forums', 'expenses', 'reports'] as $seg) {
            $this->actingAs($client)->get("/projects/{$p->id}/{$seg}")->assertForbidden();
        }
        $this->actingAs($client)->get('/timesheets')->assertForbidden();
    }

    public function test_auth_flows(): void
    {
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');

        $this->post('/register', ['portal' => 'NewCo', 'name' => 'New Owner', 'email' => 'new@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'admin']);
        $this->get('/')->assertOk();
    }

    public function test_inactive_user_is_blocked(): void
    {
        $u = $this->u('sam@example.com');
        $u->update(['active' => false]);
        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($u)->get('/')->assertRedirect('/login');
    }
}
