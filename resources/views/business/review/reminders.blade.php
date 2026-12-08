@extends('layouts.business')
@section('content')
<section id="reminders" class="view active">
  <div class="welcome"><div><h1>Reminders</h1><p>Configure automatic overdue email reminders and review delivery history.</p></div></div>

  <div class="grid stats" style="margin-bottom:16px">
    <div class="card stat" style="--tint:#e8efff"><div class="label">Automatic reminders</div><div class="value">{{ $stats['auto_enabled'] ? 'On' : 'Off' }}</div></div>
    <div class="card stat" style="--tint:#fff1da"><div class="label">Overdue threshold</div><div class="value">{{ $stats['threshold'] }}d</div></div>
    <div class="card stat" style="--tint:#eef4ff"><div class="label">Eligible invoices</div><div class="value">{{ $stats['eligible'] }}</div></div>
    <div class="card stat" style="--tint:#e3f8f0"><div class="label">Emails sent</div><div class="value">{{ $stats['sent'] }}</div></div>
    <div class="card stat" style="--tint:#ede9fe"><div class="label">Pending / Failed</div><div class="value">{{ $stats['pending'] }} / {{ $stats['failed'] }}</div></div>
    <div class="card stat" style="--tint:#ffeaec"><div class="label">Last scheduler run</div><div class="value" style="font-size:1rem">{{ $stats['last_run']?->format('d M Y H:i') ?? '—' }}</div></div>
  </div>

  <div class="grid two">
    <div class="card" style="max-width:100%">
      <h3>Automatic reminder settings</h3>
      <form method="POST" action="{{ route('business.reminders.settings') }}">@csrf
        <div class="switch-row"><div><b>Enable automatic email reminders</b></div><input type="checkbox" name="auto_reminders_enabled" value="1" @checked($settings->auto_reminders_enabled)></div>
        <div class="formgrid">
          <div class="formgroup"><label>Overdue threshold (days)</label><input class="field" type="number" name="overdue_threshold_days" min="1" value="{{ $settings->overdue_threshold_days }}"></div>
          <div class="formgroup"><label>Reminder cooldown (days)</label><input class="field" type="number" name="cooldown_days" min="1" value="{{ $settings->cooldown_days }}"></div>
          <div class="formgroup"><label>SMTP source</label>
            <select class="field" name="smtp_mode">
              <option value="platform" @selected($settings->smtp_mode==='platform')>Use Super Admin SMTP</option>
              <option value="custom" @selected($settings->smtp_mode==='custom')>Use My Own SMTP</option>
            </select>
          </div>
          <div class="formgroup full"><label>Email subject</label><input class="field" name="email_subject" value="{{ $settings->email_subject }}"></div>
          <div class="formgroup full"><label>Email message template</label><textarea class="field" name="email_body_template" rows="8">{{ $settings->email_body_template }}</textarea>
            <div class="muted small">Variables: @{{business_name}}, @{{retailer_name}}, @{{invoice_number}}, @{{invoice_date}}, @{{due_date}}, @{{outstanding_amount}}, @{{payment_instructions}}</div>
          </div>
          <div class="formgroup full"><label>Payment instructions (optional)</label><textarea class="field" name="payment_instructions" rows="3">{{ $settings->payment_instructions }}</textarea></div>
        </div>
        <div class="formactions"><button class="btn primary" type="submit">Save reminder settings</button>
          <a class="btn ghost sm" href="{{ route('business.smtp.index') }}">Email / SMTP configuration</a></div>
      </form>
    </div>

    <div class="card tablecard">
      <div class="cardhead"><h3>Eligible invoices (manual send)</h3></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Retailer</th><th>Outstanding</th><th>Action</th></tr></thead>
        <tbody>
          @forelse ($eligible as $invoice)
            <tr>
              <td>{{ $invoice->invoice_number }}</td>
              <td>{{ $invoice->retailer->name }}<div class="muted small">{{ $invoice->retailer->email ?? 'No email' }}</div></td>
              <td>{{ \App\Support\Money::pkr($invoice->outstandingBalance()) }}</td>
              <td>
                <form method="POST" action="{{ route('business.reminders.send') }}" onsubmit="return confirm('Send payment reminder email for invoice {{ $invoice->invoice_number }}?')">@csrf
                  <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
                  <button class="btn sm" type="submit">Send reminder</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted small">No eligible invoices at current threshold / cooldown.</td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="card tablecard" style="margin-top:16px">
    <div class="tabletop">
      <h3>Reminder history</h3>
      <form class="filters" method="GET">
        <select class="field" name="status">
          <option value="">All statuses</option>
          @foreach (['sent','pending','failed','skipped'] as $st)
            <option value="{{ $st }}" @selected(request('status')===$st)>{{ ucfirst($st) }}</option>
          @endforeach
        </select>
        <input class="field" type="date" name="date_from" value="{{ request('date_from') }}">
        <input class="field" type="date" name="date_to" value="{{ request('date_to') }}">
        <button class="btn sm" type="submit">Filter</button>
      </form>
    </div>
    <div class="table-wrap"><table>
      <thead><tr><th>Retailer</th><th>Invoice</th><th>Status</th><th>Trigger</th><th>Recipient</th><th>Date</th><th>Notes</th></tr></thead>
      <tbody>
        @foreach ($history as $log)
          <tr>
            <td>{{ $log->retailer?->name }}</td>
            <td>{{ $log->invoice?->invoice_number ?? '—' }}</td>
            <td><span class="pill {{ $log->email_status==='sent'?'success':($log->email_status==='failed'?'dangerpill':'info') }}">{{ ucfirst($log->email_status) }}</span></td>
            <td>{{ ucfirst($log->trigger_type) }}</td>
            <td>{{ $log->recipient_email ?? '—' }}</td>
            <td>{{ $log->created_at->format('d M Y H:i') }}</td>
            <td class="muted small">{{ $log->failure_reason }}</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    <div style="padding:12px 16px">{{ $history->withQueryString()->links() }}</div>
  </div>
</section>
@endsection