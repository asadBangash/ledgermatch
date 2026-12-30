@extends('layouts.business')
@section('content')
<section class="view active">
  <div class="welcome"><h1>Notifications</h1></div>
  <form method="POST" action="{{ route('business.notifications.read-all') }}" style="margin-bottom:12px">@csrf
    <button type="submit" class="btn ghost sm">Mark all read</button>
  </form>
  @foreach ($items as $n)
    <div class="card" style="margin-bottom:10px;{{ $n->is_read ? 'opacity:.75' : '' }}">
      <b>{{ $n->title }}</b>
      <p class="muted small">{{ $n->message }}</p>
      <a href="{{ route('business.notifications.read', $n) }}" class="btn sm">{{ $n->is_read ? 'Open' : 'Mark read & open' }}</a>
    </div>
  @endforeach
  {{ $items->links() }}
</section>
@endsection