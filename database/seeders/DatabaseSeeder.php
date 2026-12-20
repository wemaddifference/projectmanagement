<?php

namespace Database\Seeders;

use App\Models\Activity as ProjectActivity;
use App\Models\Crm\Account;
use App\Models\Crm\Activity;
use App\Models\Crm\Contact;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use App\Models\Crm\Stage;
use App\Models\Bug;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Portal;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use App\Notifications\ProjectNotification;
use App\Services\ProjectCloner;
use App\Services\TaskService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $portal = Portal::create(['name' => 'Acme Studio']);
        $mk = fn ($name, $email, $role, $title, $rate, $color) => User::create([
            'portal_id' => $portal->id, 'name' => $name, 'email' => $email, 'password' => 'password', 'role' => $role,
            'job_title' => $title, 'hourly_rate' => $rate, 'color' => $color, 'active' => true,
        ]);
        $admin = $mk('Alex Admin', 'admin@example.com', 'admin', 'Founder', 120, '#4f7cff');
        $priya = $mk('Priya Manager', 'priya@example.com', 'manager', 'Project Manager', 90, '#7c5cff');
        $sam = $mk('Sam Developer', 'sam@example.com', 'employee', 'Full-stack Developer', 75, '#16a34a');
        $lee = $mk('Lee Designer', 'lee@example.com', 'employee', 'UI Designer', 70, '#f59e0b');
        $jo = $mk('Jo Tester', 'jo@example.com', 'employee', 'QA Engineer', 55, '#ef4444');
        $client = $mk('Cleo Client', 'client@example.com', 'client', 'Client', 0, '#0ea5e9');

        $groupA = ProjectGroup::create(['portal_id' => $portal->id, 'name' => 'Client work']);
        $groupB = ProjectGroup::create(['portal_id' => $portal->id, 'name' => 'Internal']);
        $svc = app(TaskService::class);

        // ---- Website Redesign ----
        $web = Project::create([
            'portal_id' => $portal->id, 'owner_id' => $priya->id, 'project_group_id' => $groupA->id, 'name' => 'Website Redesign',
            'key' => 'WEB', 'description' => "Full redesign of the corporate website: new brand, CMS migration, and launch.\nDeliver by end of quarter.",
            'start_date' => today()->subDays(21), 'end_date' => today()->addDays(45), 'budget' => 30000, 'hourly_rate' => 85, 'color' => '#4f7cff',
        ]);
        $web->createDefaultStatuses();
        $web->members()->attach([
            $priya->id => ['role' => 'manager'], $admin->id => ['role' => 'manager'], $sam->id => ['role' => 'member'],
            $lee->id => ['role' => 'member'], $jo->id => ['role' => 'member'], $client->id => ['role' => 'client'],
        ]);
        $m1 = $web->milestones()->create(['name' => 'Design approved', 'owner_id' => $priya->id, 'start_date' => today()->subDays(21), 'end_date' => today()->addDays(3), 'flag' => 'external']);
        $m2 = $web->milestones()->create(['name' => 'Development complete', 'owner_id' => $sam->id, 'start_date' => today()->addDays(4), 'end_date' => today()->addDays(30), 'flag' => 'external']);
        $m3 = $web->milestones()->create(['name' => 'Launch', 'owner_id' => $priya->id, 'start_date' => today()->addDays(31), 'end_date' => today()->addDays(45), 'flag' => 'internal']);
        $lDesign = $web->taskLists()->create(['name' => 'Design', 'milestone_id' => $m1->id, 'flag' => 'external', 'position' => 1]);
        $lDev = $web->taskLists()->create(['name' => 'Development', 'milestone_id' => $m2->id, 'flag' => 'external', 'position' => 2]);
        $lLaunch = $web->taskLists()->create(['name' => 'Launch prep', 'milestone_id' => $m3->id, 'flag' => 'internal', 'position' => 3]);

        $st = $web->statuses->keyBy('name');
        $t = [];
        $mkTask = function ($key, $list, $name, $assignees, $status, $start, $due, $prio = 'medium', $est = 8, $extra = []) use ($svc, $web, $priya, $st, &$t) {
            $t[$key] = $svc->create($web, $priya, array_merge([
                'task_list_id' => $list->id, 'name' => $name, 'status_id' => $st[$status]->id, 'priority' => $prio,
                'start_date' => today()->addDays($start), 'due_date' => today()->addDays($due), 'estimated_hours' => $est,
            ], $extra), $assignees);

            return $t[$key];
        };
        $mkTask('research', $lDesign, 'User research & competitor audit', [$lee->id], 'Closed', -21, -14, 'medium', 16);
        $mkTask('wire', $lDesign, 'Wireframes for key pages', [$lee->id], 'Closed', -14, -7, 'high', 24);
        $mkTask('visual', $lDesign, 'Visual design & style guide', [$lee->id], 'In Review', -7, 2, 'high', 32);
        $mkTask('approve', $lDesign, 'Client design sign-off', [$priya->id], 'Open', 2, 3, 'high', 2);
        $mkTask('cms', $lDev, 'Set up CMS & content model', [$sam->id], 'In Progress', -3, 6, 'high', 20);
        $mkTask('home', $lDev, 'Build homepage', [$sam->id, $lee->id], 'In Progress', 0, 10, 'high', 24);
        $mkTask('blog', $lDev, 'Blog templates & listing', [$sam->id], 'Open', 8, 14, 'medium', 16);
        $mkTask('forms', $lDev, 'Contact & lead forms', [$sam->id], 'Open', 12, 18, 'low', 8);
        $mkTask('seo', $lDev, 'SEO metadata & redirects', [$sam->id], 'Open', 18, 24, 'medium', 10, ['recurrence' => 'weekly', 'recurrence_until' => today()->addDays(60)]);
        $mkTask('qa', $lLaunch, 'Cross-browser QA pass', [$jo->id], 'Open', 25, 30, 'high', 20);
        $mkTask('perf', $lLaunch, 'Performance audit', [$sam->id, $jo->id], 'Open', 28, 33, 'medium', 8);
        $mkTask('content', $lLaunch, 'Content migration', [$priya->id], 'Open', 20, 34, 'medium', 30);
        $mkTask('overdue', $lDev, 'Update legal pages', [$priya->id], 'Open', -10, -2, 'high', 3);
        $mkTask('train', $lLaunch, 'Staff CMS training session', [$priya->id], 'Open', 36, 38, 'low', 4);
        $mkTask('golive', $lLaunch, 'Go-live checklist & DNS cutover', [$priya->id, $sam->id], 'Open', 40, 45, 'high', 6);
        foreach ([['Hero section', 'home', $sam], ['Services grid', 'home', $lee], ['Footer & nav', 'home', $sam], ['Schema setup', 'cms', $sam]] as [$n, $p, $who]) {
            $svc->create($web, $priya, [
                'task_list_id' => $t[$p]->task_list_id, 'name' => $n, 'parent_id' => $t[$p]->id, 'status_id' => $st['Open']->id,
                'due_date' => $t[$p]->due_date,
            ], [$who->id]);
        }
        $t['wire']->dependencies()->attach($t['research']->id);
        $t['visual']->dependencies()->attach($t['wire']->id);
        $t['approve']->dependencies()->attach($t['visual']->id);
        $t['home']->dependencies()->attach($t['cms']->id);
        $t['qa']->dependencies()->attach([$t['home']->id, $t['blog']->id]);
        $t['golive']->dependencies()->attach([$t['qa']->id, $t['content']->id]);
        $t['home']->tags()->attach(\App\Models\Tag::create(['portal_id' => $portal->id, 'name' => 'frontend'])->id);
        $t['cms']->tags()->attach(\App\Models\Tag::create(['portal_id' => $portal->id, 'name' => 'backend'])->id);

        // bugs
        $bugData = [
            ['Menu overlaps logo on tablets', 'major', 'open', 'ui', $sam, 'Navigation'],
            ['Contact form accepts empty email', 'critical', 'in_progress', 'data', $sam, 'Forms'],
            ['Hero image slow on 3G', 'minor', 'to_be_tested', 'performance', $sam, 'Homepage'],
            ['Typo in footer copyright', 'trivial', 'closed', 'ui', $lee, 'Footer'],
            ['Session expires without warning', 'show_stopper', 'open', 'crash', $sam, 'Auth'],
        ];
        foreach ($bugData as [$title, $sev, $status, $cls, $who, $mod]) {
            $b = new Bug(['title' => $title, 'description' => "Steps to reproduce:\n1. Open the page\n2. Observe the issue", 'severity' => $sev, 'status' => $status,
                'classification' => $cls, 'assignee_id' => $who->id, 'module' => $mod, 'due_date' => today()->addDays(rand(2, 12)),
                'closed_at' => $status === 'closed' ? now() : null]);
            $b->project_id = $web->id;
            $b->reporter_id = $jo->id;
            $b->number = $web->nextNumber('bug_seq');
            $b->save();
        }

        // time + expenses
        $logs = [[$lee, 'research', 14, 1], [$lee, 'wire', 24, 1], [$lee, 'visual', 12, 1], [$sam, 'cms', 10, 1], [$sam, 'home', 6, 1], [$jo, null, 4, 1], [$priya, 'approve', 3, 1]];
        $i = 0;
        foreach ($logs as [$u, $key, $hours, $bill]) {
            for ($k = 0; $k < 2; $k++) {
                $l = new TimeLog(['log_date' => today()->subDays(1 + $i + $k * 3), 'minutes' => (int) ($hours / 2 * 60), 'billable' => (bool) $bill,
                    'notes' => $key ? 'Worked on '.$t[$key]->name : 'General work', 'approval' => $i % 2 ? 'pending' : 'approved']);
                $l->project_id = $web->id;
                $l->user_id = $u->id;
                if ($key) {
                    $l->loggable()->associate($t[$key]);
                }
                $l->save();
            }
            $i++;
        }
        foreach ([['Stock photo licence', 'Assets', 240, true], ['Premium font licence', 'Assets', 180, true], ['Hosting (first quarter)', 'Infra', 320, false]] as [$tt, $c, $a, $b]) {
            $e = new Expense(['title' => $tt, 'category' => $c, 'amount' => $a, 'expense_date' => today()->subDays(rand(2, 15)), 'billable' => $b]);
            $e->project_id = $web->id;
            $e->user_id = $priya->id;
            $e->save();
        }

        // comments, events, forum, pages, folder
        $t['visual']->comments()->create(['user_id' => $priya->id, 'body' => 'Looks great — can we try a darker footer?']);
        $t['visual']->comments()->create(['user_id' => $lee->id, 'body' => 'Sure, I will share a variant tomorrow.']);
        $web->topics()->create(['user_id' => $priya->id, 'title' => 'Launch date discussion', 'body' => 'Are we comfortable with the launch date? Please share risks.', 'pinned' => true])
            ->comments()->create(['user_id' => $sam->id, 'body' => 'The CMS migration is the main risk; otherwise fine.']);
        $web->pages()->create(['user_id' => $priya->id, 'title' => 'Project brief', 'content' => "Goals\n- Modernise the brand\n- Improve conversion by 20%\n\nStakeholders\n- Cleo (client)\n- Alex (sponsor)"]);
        $web->pages()->create(['user_id' => $priya->id, 'title' => 'Meeting notes — kickoff', 'content' => "Attendees: everyone\nDecisions: weekly demo on Fridays."]);
        $web->folders()->create(['name' => 'Brand assets']);
        foreach ([['Design review', 2, '#7c5cff'], ['Weekly demo', 5, '#16a34a']] as [$title, $d, $col]) {
            $e = new Event(['title' => $title, 'start_at' => today()->addDays($d)->setTime(15, 0), 'end_at' => today()->addDays($d)->setTime(16, 0), 'color' => $col, 'project_id' => $web->id, 'description' => 'Recurring sync']);
            $e->portal_id = $portal->id;
            $e->creator_id = $priya->id;
            $e->save();
            $e->attendees()->sync([$priya->id, $sam->id, $lee->id]);
        }

        // ---- Mobile App v2 ----
        $app = Project::create([
            'portal_id' => $portal->id, 'owner_id' => $priya->id, 'project_group_id' => $groupA->id, 'name' => 'Mobile App v2', 'key' => 'APP',
            'description' => 'Second major release of the iOS/Android app with offline mode.', 'start_date' => today()->subDays(10), 'end_date' => today()->addDays(70),
            'budget' => 55000, 'hourly_rate' => 95, 'color' => '#16a34a',
        ]);
        $app->createDefaultStatuses();
        $app->members()->attach([$priya->id => ['role' => 'manager'], $admin->id => ['role' => 'manager'], $sam->id => ['role' => 'member'], $jo->id => ['role' => 'member']]);
        $al = $app->taskLists()->create(['name' => 'Sprint 1', 'flag' => 'internal', 'position' => 1]);
        $as = $app->statuses->keyBy('name');
        foreach ([['Offline sync engine', $sam, 'In Progress', 0, 12, 'high'], ['Push notifications', $sam, 'Open', 10, 20, 'medium'], ['Login redesign', $sam, 'Closed', -8, -3, 'low'], ['Beta test plan', $jo, 'Open', 5, 15, 'medium']] as [$n, $u, $s, $a, $d, $p]) {
            $svc->create($app, $priya, ['task_list_id' => $al->id, 'name' => $n, 'status_id' => $as[$s]->id, 'priority' => $p, 'start_date' => today()->addDays($a), 'due_date' => today()->addDays($d), 'estimated_hours' => 16], [$u->id]);
        }

        // ---- Marketing (on hold, limited team) ----
        $mkt = Project::create([
            'portal_id' => $portal->id, 'owner_id' => $priya->id, 'project_group_id' => $groupB->id, 'name' => 'Q4 Marketing Campaign', 'key' => 'MKT',
            'description' => 'Seasonal campaign across email and social.', 'status' => 'on_hold', 'start_date' => today()->addDays(10), 'end_date' => today()->addDays(90), 'color' => '#f59e0b',
        ]);
        $mkt->createDefaultStatuses();
        $mkt->members()->attach([$priya->id => ['role' => 'manager'], $jo->id => ['role' => 'member']]);
        $svc->create($mkt, $priya, ['name' => 'Campaign brief', 'status_id' => $mkt->openStatus()->id, 'due_date' => today()->addDays(14)], [$priya->id]);

        // ---- Template cloned from WEB ----
        app(ProjectCloner::class)->clone($web, $admin, 'Website Project Template', 'WTPL', null, true);

        $this->seedCrm($portal, [$admin, $priya, $sam]);

        foreach (['Priya assigned you Update legal pages', 'Lee commented on Visual design & style guide', 'Contact form bug is now critical'] as $m) {
            $admin->notify(new \App\Notifications\ProjectNotification($m, route('projects.show', $web), 'bell'));
        }
        ProjectActivity::record($web, $priya, $web, 'created', 'created project Website Redesign', null);
    }

    private function seedCrm(Portal $portal, array $owners): void
    {
        [$admin, $priya, $sam] = $owners;
        Stage::ensureDefaults($portal->id);
        $stages = Stage::where('portal_id', $portal->id)->orderBy('position')->get()->keyBy('name');
        $p = $portal->id;

        $acme = Account::create(['portal_id' => $p, 'owner_id' => $priya->id, 'name' => 'Globex Corporation', 'industry' => 'Manufacturing', 'website' => 'globex.example', 'city' => 'Chicago', 'country' => 'USA', 'employees' => 1200, 'annual_revenue' => 85000000]);
        $initech = Account::create(['portal_id' => $p, 'owner_id' => $admin->id, 'name' => 'Initech', 'industry' => 'Software', 'website' => 'initech.example', 'city' => 'Austin', 'country' => 'USA', 'employees' => 340]);
        $umbrella = Account::create(['portal_id' => $p, 'owner_id' => $priya->id, 'name' => 'Umbrella Health', 'industry' => 'Healthcare', 'city' => 'London', 'country' => 'UK', 'employees' => 800]);

        $hank = Contact::create(['portal_id' => $p, 'account_id' => $acme->id, 'owner_id' => $priya->id, 'first_name' => 'Hank', 'last_name' => 'Scorpio', 'email' => 'hank@globex.example', 'phone' => '+1 555 0100', 'job_title' => 'CMO']);
        $bill = Contact::create(['portal_id' => $p, 'account_id' => $initech->id, 'owner_id' => $admin->id, 'first_name' => 'Bill', 'last_name' => 'Lumbergh', 'email' => 'bill@initech.example', 'job_title' => 'VP Engineering']);
        $ada = Contact::create(['portal_id' => $p, 'account_id' => $umbrella->id, 'owner_id' => $priya->id, 'first_name' => 'Ada', 'last_name' => 'Wong', 'email' => 'ada@umbrella.example', 'job_title' => 'Head of Digital']);

        $deals = [
            ['Globex website refresh', $acme, $hank, 'Proposal', 42000, 18, $priya],
            ['Initech app development', $initech, $bill, 'Negotiation', 96000, 9, $admin],
            ['Umbrella patient portal', $umbrella, $ada, 'Qualification', 58000, 40, $priya],
            ['Globex retainer', $acme, $hank, 'Needs Analysis', 24000, 25, $sam],
            ['Initech support plan', $initech, $bill, 'Closed Won', 18000, -5, $admin],
            ['Umbrella pilot', $umbrella, $ada, 'Closed Lost', 12000, -12, $priya],
        ];
        $created = [];
        foreach ($deals as [$name, $acct, $contact, $stage, $amount, $days, $owner]) {
            $st = $stages[$stage];
            $created[] = Deal::create([
                'portal_id' => $p, 'owner_id' => $owner->id, 'account_id' => $acct->id, 'contact_id' => $contact->id, 'stage_id' => $st->id, 'name' => $name,
                'amount' => $amount, 'expected_close_date' => today()->addDays($days), 'closed_at' => $st->type === 'open' ? null : now()->subDays(abs($days)),
                'lost_reason' => $st->type === 'lost' ? 'Budget frozen' : null,
            ]);
        }

        $leads = [
            ['Dana', 'Reyes', 'Hooli', 'new', 'hot', 'web', 15000], ['Pete', 'Gibbons', 'Pied Piper', 'contacted', 'warm', 'referral', 30000],
            ['Monica', 'Hall', 'Raviga Capital', 'qualified', 'hot', 'event', 52000], ['Gavin', 'Belson', 'Hooli', 'unqualified', 'cold', 'cold_call', 0],
            ['Erlich', 'Bachman', 'Aviato', 'new', 'warm', 'social', 8000], ['Jared', 'Dunn', 'Pied Piper', 'contacted', 'warm', 'email', 22000],
        ];
        foreach ($leads as $i => [$f, $l, $co, $status, $rating, $src, $val]) {
            $lead = Lead::create(['portal_id' => $p, 'owner_id' => [$priya, $sam, $admin][$i % 3]->id, 'first_name' => $f, 'last_name' => $l, 'company' => $co,
                'email' => strtolower($f).'@'.strtolower(str_replace(' ', '', $co)).'.example', 'status' => $status, 'rating' => $rating, 'source' => $src, 'estimated_value' => $val ?: null]);
            if ($i < 3) {
                $lead->created_at = now()->subDays($i * 3);
                $lead->save();
            }
        }

        $acts = [
            [$created[0], 'call', 'Discovery call recap', 1, false], [$created[0], 'meeting', 'Present proposal', 3, false], [$created[1], 'email', 'Send revised contract', -1, false],
            [$created[1], 'task', 'Legal review of MSA', 2, false], [$hank, 'note', 'Prefers Tuesday calls; decision maker for marketing budget.', null, true],
            [$created[4], 'task', 'Kick-off onboarding', -6, true],
        ];
        foreach ($acts as [$rel, $type, $subject, $days, $done]) {
            $a = new Activity(['type' => $type, 'subject' => $subject, 'owner_id' => $priya->id, 'due_at' => $days === null ? null : today()->addDays($days)->setTime(10, 0), 'completed_at' => $done ? now() : null]);
            $a->portal_id = $p;
            $a->related()->associate($rel);
            $a->save();
        }
    }
}
