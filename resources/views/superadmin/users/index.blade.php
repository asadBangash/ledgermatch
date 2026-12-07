@extends('layouts.superadmin')
@section('content')
<section id="adminUsers" class="view active">
  <div class="welcome">
    <div><h1>User Management</h1><p>Manage business owners and staff accounts, roles, permissions, and account status.</p></div>
  </div>
  <div class="card tablecard">
    <div class="tabletop">
      <h3>Platform users</h3>
      <form class="filters" method="GET">
        <input class="field" name="q" value="{{ $filters['q'] }}" placeholder="Search user, email or business...">
        <select class="field" name="role">
          <option value="all">All roles</option>
          <option value="Business Owner" @selected($filters['role']==='Business Owner')>Business Owner</option>
          <option value="Accounting Staff" @selected($filters['role']==='Accounting Staff')>Accounting Staff</option>
        </select>
        <select class="field" name="status">
          <option value="all">All statuses</option>
          <option value="Active" @selected($filters['status']==='Active')>Active</option>
          <option value="Disabled" @selected($filters['status']==='Disabled')>Disabled</option>
        </select>
        <button class="btn sm" type="submit">Apply</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>User</th><th>Associated business</th><th>Role &amp; permissions</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody id="adminUsersTbody">
          @foreach ($users as $user)
            @php $roleLabel = \App\Support\AdminDisplay::userRoleLabel($user->role); @endphp
            <tr>
              <td><b>{{ $user->name }}</b><div class="muted small">{{ $user->email }}</div></td>
              <td>{{ $user->business?->name }}</td>
              <td><span class="pill info">{{ $roleLabel }}</span><div class="muted small" style="margin-top:3px">{{ $user->permissions_summary }}</div></td>
              <td>{{ $user->created_at->format('d M Y') }}</td>
              <td><span class="pill {{ $user->status === 'active' ? 'success' : 'dangerpill' }}">{{ ucfirst($user->status) }}</span></td>
              <td>
                <div class="actions">
                  <form method="POST" action="{{ route('superadmin.users.cycle-role', $user) }}" style="display:inline">@csrf<button type="submit" class="iconbtn">Role</button></form>
                  <form method="POST" action="{{ route('superadmin.users.toggle', $user) }}" style="display:inline">@csrf
                    <button type="submit" class="iconbtn">{{ $user->status === 'active' ? 'Disable' : 'Activate' }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection