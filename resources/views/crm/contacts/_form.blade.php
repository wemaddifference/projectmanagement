<div class="row2"><div class="f"><label>First name</label><input name="first_name"></div><div class="f"><label>Last name *</label><input name="last_name" required></div></div>
<div class="row2"><div class="f"><label>Account</label><select name="account_id"><option value="">—</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div><div class="f"><label>Job title</label><input name="job_title"></div></div>
<div class="row3"><div class="f"><label>Email</label><input type="email" name="email"></div><div class="f"><label>Phone</label><input name="phone"></div><div class="f"><label>Mobile</label><input name="mobile"></div></div>
<div class="f"><label>Owner</label><select name="owner_id">@foreach($team as $t)<option value="{{ $t->id }}" @selected($t->id === auth()->id())>{{ $t->name }}</option>@endforeach</select></div>
<div class="f"><label>Description</label><textarea name="description"></textarea></div>
