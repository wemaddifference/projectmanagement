<?php

namespace App\Http\Controllers\Crm;

use App\Models\Activity as ProjectActivity;
use App\Models\Crm\Account;
use App\Models\Crm\Contact;
use App\Models\Crm\Deal;
use App\Models\Project;
use App\Services\ProjectCloner;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DealController extends CrmController
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:200', 'amount' => 'nullable|numeric|min:0|max:99999999999', 'stage_id' => 'nullable|integer',
            'account_id' => 'nullable|integer', 'contact_id' => 'nullable|integer', 'owner_id' => 'nullable|integer',
            'expected_close_date' => 'nullable|date', 'source' => 'nullable|string|max:60', 'lost_reason' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:5000',
        ];
    }

    private function clean(array $d, $stages): array
    {
        $p = $this->portalId();
        $d['account_id'] = Account::where('portal_id', $p)->where('id', $d['account_id'] ?? 0)->value('id');
        $d['contact_id'] = Contact::where('portal_id', $p)->where('id', $d['contact_id'] ?? 0)->value('id');
        $d['owner_id'] = $this->ownerId($d['owner_id'] ?? null);
        $d['amount'] = $d['amount'] ?? 0;
        $stage = $stages->firstWhere('id', $d['stage_id'] ?? 0) ?? $stages->first();
        $d['stage_id'] = $stage->id;
        $d['closed_at'] = $stage->type === 'open' ? null : now();

        return $d;
    }

    private function lookups(): array
    {
        $p = $this->portalId();

        return [
            'stages' => $this->stages(), 'team' => $this->team(),
            'accounts' => Account::where('portal_id', $p)->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::where('portal_id', $p)->orderBy('last_name')->get(),
        ];
    }

    public function index(Request $request)
    {
        $view = $request->query('view') === 'list' ? 'list' : 'board';
        $stages = $this->stages();
        $q = Deal::with(['account', 'contact', 'owner', 'stage'])->where('portal_id', $this->portalId());
        if ($request->query('owner') === 'me') {
            $q->where('owner_id', $this->me()->id);
        }
        if ($request->filled('q')) {
            $q->where('name', 'like', '%'.$request->query('q').'%');
        }
        if ($view === 'list' && $request->filled('stage')) {
            $q->where('stage_id', $request->query('stage'));
        }
        $deals = $q->orderByDesc('amount')->get();
        $lanes = $stages->map(fn ($s) => ['stage' => $s, 'deals' => $deals->where('stage_id', $s->id)->values()]);

        return view('crm.deals.index', ['deals' => $deals, 'lanes' => $lanes, 'view' => $view] + $this->lookups());
    }

    public function store(Request $request)
    {
        $stages = $this->stages();
        $d = $this->clean($request->validate($this->rules()), $stages);
        $d['portal_id'] = $this->portalId();
        $deal = Deal::create($d);

        return redirect()->route('crm.deals.show', $deal)->with('success', 'Deal created.');
    }

    public function show(Deal $deal)
    {
        $this->own($deal);
        $deal->load(['account', 'contact', 'owner', 'stage', 'project', 'activities.owner']);

        return view('crm.deals.show', ['deal' => $deal] + $this->lookups());
    }

    public function update(Request $request, Deal $deal)
    {
        $this->own($deal);
        $d = $this->clean($request->validate($this->rules()), $this->stages());
        $d['owner_id'] = $this->ownerFor($deal, $request->input('owner_id') ? (int) $request->input('owner_id') : null);
        if ($d['closed_at'] && $deal->closed_at) {
            $d['closed_at'] = $deal->closed_at;
        }
        $deal->update($d);

        return back()->with('success', 'Deal updated.');
    }

    public function move(Request $request, Deal $deal)
    {
        $this->own($deal);
        $d = $request->validate(['status_id' => 'required|integer']);
        $stage = $this->stages()->firstWhere('id', $d['status_id']);
        abort_unless($stage, 404);
        $deal->moveTo($stage);

        return response()->json(['ok' => true]);
    }

    public function destroy(Deal $deal)
    {
        $this->own($deal);
        $this->requireDelete($deal);
        $deal->activities()->delete();
        $deal->delete();

        return redirect()->route('crm.deals.index')->with('success', 'Deal deleted.');
    }

    /** Hand a won deal over to delivery: create a project from it. */
    public function toProject(Request $request, Deal $deal)
    {
        $this->own($deal);
        abort_unless($this->me()->canCreateProjects(), 403);
        if ($deal->project_id) {
            return redirect()->route('projects.show', $deal->project_id);
        }
        $deal->loadMissing(['account', 'stage']);
        $name = $deal->account ? $deal->account->name.' — '.$deal->name : $deal->name;
        $key = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($deal->account?->name ?? $deal->name)), 0, 4)) ?: 'PRJ';
        $base = $key;
        $i = 2;
        while (Project::withTrashed()->where('portal_id', $this->portalId())->where('key', $key)->exists()) {
            $key = $base.$i++;
        }
        $project = Project::create([
            'portal_id' => $this->portalId(), 'owner_id' => $this->me()->id, 'name' => mb_substr($name, 0, 120), 'key' => $key,
            'description' => $deal->description, 'start_date' => today(), 'budget' => $deal->amount ?: null, 'color' => '#7c5cff',
        ]);
        $project->members()->attach($this->me()->id, ['role' => 'manager']);
        $project->createDefaultStatuses();
        ProjectActivity::record($project, $this->me(), $project, 'created', "created project from CRM deal {$deal->name}", route('projects.show', $project));
        $deal->update(['project_id' => $project->id]);

        return redirect()->route('projects.show', $project)->with('success', 'Project created from deal.');
    }
}
