<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Document;
use App\Models\Project;
use App\Models\Task;
use App\Models\Topic;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $this->me();
        $term = trim((string) $request->query('q'));
        $client = $user->isClient();
        $results = ['projects' => collect(), 'tasks' => collect(), 'bugs' => collect(), 'documents' => collect(), 'topics' => collect(), 'leads' => collect(), 'contacts' => collect(), 'deals' => collect()];

        if (mb_strlen($term) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $visible = Project::visibleTo($user)->where('is_template', false);
            $ids = (clone $visible)->pluck('projects.id');
            $results['projects'] = (clone $visible)->where('name', 'like', $like)->limit(10)->get();
            $results['tasks'] = Task::with(['project', 'status'])->whereIn('project_id', $ids)
                ->when($client, fn ($q) => $q->whereHas('list', fn ($l) => $l->where('flag', 'external')))
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('description', 'like', $like))->limit(25)->get();
            if (! $client) {
                $results['bugs'] = Bug::with('project')->whereIn('project_id', $ids)->where('title', 'like', $like)->limit(15)->get();
                $results['documents'] = Document::with('project')->whereIn('project_id', $ids)->where('name', 'like', $like)->limit(15)->get();
                $pid = $user->portal_id;
                $results['leads'] = \App\Models\Crm\Lead::where('portal_id', $pid)->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('company', 'like', $like))->limit(10)->get();
                $results['contacts'] = \App\Models\Crm\Contact::where('portal_id', $pid)->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like))->limit(10)->get();
                $results['deals'] = \App\Models\Crm\Deal::where('portal_id', $pid)->where('name', 'like', $like)->limit(10)->get();
                $results['topics'] = Topic::with('project')->whereIn('project_id', $ids)->where('title', 'like', $like)->limit(15)->get();
            }
        }

        return view('search', compact('term', 'results'));
    }
}
