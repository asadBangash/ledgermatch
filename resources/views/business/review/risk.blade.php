@extends('layouts.business')
@section('content')
<section id="risk" class="view active">
  <div class="welcome"><div><h1>Retailer risk</h1><p>Late %, partial %, and overdue days combined into a score.</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Retailer</th><th>Score</th><th>Label</th></tr></thead>
    <tbody>
      @foreach ($retailers as $retailer)
        @php $pill = match($retailer->risk_label){ 'high'=>'dangerpill','medium'=>'warning',default=>'success' }; @endphp
        <tr>
          <td>{{ $retailer->name }}</td>
          <td>{{ $retailer->risk_score ?? 0 }}</td>
          <td><span class="pill {{ $pill }}">{{ ucfirst($retailer->risk_label ?? 'low') }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table></div></div>
</section>
@endsection