@extends('layouts.business')
@section('content')
<section id="bank" class="view active">
  <div class="welcome"><div><h1>Bank statement upload</h1><p>Import CSV/Excel exports — duplicates are skipped automatically.</p></div></div>
  <div class="card">
    <form method="POST" action="{{ route('business.bank.store') }}" enctype="multipart/form-data">@csrf
      <div class="dropzone">
        <div>⇧</div>
        <strong>Drop bank statement file here</strong>
        <span class="muted small">CSV or Excel · up to 15 MB</span>
        <div style="margin-top:16px"><input type="file" name="statement" accept=".csv,.txt,.xlsx,.xls" required></div>
      </div>
      <div class="formactions"><button class="btn primary" type="submit">Upload & process</button></div>
    </form>
  </div>
  <div class="card tablecard" style="margin-top:16px">
    <div class="tabletop"><h3>Import history</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>File</th><th>Status</th><th>Imported</th><th>Skipped</th><th>Uploaded</th></tr></thead>
        <tbody>
          @foreach ($statements as $statement)
            <tr>
              <td>{{ $statement->original_filename }}</td>
              <td><span class="pill {{ $statement->status === 'processed' ? 'success' : 'warning' }}">{{ ucfirst($statement->status) }}</span></td>
              <td>{{ $statement->rows_imported }}</td>
              <td>{{ $statement->rows_skipped }}</td>
              <td>{{ $statement->created_at->format('d M Y H:i') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $statements->links() }}</div>
  </div>
</section>
@endsection