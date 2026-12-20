<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Account;
use Illuminate\Http\Request;

class AccountController extends CrmController
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:150', 'industry' => 'nullable|string|max:100', 'website' => 'nullable|string|max:200',
            'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:150', 'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100', 'employees' => 'nullable|integer|min:0', 'annual_revenue' => 'nullable|numeric|min:0',
            'owner_id' => 'nullable|integer', 'description' => 'nullable|string|max:5000',
        ];
    }

    public function index(Request $request)
    {
        $q = Account::with('owner')->withCount(['contacts', 'deals'])->where('portal_id', $this->portalId());
        if ($request->filled('q')) {
            $q->where('name', 'like', '%'.$request->query('q').'%');
        }

        return view('crm.accounts.index', ['accounts' => $q->orderBy('name')->get(), 'team' => $this->team()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules());
        $d['portal_id'] = $this->portalId();
        $d['owner_id'] = $this->ownerId($d['owner_id'] ?? null);
        $a = Account::create($d);

        return redirect()->route('crm.accounts.show', $a)->with('success', 'Account created.');
    }

    public function show(Account $account)
    {
        $this->own($account);
        $account->load(['owner', 'contacts', 'deals.stage', 'activities.owner']);

        return view('crm.accounts.show', ['account' => $account, 'team' => $this->team()]);
    }

    public function update(Request $request, Account $account)
    {
        $this->own($account);
        $d = $request->validate($this->rules());
        $d['owner_id'] = $this->ownerFor($account, $d['owner_id'] ?? null);
        $account->update($d);

        return back()->with('success', 'Account updated.');
    }

    public function destroy(Account $account)
    {
        $this->own($account);
        $this->requireDelete($account);
        $account->activities()->delete();
        $account->delete();

        return redirect()->route('crm.accounts.index')->with('success', 'Account deleted.');
    }
}
