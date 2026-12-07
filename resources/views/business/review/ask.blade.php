@extends('layouts.business')
@section('content')
<section id="ask" class="view active">
  <div class="welcome"><div><h1>Ask Your Ledger</h1><p>Natural-language queries (read-only). Configure an LLM API key to enable generation.</p></div></div>
  <div class="card">
    <div class="notice">MVP: connect OPENAI_API_KEY or Groq in `.env` and wire `App\Services\AskLedgerService` for SELECT-only SQL guard.</div>
    <div class="formgroup"><label>Ask a question</label><textarea class="field" placeholder="Which retailers owe me the most?"></textarea></div>
    <button type="button" class="btn primary sm" onclick="toast('Ask Your Ledger service pending API credentials.')">Run query</button>
  </div>
</section>
@endsection