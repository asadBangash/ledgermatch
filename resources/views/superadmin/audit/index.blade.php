@extends('layouts.superadmin')
@section('content')
<section id="adminAudit" class="view active">
  <div class="welcome"><div><h1>Platform Audit Logs</h1><p>Track administrative actions, status changes, and plan updates across the platform.</p></div></div>
  <div class="card tablecard">
    <div class="tabletop">
      <h3>Administrative activity log</h3>
      <form class="filters" method="GET">
        <input class="field" name="q" value="{{ $filters['q'] }}" placeholder="Search user or action...">
        <select class="field" name="module">
          <option value="all">All modules</option>
          <option value="Business Management" @selected($filters['module']==='Business Management')>Business Management</option>
          <option value="User Management" @selected($filters['module']==='User Management')>User Management</option>
          <option value="Plans & Subscriptions" @selected($filters['module']==='Plans & Subscriptions')>Plans &amp; Subscriptions</option>
          <option value="Platform Settings" @selected($filters['module']==='Platform Settings')>Platform Settings</option>
        </select>
        <button class="btn sm" type="submit">Apply</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Actor</th><th>Module</th><th>Action</th><th>Date</th><th>Time</th></tr></thead>
        <tbody id="auditLogsTbody">
          @foreach ($logs as $log)
            <tr>
              <td>{{ $log->actor_label }}</td>
              <td>{{ $log->module }}</td>
              <td>{{ $log->action }}</td>
              <td>{{ $log->created_at->format('d M Y') }}</td>
              <td>{{ $log->created_at->format('h:i A') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $logs->links() }}</div>
  </div>
</section>
@endsection