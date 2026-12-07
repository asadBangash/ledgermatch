@extends('layouts.business')
@section('content')
<section id="profile" class="view active">
  <div class="welcome">
    <div>
      <h1>Owner profile</h1>
      <p id="profOwnerSub">Business owner &middot; {{ $user->business->name }}</p>
    </div>
  </div>
  <div class="card" style="max-width:600px">
    <p><b id="profOwnerName">{{ $user->name }}</b></p>
    <form method="POST" action="{{ route('business.profile.update') }}" style="margin-top:14px">
      @csrf
      <div class="formgrid">
        <div class="formgroup full">
          <label>Full name</label>
          <input class="field" name="name" id="profNameInput" value="{{ $user->name }}">
        </div>
        <div class="formgroup full">
          <label>Phone</label>
          <input class="field" name="phone" value="{{ $user->phone }}">
        </div>
      </div>
      <div class="formactions">
        <button class="btn primary" type="submit">Save profile</button>
      </div>
    </form>
  </div>
</section>
@endsection