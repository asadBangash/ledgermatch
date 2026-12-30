@extends('layouts.superadmin')
@section('content')
<section class="view active">
  <h1>Notifications</h1>
  <form method="POST" action="{{ route('superadmin.notifications.read-all') }}" style="margin-bottom:12px">@csrf
    <button type="submit" class="btn ghost sm">Mark all read</button>
  </form>
  @foreach ($items as $n)
    <div class="card" style="margin-bottom:10px;{{ $n->is_read ? 'opacity:.75' : '' }}">
      <b>{{ $n->title }}</b>
      <p class="muted small">{{ $n->message }}</p>
      <a href="{{ route('superadmin.notifications.read', $n) }}" class="btn sm">Open</a>
    </div>
  @endforeach
  {{ $items->links() }}
</section>
@endsection