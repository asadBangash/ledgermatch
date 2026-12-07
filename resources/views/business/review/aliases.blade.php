@extends('layouts.business')
@section('content')
<section id="aliases" class="view active">
  <div class="welcome"><div><h1>Learned aliases</h1><p>Sender names learned from trustworthy matches only.</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Sender (bank)</th><th>Retailer</th><th>Source</th><th>Learned</th></tr></thead>
    <tbody>
      @foreach ($aliases as $alias)
        <tr>
          <td>{{ $alias->sender_name_raw }}</td>
          <td>{{ $alias->retailer->name }}</td>
          <td>{{ $alias->source }}</td>
          <td>{{ $alias->created_at->format('d M Y') }}</td>
        </tr>
      @endforeach
    </tbody>
  </table></div><div style="padding:12px 16px">{{ $aliases->links() }}</div></div>
</section>
@endsection