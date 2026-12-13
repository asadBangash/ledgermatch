function globalAdminSearchNav(q) {
  q = (q || '').toLowerCase().trim();
  document.querySelectorAll('#adminNav a.nav-btn').forEach(a => {
    a.style.display = !q || a.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

function switchAdminSettingsTab(tabKey, btnEl) {
  ['general', 'email', 'notifications', 'billing', 'security'].forEach(k => {
    const cap = k.charAt(0).toUpperCase() + k.slice(1);
    const el = document.getElementById('admTab' + cap);
    if (el) {
      el.classList.toggle('hidden', k !== tabKey);
    }
  });
  document.querySelectorAll('#adminSettings .subtab').forEach(b => b.classList.remove('active'));
  if (btnEl) {
    btnEl.classList.add('active');
  }
  const smtp = document.getElementById('admSmtpCard');
  const stripe = document.getElementById('admStripeCard');
  if (smtp) {
    smtp.classList.toggle('hidden', tabKey !== 'email');
  }
  if (stripe) {
    stripe.classList.toggle('hidden', tabKey !== 'billing');
  }
}