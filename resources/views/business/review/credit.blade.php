@extends('layouts.business')
@section('content')
<section id="credit" class="view active">
  <div class="welcome"><div><h1>Credit limits</h1><p>Applied-outstanding limits per retailer (allocations only).</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Retailer</th><th>Applied outstanding</th><th>Credit limit</th><th>Utilization</th></tr></thead>
    <tbody>
      @foreach ($retailers as $retailer)
        @php $applied = (float) $retailer->applied_outstanding; $limit = (float) $retailer->credit_limit; $pct = $limit > 0 ? min(100, round($applied / $limit * 100)) : 0; @endphp
        <tr>
          <td><b>{{ $retailer->name }}</b></td>
          <td class="amount">{{ \App\Support\Money::pkr($applied) }}</td>
          <td>{{ \App\Support\Money::pkr($limit) }}</td>
          <td>{{ $pct }}%</td>
        </tr>
      @endforeach
    </tbody>
  </table></div></div>
</section>
@endsection