<div class="row2"><div class="f"><label>First name</label><input name="first_name"></div><div class="f"><label>Last name *</label><input name="last_name" required></div></div>
<div class="row2"><div class="f"><label>Company</label><input name="company"></div><div class="f"><label>Job title</label><input name="job_title"></div></div>
<div class="row2"><div class="f"><label>Email</label><input type="email" name="email"></div><div class="f"><label>Phone</label><input name="phone"></div></div>
<div class="row3"><div class="f"><label>Status</label><select name="status">@foreach(['new','contacted','qualified','unqualified'] as $k)<option value="{{ $k }}">{{ \App\Models\Crm\Lead::STATUSES[$k] }}</option>@endforeach</select></div>
  <div class="f"><label>Rating</label><select name="rating"><option value="">—</option>@foreach(\App\Models\Crm\Lead::RATINGS as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label>Source</label><select name="source"><option value="">—</option>@foreach(\App\Models\Crm\Lead::SOURCES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div></div>
<div class="row2"><div class="f"><label>Estimated value</label><input type="number" step="0.01" name="estimated_value"></div><div class="f"><label>Owner</label><select name="owner_id">@foreach($team as $t)<option value="{{ $t->id }}" @selected($t->id === auth()->id())>{{ $t->name }}</option>@endforeach</select></div></div>
<div class="f"><label>Description</label><textarea name="description"></textarea></div>
