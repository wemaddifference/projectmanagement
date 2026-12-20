<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Stage;
use Illuminate\Http\Request;

class StageController extends CrmController
{
    private function guard(): void
    {
        abort_unless(in_array($this->me()->role, ['admin', 'manager'], true), 403);
    }

    private function rules(): array
    {
        return ['name' => 'required|string|max:60', 'probability' => 'required|integer|min:0|max:100', 'type' => 'required|in:open,won,lost'];
    }

    public function index()
    {
        $this->guard();

        return view('crm.stages', ['stages' => $this->stages()->loadCount('deals')]);
    }

    public function store(Request $request)
    {
        $this->guard();
        $d = $request->validate($this->rules());
        Stage::create($d + ['portal_id' => $this->portalId(), 'position' => (int) Stage::where('portal_id', $this->portalId())->max('position') + 1]);

        return back()->with('success', 'Stage added.');
    }

    public function update(Request $request, Stage $stage)
    {
        $this->guard();
        $this->own($stage);
        $d = $request->validate($this->rules());
        if ($d['type'] === 'open' && $stage->type !== 'open' && ! $this->stages()->where('id', '!=', $stage->id)->contains('type', 'open')) {
            $d['type'] = $stage->type;
        }
        $stage->update($d);

        return back()->with('success', 'Stage updated.');
    }

    public function destroy(Stage $stage)
    {
        $this->guard();
        $this->own($stage);
        $others = $this->stages()->where('id', '!=', $stage->id);
        if ($others->where('type', 'open')->isEmpty() && $stage->type === 'open') {
            return back()->with('error', 'Keep at least one open stage.');
        }
        $fallback = $others->firstWhere('type', $stage->type) ?? $others->first();
        if (! $fallback) {
            return back()->with('error', 'Cannot remove the last stage.');
        }
        $stage->deals()->update(['stage_id' => $fallback->id]);
        $stage->delete();

        return back()->with('success', "Stage removed; deals moved to {$fallback->name}.");
    }
}
