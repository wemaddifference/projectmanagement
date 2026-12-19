<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\TimeLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Project $project)
    {
        $this->requireStaff();
        $this->requireManage($project);
        $invoices = $project->invoices()->latest()->get();

        return view('invoices.index', compact('project', 'invoices'));
    }

    public function create(Project $project)
    {
        $this->requireManage($project);
        $logs = $project->timeLogs()->with(['user', 'loggable'])->where('billable', true)->whereNull('invoice_id')
            ->where('approval', 'approved')->orderBy('log_date')->get();
        $expenses = $project->expenses()->where('billable', true)->whereNull('invoice_id')->orderBy('expense_date')->get();

        return view('invoices.create', compact('project', 'logs', 'expenses'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireManage($project);
        $d = $request->validate([
            'client_name' => 'nullable|string|max:150', 'issue_date' => 'required|date', 'due_date' => 'nullable|date',
            'tax_percent' => 'nullable|numeric|min:0|max:100', 'notes' => 'nullable|string|max:2000',
            'logs' => 'nullable|array', 'expenses' => 'nullable|array',
        ]);
        $logs = $project->timeLogs()->with('user')->whereIn('id', $d['logs'] ?? [])->where('billable', true)->whereNull('invoice_id')->get();
        $expenses = $project->expenses()->whereIn('id', $d['expenses'] ?? [])->where('billable', true)->whereNull('invoice_id')->get();
        if ($logs->isEmpty() && $expenses->isEmpty()) {
            return back()->with('error', 'Select at least one billable time log or expense.');
        }

        $invoice = DB::transaction(function () use ($project, $d, $logs, $expenses) {
            $n = $project->nextNumber('invoice_seq');
            $inv = Invoice::create([
                'project_id' => $project->id, 'creator_id' => $this->me()->id,
                'number' => sprintf('%s-INV-%04d', $project->key, $n),
                'client_name' => $d['client_name'] ?? null, 'issue_date' => $d['issue_date'], 'due_date' => $d['due_date'] ?? null,
                'tax_percent' => $d['tax_percent'] ?? 0, 'notes' => $d['notes'] ?? null,
            ]);
            foreach ($logs->groupBy('user_id') as $rows) {
                $hours = round($rows->sum('minutes') / 60, 2);
                $rate = $rows->first()->user->hourly_rate ?: $project->hourly_rate;
                $inv->items()->create([
                    'description' => 'Time — '.$rows->first()->user->name,
                    'quantity' => $hours, 'rate' => $rate, 'amount' => round($hours * $rate, 2),
                ]);
            }
            foreach ($expenses as $e) {
                $inv->items()->create(['description' => 'Expense — '.$e->title, 'quantity' => 1, 'rate' => $e->amount, 'amount' => $e->amount]);
            }
            TimeLog::whereIn('id', $logs->pluck('id'))->update(['invoice_id' => $inv->id]);
            Expense::whereIn('id', $expenses->pluck('id'))->update(['invoice_id' => $inv->id]);
            $inv->recalculate();

            return $inv;
        });

        return redirect()->route('projects.invoices.show', [$project, $invoice])->with('success', 'Invoice created.');
    }

    public function show(Project $project, Invoice $invoice)
    {
        $this->requireManage($project);
        $invoice->load('items');

        return view('invoices.show', compact('project', 'invoice'));
    }

    public function update(Request $request, Project $project, Invoice $invoice)
    {
        $this->requireManage($project);
        $d = $request->validate(['status' => 'required|in:'.implode(',', array_keys(Invoice::STATUSES))]);
        $invoice->update($d);

        return back()->with('success', 'Invoice marked '.$d['status'].'.');
    }

    public function destroy(Project $project, Invoice $invoice)
    {
        $this->requireManage($project);
        TimeLog::where('invoice_id', $invoice->id)->update(['invoice_id' => null]);
        Expense::where('invoice_id', $invoice->id)->update(['invoice_id' => null]);
        $invoice->delete();

        return redirect()->route('projects.invoices.index', $project)->with('success', 'Invoice deleted.');
    }
}
