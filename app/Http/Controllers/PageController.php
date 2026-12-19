<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Http\Request;

class PageController extends Controller
{
    private function rules(): array
    {
        return ['title' => 'required|string|max:200', 'content' => 'nullable|string|max:100000', 'parent_id' => 'nullable|integer'];
    }

    public function index(Project $project)
    {
        $this->requireStaff();
        $pages = $project->pages()->whereNull('parent_id')->with('children.children')->orderBy('title')->get();

        return view('pages.index', compact('project', 'pages'));
    }

    public function create(Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $page = new Page(['parent_id' => request('parent')]);

        return view('pages.form', ['project' => $project, 'page' => $page, 'pages' => $project->pages()->orderBy('title')->get()]);
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $d['parent_id'] = $project->pages()->where('id', $d['parent_id'] ?? 0)->value('id');
        $page = $project->pages()->create($d + ['user_id' => $this->me()->id]);

        return redirect()->route('projects.pages.show', [$project, $page])->with('success', 'Page created.');
    }

    public function show(Project $project, Page $page)
    {
        $this->requireStaff();
        $page->load(['children', 'user', 'parent']);
        $tree = $project->pages()->whereNull('parent_id')->with('children.children')->orderBy('title')->get();

        return view('pages.show', compact('project', 'page', 'tree'));
    }

    public function edit(Project $project, Page $page)
    {
        $this->requireContribute($project);
        $this->requireStaff();

        return view('pages.form', ['project' => $project, 'page' => $page, 'pages' => $project->pages()->where('id', '!=', $page->id)->orderBy('title')->get()]);
    }

    public function update(Request $request, Project $project, Page $page)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $d['parent_id'] = $project->pages()->where('id', '!=', $page->id)->where('id', $d['parent_id'] ?? 0)->value('id');
        $page->update($d);

        return redirect()->route('projects.pages.show', [$project, $page])->with('success', 'Page saved.');
    }

    public function destroy(Project $project, Page $page)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $page->children()->update(['parent_id' => $page->parent_id]);
        $page->delete();

        return redirect()->route('projects.pages.index', $project)->with('success', 'Page deleted.');
    }
}
