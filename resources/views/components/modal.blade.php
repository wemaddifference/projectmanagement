@props(['id', 'title' => '', 'action' => '', 'method' => 'POST', 'wide' => false, 'files' => false, 'submit' => 'Save', 'danger' => false, 'delete' => false])
<dialog id="{{ $id }}" class="{{ $wide ? 'wide' : '' }}">
  <form method="POST" action="{{ $action }}" @if($files) enctype="multipart/form-data" @endif>
    @csrf
    <input type="hidden" name="_method" value="{{ $method }}">
    <div class="mh"><span class="mt-title">{{ $title }}</span><button type="button" class="btn ghost sm" data-close>✕</button></div>
    <div class="mb2">{{ $slot }}</div>
    <div class="mf">
      @if($delete)<button type="button" class="btn danger" data-delete-btn style="margin-right:auto;display:none">Delete</button>@endif
      <button type="button" class="btn" data-close>Cancel</button>
      <button type="submit" class="btn {{ $danger ? 'danger' : 'primary' }}">{{ $submit }}</button>
    </div>
  </form>
</dialog>
