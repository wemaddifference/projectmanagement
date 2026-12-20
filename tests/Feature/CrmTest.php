<?php

namespace Tests\Feature;

use App\Models\Crm\Account;
use App\Models\Crm\Activity;
use App\Models\Crm\Contact;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use App\Models\Crm\Stage;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function u(string $e): User
    {
        return User::where('email', $e)->first();
    }

    public function test_every_crm_page_loads_for_staff(): void
    {
        $admin = $this->u('admin@example.com');
        $lead = Lead::first();
        $contact = Contact::first();
        $account = Account::first();
        $deal = Deal::first();
        $urls = ['/crm', '/crm/leads', '/crm/leads?status=open&rating=hot&owner=me', '/crm/contacts', '/crm/accounts', '/crm/deals', '/crm/deals?view=list', '/crm/activities',
            '/crm/activities?show=overdue', '/crm/activities?show=all', '/crm/stages', "/crm/leads/{$lead->id}", "/crm/contacts/{$contact->id}",
            "/crm/accounts/{$account->id}", "/crm/deals/{$deal->id}", '/crm/export/leads', '/crm/export/contacts', '/crm/export/accounts', '/crm/export/deals', '/search?q=Globex'];
        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($this->u('sam@example.com'))->get('/crm')->assertOk();
        $this->actingAs($this->u('sam@example.com'))->get('/crm/stages')->assertForbidden();
    }

    public function test_clients_are_blocked_from_crm(): void
    {
        $client = $this->u('client@example.com');
        foreach (['/crm', '/crm/leads', '/crm/deals', '/crm/export/leads'] as $url) {
            $this->actingAs($client)->get($url)->assertForbidden();
        }
        $this->actingAs($client)->post('/crm/leads', ['last_name' => 'x'])->assertForbidden();
    }

    public function test_lead_lifecycle_and_conversion(): void
    {
        $priya = $this->u('priya@example.com');
        $this->actingAs($priya)->post('/crm/leads', ['last_name' => 'Tester', 'first_name' => 'Tess', 'company' => 'Globex Corporation', 'email' => 'tess@globex.example', 'estimated_value' => 5000, 'owner_id' => $priya->id])->assertRedirect();
        $lead = Lead::where('last_name', 'Tester')->first();
        $this->assertSame('new', $lead->status);
        $this->actingAs($priya)->post("/crm/activities", ['related' => 'lead', 'related_id' => $lead->id, 'type' => 'call', 'subject' => 'Intro call', 'due_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertRedirect();
        $accounts = Account::count();

        $this->actingAs($priya)->post("/crm/leads/{$lead->id}/convert", ['create_deal' => 1, 'deal_name' => 'Tess deal', 'deal_amount' => 5000])->assertRedirect();
        $lead->refresh();
        $this->assertSame('converted', $lead->status);
        $this->assertSame($accounts, Account::count(), 'existing account is reused (case-insensitive)');
        $contact = Contact::find($lead->converted_contact_id);
        $this->assertSame('Tess Tester', $contact->full_name);
        $this->assertSame(1, $contact->activities()->count(), 'history moves to the contact');
        $this->assertSame('Tess deal', Deal::find($lead->converted_deal_id)->name);
        $this->assertSame('open', Deal::find($lead->converted_deal_id)->stage->type);

        $this->actingAs($priya)->post("/crm/leads/{$lead->id}/convert", [])->assertSessionHas('error');
        $this->actingAs($priya)->put("/crm/leads/{$lead->id}", ['last_name' => 'Changed'])->assertStatus(422);
    }

    public function test_deal_pipeline_move_and_project_handoff(): void
    {
        $priya = $this->u('priya@example.com');
        $deal = Deal::where('name', 'Globex website refresh')->first();
        $won = Stage::where('type', 'won')->first();
        $open = Stage::where('type', 'open')->first();

        $this->actingAs($priya)->postJson("/crm/deals/{$deal->id}/move", ['status_id' => $won->id])->assertOk();
        $deal->refresh();
        $this->assertNotNull($deal->closed_at);
        $this->actingAs($priya)->postJson("/crm/deals/{$deal->id}/move", ['status_id' => $open->id])->assertOk();
        $this->assertNull($deal->fresh()->closed_at);
        $this->actingAs($priya)->postJson("/crm/deals/{$deal->id}/move", ['status_id' => 999999])->assertNotFound();

        $this->actingAs($priya)->postJson("/crm/deals/{$deal->id}/move", ['status_id' => $won->id]);
        $this->actingAs($priya)->post("/crm/deals/{$deal->id}/project")->assertRedirect();
        $deal->refresh();
        $project = Project::find($deal->project_id);
        $this->assertNotNull($project);
        $this->assertStringContainsString('Globex', $project->name);
        $this->assertSame(4, $project->statuses()->count());
        // second call does not create another project
        $count = Project::count();
        $this->actingAs($priya)->post("/crm/deals/{$deal->id}/project");
        $this->assertSame($count, Project::count());
        // employees cannot create projects
        $other = Deal::where('name', 'Globex retainer')->first();
        $this->actingAs($this->u('sam@example.com'))->post("/crm/deals/{$other->id}/project")->assertForbidden();
    }

    public function test_forecast_and_dashboard_numbers(): void
    {
        $deal = Deal::where('name', 'Globex website refresh')->first();
        $this->assertSame('Proposal', $deal->stage->name);
        $this->assertEquals(21000.0, $deal->weighted_amount); // 42000 * 50%
        $this->actingAs($this->u('admin@example.com'))->get('/crm')->assertOk()->assertSee('Open pipeline');
    }

    public function test_crud_validation_and_permissions(): void
    {
        $priya = $this->u('priya@example.com');
        $sam = $this->u('sam@example.com');
        $this->actingAs($priya)->post('/crm/leads', [])->assertSessionHasErrors('last_name');
        $this->actingAs($priya)->post('/crm/contacts', ['last_name' => 'Doe', 'email' => 'nope'])->assertSessionHasErrors('email');

        $this->actingAs($priya)->post('/crm/accounts', ['name' => 'Wayne Enterprises'])->assertRedirect();
        $acct = Account::where('name', 'Wayne Enterprises')->first();
        $this->actingAs($priya)->post('/crm/contacts', ['last_name' => 'Wayne', 'account_id' => $acct->id])->assertRedirect();
        $this->actingAs($priya)->post('/crm/deals', ['name' => 'Big one', 'amount' => 100, 'account_id' => $acct->id])->assertRedirect();
        $this->assertSame(1, $acct->contacts()->count());
        $this->assertSame(1, $acct->deals()->count());

        // an employee can edit but cannot delete a record they do not own
        $this->actingAs($sam)->put("/crm/accounts/{$acct->id}", ['name' => 'Wayne Enterprises Ltd'])->assertRedirect();
        $this->assertSame('Wayne Enterprises Ltd', $acct->fresh()->name);
        $this->actingAs($sam)->delete("/crm/accounts/{$acct->id}")->assertForbidden();
        $this->actingAs($priya)->delete("/crm/accounts/{$acct->id}")->assertRedirect();
        $this->assertNull(Account::find($acct->id));
    }

    public function test_portal_isolation(): void
    {
        $lead = Lead::first();
        $deal = Deal::first();
        $this->post('/register', ['portal' => 'Other', 'name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $this->get("/crm/leads/{$lead->id}")->assertNotFound();
        $this->get("/crm/deals/{$deal->id}")->assertNotFound();
        $this->post("/crm/activities", ['related' => 'lead', 'related_id' => $lead->id, 'type' => 'note', 'subject' => 'x'])->assertNotFound();
        $this->get('/crm/leads')->assertOk()->assertDontSee($lead->last_name);
        $this->post('/crm/deals', ['name' => 'Mine', 'account_id' => $deal->account_id])->assertRedirect();
        $this->assertNull(Deal::where('name', 'Mine')->first()->account_id, 'foreign account ids are ignored');
        $this->get('/crm/stages')->assertOk(); // new portal gets default stages
        $this->assertSame(6, Stage::where('portal_id', User::where('email', 'eve@example.com')->first()->portal_id)->count());
    }

    public function test_activities_toggle_and_notes(): void
    {
        $priya = $this->u('priya@example.com');
        $deal = Deal::first();
        $this->actingAs($priya)->post('/crm/activities', ['related' => 'deal', 'related_id' => $deal->id, 'type' => 'note', 'subject' => 'Budget confirmed'])->assertRedirect();
        $note = Activity::where('subject', 'Budget confirmed')->first();
        $this->assertNotNull($note->completed_at);
        $this->assertNull($note->due_at);
        $this->actingAs($priya)->post('/crm/activities', ['related' => 'deal', 'related_id' => $deal->id, 'type' => 'task', 'subject' => 'Follow up', 'due_at' => now()->subDay()->format('Y-m-d\TH:i')]);
        $task = Activity::where('subject', 'Follow up')->first();
        $this->assertTrue($task->is_overdue);
        $this->actingAs($priya)->post("/crm/activities/{$task->id}/toggle");
        $this->assertNotNull($task->fresh()->completed_at);
        $this->actingAs($priya)->post('/crm/activities', ['related' => 'bogus', 'related_id' => 1, 'type' => 'task', 'subject' => 'x'])->assertNotFound();
    }

    public function test_csv_import_and_export_safety(): void
    {
        $priya = $this->u('priya@example.com');
        $csv = "first_name,last_name,company,email,source\nAmy,Pond,Leadworth,amy@leadworth.example,web\n,,Nobody,,\nRory,=cmd|' /C calc'!A0,Leadworth,not-an-email,bogus\n";
        $file = UploadedFile::fake()->createWithContent('leads.csv', $csv);
        $this->actingAs($priya)->post('/crm/leads/import', ['file' => $file])->assertSessionHas('success');
        $this->assertSame(1, Lead::where('last_name', 'Pond')->count());
        $rory = Lead::where('first_name', 'Rory')->first();
        $this->assertNull($rory->email);
        $this->assertSame('other', $rory->source);
        $out = $this->actingAs($priya)->get('/crm/export/leads')->streamedContent();
        $this->assertStringContainsString("'=cmd", $out);
        $bad = UploadedFile::fake()->createWithContent('x.csv', "name\nfoo\n");
        $this->actingAs($priya)->post('/crm/leads/import', ['file' => $bad])->assertSessionHas('error');
    }

    public function test_stage_management(): void
    {
        $priya = $this->u('priya@example.com');
        $this->actingAs($priya)->post('/crm/stages', ['name' => 'Verbal commit', 'probability' => 90, 'type' => 'open'])->assertRedirect();
        $s = Stage::where('name', 'Verbal commit')->first();
        $deal = Deal::first();
        $deal->update(['stage_id' => $s->id]);
        $this->actingAs($priya)->delete("/crm/stages/{$s->id}")->assertRedirect();
        $this->assertNull(Stage::find($s->id));
        $this->assertNotNull($deal->fresh()->stage_id, 'deals are moved, not orphaned');
        $this->actingAs($priya)->post('/crm/stages', ['name' => 'Bad', 'probability' => 500, 'type' => 'open'])->assertSessionHasErrors('probability');
    }
}
