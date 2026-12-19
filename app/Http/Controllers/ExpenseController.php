<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Project;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    private function rules(): array
    {
        return [
            'title' => 'required|string|max:200', 'category' => 'nullable|string|max:60', 'amount' => 'required|numeric|min:0|max:99999999',
            'expense_date' => 'required|date', 'notes' => 'nullable|string|max:1000',
        ];
    }

    public function index(Project $project)
    {
        $this->requireStaff();
        $expenses = $project->expenses()->with('user')->orderByDesc('expense_date')->get();

        return view('expenses.index', compact('project', 'expenses'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $d['billable'] = $request->boolean('billable');
        $e = new Expense($d);
        $e->project_id = $project->id;
        $e->user_id = $this->me()->id;
        $e->save();

        return back()->with('success', 'Expense added.');
    }

    public function update(Request $request, Project $project, Expense $expense)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        abort_if($expense->invoice_id, 422, 'Already invoiced.');
        $d = $request->validate($this->rules());
        $d['billable'] = $request->boolean('billable');
        $expense->update($d);

        return back()->with('success', 'Expense updated.');
    }

    public function destroy(Project $project, Expense $expense)
    {
        $this->requireManage($project);
        abort_if($expense->invoice_id, 422, 'Already invoiced.');
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }
}
