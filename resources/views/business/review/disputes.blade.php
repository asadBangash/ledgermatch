@extends('layouts.business')
@section('content')
<section id="disputes" class="view active">
  <div class="welcome"><div><h1>Disputes</h1><p>Conflicting retailer claims or manual review cases.</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Payment</th><th>Status</th><th>Reason</th></tr></thead>
    <tbody>
      @forelse ($disputes as $dispute)
        <tr>
          <td>{{ $dispute->payment->transaction_reference ?: 'PMT-'.$dispute->payment_id }}</td>
          <td><span class="pill warning">{{ ucfirst($dispute->status) }}</span></td>
          <td>{{ $dispute->reason }}</td>
        </tr>
      @empty
        <tr><td colspan="3" class="muted small">No open disputes.</td></tr>
      @endforelse
    </tbody>
  </table></div><div style="padding:12px 16px">{{ $disputes->links() }}</div></div>
</section>
@endsection