@extends('layouts.business')
@section('content')
<section id="credit" class="view active">
  <div class="welcome"><div><h1>Credit limits</h1><p>Applied-outstanding limits per retailer (allocations only).</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Retailer</th><th>Applied outstanding</th><th>Credit limit</th><th>Utilization</th><th>Actions</th></tr></thead>
    <tbody>
      @foreach ($retailers as $retailer)
        @php $applied = (float) $retailer->applied_outstanding; $limit = (float) $retailer->credit_limit; $pct = $limit > 0 ? min(100, round($applied / $limit * 100)) : 0; @endphp
        <tr>
          <td><b>{{ $retailer->name }}</b></td>
          <td class="amount">{{ \App\Support\Money::pkr($applied) }}</td>
          <td id="limit-cell-{{ $retailer->id }}">{{ \App\Support\Money::pkr($limit) }}</td>
          <td>{{ $pct }}%</td>
          <td>
            <button type="button" class="btn sm" data-edit-credit data-id="{{ $retailer->id }}" data-name="{{ $retailer->name }}" data-limit="{{ number_format($limit, 2, '.', '') }}">Edit</button>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div></div>
</section>

<div id="creditLimitModal" class="modal-backdrop hidden">
  <div class="modal-card" style="max-width:440px">
    <div class="cardhead"><h3>Edit credit limit</h3><button type="button" class="btn ghost sm" onclick="closeCreditLimitModal()">✕</button></div>
    <p class="muted small" id="creditLimitRetailerLabel"></p>
    <div class="formgroup"><label>Credit limit (PKR)</label><input class="field" id="creditLimitInput" type="number" min="0" step="0.01"></div>
    <div class="formactions">
      <button type="button" class="btn ghost" onclick="closeCreditLimitModal()">Cancel</button>
      <button type="button" class="btn primary" id="creditLimitSaveBtn">Save</button>
    </div>
  </div>
</div>

@push('scripts')
<script>
let creditLimitRetailerId = null;
const csrf = document.querySelector('meta[name="csrf-token"]').content;
function openCreditLimitModal(id, name, limit) {
  creditLimitRetailerId = id;
  document.getElementById('creditLimitRetailerLabel').textContent = name;
  document.getElementById('creditLimitInput').value = limit;
  document.getElementById('creditLimitModal').classList.remove('hidden');
}
function closeCreditLimitModal() {
  document.getElementById('creditLimitModal').classList.add('hidden');
  creditLimitRetailerId = null;
}
document.querySelectorAll('[data-edit-credit]').forEach(btn => {
  btn.addEventListener('click', () => openCreditLimitModal(btn.dataset.id, btn.dataset.name, btn.dataset.limit));
});
document.getElementById('creditLimitSaveBtn').addEventListener('click', async () => {
  if (!creditLimitRetailerId) return;
  const value = document.getElementById('creditLimitInput').value;
  const res = await fetch(`/app/credit-limits/${creditLimitRetailerId}`, {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    body: JSON.stringify({ credit_limit: value }),
  });
  const data = await res.json();
  if (data.ok) {
    document.getElementById('limit-cell-' + creditLimitRetailerId).textContent = data.credit_limit_display;
    toast('Credit limit updated.');
    closeCreditLimitModal();
  } else {
    toast('Could not update credit limit.');
  }
});
</script>
@endpush
@endsection