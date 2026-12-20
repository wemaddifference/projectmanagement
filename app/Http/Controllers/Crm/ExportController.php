<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Account;
use App\Models\Crm\Contact;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;

class ExportController extends CrmController
{
    public function __invoke(string $type)
    {
        $p = $this->portalId();
        $rows = match ($type) {
            'leads' => [['First name', 'Last name', 'Company', 'Email', 'Phone', 'Status', 'Rating', 'Source', 'Est. value', 'Owner'],
                ...Lead::with('owner')->where('portal_id', $p)->get()->map(fn ($l) => [$l->first_name, $l->last_name, $l->company, $l->email, $l->phone, $l->status, $l->rating, $l->source, $l->estimated_value, $l->owner?->name])->all()],
            'contacts' => [['First name', 'Last name', 'Account', 'Email', 'Phone', 'Mobile', 'Job title', 'Owner'],
                ...Contact::with(['account', 'owner'])->where('portal_id', $p)->get()->map(fn ($c) => [$c->first_name, $c->last_name, $c->account?->name, $c->email, $c->phone, $c->mobile, $c->job_title, $c->owner?->name])->all()],
            'accounts' => [['Name', 'Industry', 'Website', 'Phone', 'Email', 'City', 'Country', 'Employees', 'Annual revenue', 'Owner'],
                ...Account::with('owner')->where('portal_id', $p)->get()->map(fn ($a) => [$a->name, $a->industry, $a->website, $a->phone, $a->email, $a->city, $a->country, $a->employees, $a->annual_revenue, $a->owner?->name])->all()],
            'deals' => [['Deal', 'Account', 'Contact', 'Stage', 'Amount', 'Expected close', 'Owner'],
                ...Deal::with(['account', 'contact', 'stage', 'owner'])->where('portal_id', $p)->get()->map(fn ($d) => [$d->name, $d->account?->name, $d->contact?->full_name, $d->stage?->name, $d->amount, $d->expected_close_date?->format('Y-m-d'), $d->owner?->name])->all()],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $i => $r) {
                fputcsv($out, $i === 0 ? $r : array_map(fn ($v) => $this->csvSafe($v), $r));
            }
            fclose($out);
        }, "crm-{$type}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
