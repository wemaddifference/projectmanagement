<span class="avs">@foreach($users->take(3) as $a)<x-avatar :user="$a"/>@endforeach @if($users->count() > 3)<span class="av" style="background:#94a3b8">+{{ $users->count() - 3 }}</span>@endif</span>
