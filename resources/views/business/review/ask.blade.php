@extends('layouts.business')
@section('content')
<section id="ask" class="view active">
  <div class="welcome"><div><h1>Ask Your Ledger</h1><p>Get instant answers from your business records.</p></div></div>

  <div class="grid two" id="askQuestionGrid">
    @foreach ($questions as $q)
      <button type="button" class="card stat ask-qcard" style="text-align:left;cursor:pointer;--tint:#eef4ff" data-key="{{ $q['key'] }}">
        <div class="label">{{ $q['category'] }}</div>
        <h3 style="margin:8px 0 0;font-size:1rem">{{ $q['icon'] }} {{ $q['label'] }}</h3>
      </button>
    @endforeach
  </div>

  <div id="askAnswerPanel" class="card hidden" style="margin-top:16px">
    <div class="cardhead"><h3 id="askAnswerTitle">Answer</h3><button type="button" class="btn ghost sm" onclick="document.getElementById('askAnswerPanel').classList.add('hidden')">Close</button></div>
    <div id="askAnswerLoading" class="muted small hidden">Loading…</div>
    <div id="askAnswerBody"></div>
  </div>
</section>

@push('scripts')
<script>
const askCsrf = document.querySelector('meta[name="csrf-token"]').content;
document.querySelectorAll('.ask-qcard').forEach(btn => {
  btn.addEventListener('click', async () => {
    const key = btn.dataset.key;
    const panel = document.getElementById('askAnswerPanel');
    const body = document.getElementById('askAnswerBody');
    const loading = document.getElementById('askAnswerLoading');
    panel.classList.remove('hidden');
    body.innerHTML = '';
    loading.classList.remove('hidden');
    const res = await fetch('{{ route('business.ask.query') }}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': askCsrf, 'Accept': 'application/json' },
      body: JSON.stringify({ question_key: key }),
    });
    loading.classList.add('hidden');
    const data = await res.json();
    document.getElementById('askAnswerTitle').textContent = data.title || 'Answer';
    if (data.type === 'error') {
      body.innerHTML = '<p class="notice warn">' + (data.message || 'Unable to fetch answer.') + '</p>';
      return;
    }
    let html = '';
    if (data.summary !== undefined) {
      html += '<div class="card stat" style="--tint:#e3f8f0;margin-bottom:12px"><div class="label">' + (data.summary_label || '') + '</div><div class="value">' + data.summary + '</div></div>';
    }
    if (data.extra) html += '<p class="muted small">' + data.extra + '</p>';
  if (data.rows && data.rows.length) {
      html += '<div class="table-wrap"><table><thead><tr>';
      (data.columns || []).forEach(c => html += '<th>' + c + '</th>');
      html += '</tr></thead><tbody>';
      data.rows.forEach(row => {
        html += '<tr>';
        Object.values(row).forEach(val => html += '<td>' + val + '</td>');
        html += '</tr>';
      });
      html += '</tbody></table></div>';
    } else if (data.type !== 'summary') {
      html += '<p class="muted small">No matching records found.</p>';
    }
    body.innerHTML = html;
  });
});
</script>
@endpush
@endsection