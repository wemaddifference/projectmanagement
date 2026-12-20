<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Account;
use App\Models\Crm\Contact;
use Illuminate\Http\Request;

class ContactController extends CrmController
{
    private function rules(): array
    {
        return [
            'first_name' => 'nullable|string|max:100', 'last_name' => 'required|string|max:100', 'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:40', 'mobile' => 'nullable|string|max:40', 'job_title' => 'nullable|string|max:100',
            'account_id' => 'nullable|integer', 'owner_id' => 'nullable|integer', 'description' => 'nullable|string|max:5000',
        ];
    }

    private function clean(array $d): array
    {
        $d['account_id'] = Account::where('portal_id', $this->portalId())->where('id', $d['account_id'] ?? 0)->value('id');
        $d['owner_id'] = $this->ownerId($d['owner_id'] ?? null);

        return $d;
    }

    public function index(Request $request)
    {
        $q = Contact::with(['account', 'owner'])->where('portal_id', $this->portalId());
        if ($request->filled('account')) {
            $q->where('account_id', $request->query('account'));
        }
        if ($request->filled('q')) {
            $like = '%'.$request->query('q').'%';
            $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('email', 'like', $like));
        }
        $accounts = Account::where('portal_id', $this->portalId())->orderBy('name')->get(['id', 'name']);

        return view('crm.contacts.index', ['contacts' => $q->orderBy('last_name')->get(), 'accounts' => $accounts, 'team' => $this->team()]);
    }

    public function store(Request $request)
    {
        $d = $this->clean($request->validate($this->rules()));
        $d['portal_id'] = $this->portalId();
        $c = Contact::create($d);

        return redirect()->route('crm.contacts.show', $c)->with('success', 'Contact created.');
    }

    public function show(Contact $contact)
    {
        $this->own($contact);
        $contact->load(['account', 'owner', 'deals.stage', 'activities.owner']);
        $accounts = Account::where('portal_id', $this->portalId())->orderBy('name')->get(['id', 'name']);

        return view('crm.contacts.show', ['contact' => $contact, 'accounts' => $accounts, 'team' => $this->team()]);
    }

    public function update(Request $request, Contact $contact)
    {
        $this->own($contact);
        $d = $this->clean($request->validate($this->rules()));
        $d['owner_id'] = $this->ownerFor($contact, $request->input('owner_id') ? (int) $request->input('owner_id') : null);
        $contact->update($d);

        return back()->with('success', 'Contact updated.');
    }

    public function destroy(Contact $contact)
    {
        $this->own($contact);
        $this->requireDelete($contact);
        $contact->activities()->delete();
        $contact->delete();

        return redirect()->route('crm.contacts.index')->with('success', 'Contact deleted.');
    }
}
