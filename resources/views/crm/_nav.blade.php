<nav class="tabs">
  @foreach([['crm.dashboard','Dashboard','crm.dashboard'],['crm.leads.index','Leads','crm.leads.*'],['crm.contacts.index','Contacts','crm.contacts.*'],['crm.accounts.index','Accounts','crm.accounts.*'],['crm.deals.index','Deals','crm.deals.*'],['crm.activities.index','Activities','crm.activities.*']] as [$r,$l,$pat])<a href="{{ route($r) }}" class="{{ request()->routeIs($pat) ? 'on' : '' }}">{{ $l }}</a>@endforeach
  @if(in_array(auth()->user()->role, ['admin','manager']))<a href="{{ route('crm.stages.index') }}" class="{{ request()->routeIs('crm.stages.*') ? 'on' : '' }}">Pipeline stages</a>@endif
</nav>
