<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Account;
use App\Models\Crm\Contact;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadController extends CrmController
{
    private function rules(): array
    {
        return [
            'first_name' => 'nullable|string|max:100', 'last_name' => 'required|string|max:100', 'company' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150', 'phone' => 'nullable|string|max:40', 'job_title' => 'nullable|string|max:100',
            'source' => 'nullable|in:'.implode(',', array_keys(Lead::SOURCES)),
            'status' => 'nullable|in:new,contacted,qualified,unqualified',
            'rating' => 'nullable|in:hot,warm,cold', 'estimated_value' => 'nullable|numeric|min:0|max:99999999999',
            'owner_id' => 'nullable|integer', 'description' => 'nullable|string|max:5000',
        ];
    }

    public function index(Request $request)
    {
        $q = Lead::with('owner')->where('portal_id', $this->portalId());
        $status = $request->query('status');
        if ($status === 'open') {
            $q->whereNotIn('status', ['converted', 'unqualified']);
        } elseif ($status) {
            $q->where('status', $status);
        }
        foreach (['rating', 'source'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->query($f));
            }
        }
        if ($request->query('owner') === 'me') {
            $q->where('owner_id', $this->me()->id);
        } elseif ($request->filled('owner')) {
            $q->where('owner_id', $request->query('owner'));
        }
        if ($request->filled('q')) {
            $like = '%'.$request->query('q').'%';
            $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('company', 'like', $like)->orWhere('email', 'like', $like));
        }
        $leads = $q->latest()->get();

        return view('crm.leads.index', ['leads' => $leads, 'team' => $this->team()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules());
        $d['portal_id'] = $this->portalId();
        $d['owner_id'] = $this->ownerId($d['owner_id'] ?? null);
        $d['status'] = $d['status'] ?? 'new';
        $lead = Lead::create($d);

        return redirect()->route('crm.leads.show', $lead)->with('success', 'Lead created.');
    }

    public function show(Lead $lead)
    {
        $this->own($lead);
        $lead->load(['owner', 'activities.owner', 'contact', 'account', 'deal']);

        return view('crm.leads.show', ['lead' => $lead, 'team' => $this->team(), 'stages' => $this->stages()->where('type', 'open')]);
    }

    public function update(Request $request, Lead $lead)
    {
        $this->own($lead);
        abort_if($lead->is_converted, 422, 'Converted leads are read-only.');
        $d = $request->validate($this->rules());
        $d['owner_id'] = $this->ownerFor($lead, $d['owner_id'] ?? null);
        if (empty($d['status'])) {
            unset($d['status']);
        }
        $lead->update($d);

        return back()->with('success', 'Lead updated.');
    }

    public function destroy(Lead $lead)
    {
        $this->own($lead);
        $this->requireDelete($lead);
        $lead->activities()->delete();
        $lead->delete();

        return redirect()->route('crm.leads.index')->with('success', 'Lead deleted.');
    }

    /** Convert a lead into an account + contact (+ optional deal). */
    public function convert(Request $request, Lead $lead)
    {
        $this->own($lead);
        if ($lead->is_converted) {
            return back()->with('error', 'This lead is already converted.');
        }
        $d = $request->validate([
            'create_deal' => 'nullable|boolean', 'deal_name' => 'nullable|string|max:200', 'deal_amount' => 'nullable|numeric|min:0',
            'stage_id' => 'nullable|integer', 'close_date' => 'nullable|date',
        ]);
        $portal = $this->portalId();
        $stages = $this->stages();

        $contact = DB::transaction(function () use ($lead, $d, $portal, $stages, $request) {
            $account = null;
            if ($lead->company) {
                $account = Account::where('portal_id', $portal)->whereRaw('lower(name) = ?', [mb_strtolower($lead->company)])->first()
                    ?? Account::create(['portal_id' => $portal, 'owner_id' => $lead->owner_id, 'name' => $lead->company, 'phone' => $lead->phone]);
            }
            $contact = Contact::create([
                'portal_id' => $portal, 'account_id' => $account?->id, 'owner_id' => $lead->owner_id, 'first_name' => $lead->first_name,
                'last_name' => $lead->last_name, 'email' => $lead->email, 'phone' => $lead->phone, 'job_title' => $lead->job_title,
                'source' => $lead->source, 'description' => $lead->description,
            ]);
            $deal = null;
            if ($request->boolean('create_deal')) {
                $stage = $stages->where('type', 'open')->firstWhere('id', $d['stage_id'] ?? 0) ?? $stages->firstWhere('type', 'open');
                $deal = Deal::create([
                    'portal_id' => $portal, 'owner_id' => $lead->owner_id, 'account_id' => $account?->id, 'contact_id' => $contact->id,
                    'stage_id' => $stage->id, 'name' => $d['deal_name'] ?: ($lead->company ?: $lead->full_name).' deal',
                    'amount' => $d['deal_amount'] ?? $lead->estimated_value ?? 0, 'expected_close_date' => $d['close_date'] ?? null, 'source' => $lead->source,
                ]);
            }
            // history follows the person
            $lead->activities()->update(['related_type' => $contact->getMorphClass(), 'related_id' => $contact->id]);
            $lead->update([
                'status' => 'converted', 'converted_at' => now(), 'converted_contact_id' => $contact->id,
                'converted_account_id' => $account?->id, 'converted_deal_id' => $deal?->id,
            ]);

            return $contact;
        });

        return redirect()->route('crm.contacts.show', $contact)->with('success', 'Lead converted.');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
        $h = fopen($request->file('file')->getRealPath(), 'r');
        $head = array_map(fn ($c) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c))), (array) fgetcsv($h));
        $map = array_flip($head);
        if (! isset($map['last_name'])) {
            return back()->with('error', 'CSV needs a header row with at least a last_name column.');
        }
        $n = 0;
        $skipped = 0;
        while (($row = fgetcsv($h)) !== false && $n < 1000) {
            $get = fn ($k) => isset($map[$k]) ? trim((string) ($row[$map[$k]] ?? '')) ?: null : null;
            if (! $get('last_name')) {
                $skipped++;
                continue;
            }
            $email = $get('email');
            Lead::create([
                'portal_id' => $this->portalId(), 'owner_id' => $this->me()->id, 'first_name' => $get('first_name'), 'last_name' => mb_substr($get('last_name'), 0, 100),
                'company' => $get('company'), 'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null, 'phone' => $get('phone'),
                'job_title' => $get('job_title'), 'source' => array_key_exists((string) $get('source'), Lead::SOURCES) ? $get('source') : 'other', 'status' => 'new',
            ]);
            $n++;
        }
        fclose($h);

        return back()->with('success', "Imported {$n} lead(s)".($skipped ? ", skipped {$skipped} without a last name" : '').'.');
    }
}
