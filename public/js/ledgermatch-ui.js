/* ==================== STATE & SAMPLE DATA ==================== */
const state = {
  sessionRole: null, // 'business' | 'superadmin' | null
  businessOwner: {
    name: "Assad Rehman",
    businessName: "Rehman Distributors",
    city: "Peshawar",
    phone: "+92 300 1234567",
    email: "assad@rehmandist.pk"
  },
  businesses: [
    { id: "BIZ-101", name: "Rehman Distributors", owner: "Assad Rehman", email: "assad@rehmandist.pk", phone: "+92 300 1234567", city: "Peshawar", regDate: "12 Jan 2026", plan: "Growth Distributor", expiry: "12 Jan 2027", subStatus: "Active", amount: 18500, cycle: "Monthly", status: "Active", retailers: 128, invoices: 1284, payments: "Rs. 846,200" },
    { id: "BIZ-102", name: "Khyber Wholesale & Co.", owner: "Tariq Mehmood", email: "tariq@khyberws.pk", phone: "+92 333 5829104", city: "Peshawar", regDate: "04 Feb 2026", plan: "Enterprise Wholesale", expiry: "04 Feb 2027", subStatus: "Active", amount: 42000, cycle: "Monthly", status: "Active", retailers: 245, invoices: 3420, payments: "Rs. 4,920,000" },
    { id: "BIZ-103", name: "Derajat FMCG Supply", owner: "Waqar Ahmad", email: "waqar@derajatfmcg.pk", phone: "+92 312 9044112", city: "D.I. Khan", regDate: "19 Mar 2026", plan: "Growth Distributor", expiry: "19 Mar 2027", subStatus: "Active", amount: 18500, cycle: "Monthly", status: "Active", retailers: 94, invoices: 1105, payments: "Rs. 1,640,000" },
    { id: "BIZ-104", name: "Bannu Trade Linkers", owner: "Sajid Afridi", email: "sajid@bannutrade.pk", phone: "+92 345 7119083", city: "Bannu", regDate: "28 Apr 2026", plan: "Starter Wholesale", expiry: "15 Nov 2026", subStatus: "Expired", amount: 8500, cycle: "Monthly", status: "Active", retailers: 61, invoices: 540, payments: "Rs. 710,000" },
    { id: "BIZ-105", name: "Suleman Trading Co.", owner: "Kamran Suleman", email: "kamran@sulemantrade.pk", phone: "+92 301 6645201", city: "Peshawar", regDate: "10 Jun 2026", plan: "Growth Distributor", expiry: "01 Nov 2026", subStatus: "Expired", amount: 18500, cycle: "Monthly", status: "Suspended", retailers: 77, invoices: 690, payments: "Rs. 530,000" }
  ],
  users: [
    { id: "USR-1", name: "Assad Rehman", email: "assad@rehmandist.pk", business: "Rehman Distributors", role: "Business Owner", permissions: "Full Ledger, Reconciliation, Settings", joined: "12 Jan 2026", status: "Active" },
    { id: "USR-2", name: "Bilal Shah", email: "bilal.acc@rehmandist.pk", business: "Rehman Distributors", role: "Accounting Staff", permissions: "Invoices, Payments, Reconciliation", joined: "02 Feb 2026", status: "Active" },
    { id: "USR-3", name: "Tariq Mehmood", email: "tariq@khyberws.pk", business: "Khyber Wholesale & Co.", role: "Business Owner", permissions: "Full Ledger, Reconciliation, Settings", joined: "04 Feb 2026", status: "Active" },
    { id: "USR-4", name: "Waqar Ahmad", email: "waqar@derajatfmcg.pk", business: "Derajat FMCG Supply", role: "Business Owner", permissions: "Full Ledger, Reconciliation, Settings", joined: "19 Mar 2026", status: "Active" },
    { id: "USR-5", name: "Kamran Suleman", email: "kamran@sulemantrade.pk", business: "Suleman Trading Co.", role: "Business Owner", permissions: "Limited (Account Suspended)", joined: "10 Jun 2026", status: "Disabled" }
  ],
  plans: [
    { id: "PLN-1", name: "Starter Wholesale", pricePKR: 8500, billing: "Monthly", maxRetailers: 100, maxBankUploads: 25, features: "Tier-1 & Tier-2 matching, Aging & Credit limits" },
    { id: "PLN-2", name: "Growth Distributor", pricePKR: 18500, billing: "Monthly", maxRetailers: 300, maxBankUploads: 100, features: "Alias learning, Retailer self-confirmation, Reminders" },
    { id: "PLN-3", name: "Enterprise Wholesale", pricePKR: 42000, billing: "Monthly", maxRetailers: 1500, maxBankUploads: 500, features: "Multi-staff access, Ask Your Ledger, Priority exports" }
  ],
  auditLogs: [
    { actor: "Super Admin (SA-01)", module: "Plans & Subscriptions", action: "Verified Growth Distributor plan quota (300 retailers)", date: "07 Dec 2026", time: "10:15 AM" },
    { actor: "Super Admin (SA-01)", module: "Business Management", action: "Suspended Suleman Trading Co. due to overdue billing", date: "06 Dec 2026", time: "04:40 PM" },
    { actor: "Super Admin (SA-01)", module: "User Management", action: "Enabled accounting staff seat for Rehman Distributors", date: "05 Dec 2026", time: "11:05 AM" },
    { actor: "Super Admin (SA-01)", module: "Platform Settings", action: "Updated default bank statement upload limit to 15 MB", date: "03 Dec 2026", time: "02:20 PM" }
  ]
};

const ownerTitles = {
  dashboard:"Dashboard", retailers:"Retailers", invoices:"Invoices", invoiceform:"Create invoice",
  payments:"Payments", bank:"Bank statement upload", reconciliation:"Reconciliation",
  pending:"Pending confirmation", unallocated:"Unallocated cash",
  allocations:"Allocation audit", aliases:"Learned aliases", credit:"Credit limits",
  risk:"Retailer risk", aging:"Outstanding & aging", reminders:"Collection reminders",
  ask:"Ask Your Ledger", reports:"Reports & analytics", subscription:"Subscription & billing", settings:"Business settings",
  profile:"Owner profile", retailerportal:"Retailer confirmation"
};

const adminTitles = {
  adminDashboard:"Super Admin Dashboard",
  adminBusinesses:"Business Management",
  adminUsers:"User Management",
  adminPlans:"Plans & Subscriptions",
  adminSettings:"Platform Settings",
  adminAudit:"Audit Logs"
};

/* ==================== AUTH & ROLE SWITCHING ==================== */
function authMode(mode) {
  ["login", "adminLogin", "register", "forgot"].forEach(m => {
    document.getElementById(m + "Box").classList.toggle("hidden", m !== mode);
  });
  const hero = document.getElementById("authHero");
  const title = document.getElementById("heroTitle");
  const desc = document.getElementById("heroDesc");
  if (mode === "adminLogin") {
    hero.classList.add("admin-hero");
    title.innerHTML = 'Platform oversight.<br><span style="color:#a5b4fc">Clean tenant governance.</span>';
    desc.textContent = "Super Admin portal for managing registered businesses, subscriptions, user access, and platform audit logs—separate from individual business ledgers.";
  } else {
    hero.classList.remove("admin-hero");
    title.innerHTML = 'Know what’s paid.<br><span style="color:#65d5dc">Own what’s outstanding.</span>';
    desc.textContent = "Invoice and payment reconciliation built for wholesalers and distributors. Keep your business ledger clear with automated matching, credit risk visibility, or switch to Super Admin to oversee platform tenants.";
  }
}

function loginDemoBusiness() {
  state.sessionRole = "business";
  document.getElementById("auth").classList.add("hidden");
  document.getElementById("adminPortal").classList.add("hidden");
  document.getElementById("workspace").classList.remove("hidden");
  syncBusinessBranding();
  showView("dashboard");
  toast("Signed in as Demo Business User (Rehman Distributors).");
}

function handleOwnerLogin(e) {
  e.preventDefault();
  const u = document.getElementById("loginUser").value.trim();
  if (!u) return toast("Please enter an email or username.");
  loginDemoBusiness();
}

function loginDemoSuperAdmin() {
  state.sessionRole = "superadmin";
  document.getElementById("auth").classList.add("hidden");
  document.getElementById("workspace").classList.add("hidden");
  document.getElementById("adminPortal").classList.remove("hidden");
  renderAllAdminViews();
  showAdminView("adminDashboard");
  logAudit("Super Admin (Demo)", "User Management", "Signed into Super Admin Portal");
  toast("Signed in to Super Admin Portal.");
}

function handleSuperAdminLogin(e) {
  e.preventDefault();
  const otp = document.getElementById("adminOtp").value.trim();
  if (otp.length < 4) return toast("Enter a valid 4–6 digit verification code.");
  loginDemoSuperAdmin();
}

function handleRegisterBusiness(e) {
  e.preventDefault();
  const owner = document.getElementById("regOwner").value.trim();
  const biz = document.getElementById("regBiz").value.trim();
  const city = document.getElementById("regCity").value;
  const phone = document.getElementById("regPhone").value.trim();
  const email = document.getElementById("regEmail").value.trim();
  const p1 = document.getElementById("regPass").value;
  const p2 = document.getElementById("regPass2").value;
  if (p1 !== p2) return toast("Passwords do not match.");

  state.businessOwner = { name: owner, businessName: biz, city, phone, email };
  state.businesses.unshift({
    id: "BIZ-" + (106 + state.businesses.length),
    name: biz, owner, email, phone, city,
    regDate: "07 Dec 2026", plan: "Starter Wholesale", expiry: "07 Jan 2027",
    subStatus: "Active", amount: 8500, cycle: "Monthly", status: "Active",
    retailers: 0, invoices: 0, payments: "Rs. 0"
  });
  logAudit("Self-Registration", "Business Management", `Registered new business workspace: ${biz} (${city})`);
  loginDemoBusiness();
  toast(`Workspace created for ${biz}.`);
}

function handleForgotPassword(e) {
  e.preventDefault();
  const em = document.getElementById("forgotEmail").value.trim();
  toast(`Password reset instructions simulated for ${em}.`);
  authMode("login");
}

function logoutToGateway() {
  state.sessionRole = null;
  document.getElementById("workspace").classList.add("hidden");
  document.getElementById("adminPortal").classList.add("hidden");
  document.getElementById("auth").classList.remove("hidden");
  authMode("login");
  toast("Logged out to login options.");
}

/* ==================== BUSINESS VIEW & HELPERS ==================== */
function syncBusinessBranding() {
  const { name, businessName } = state.businessOwner;
  const initials = name.split(" ").map(w => w[0]).join("").slice(0, 2).toUpperCase() || "AR";
  document.getElementById("dashGreeting").textContent = `Good morning, ${name.split(" ")[0]} 👋`;
  document.getElementById("tenantPill").textContent = businessName;
  document.getElementById("sideTenantInfo").textContent = `Tenant: ${businessName} · Isolated Ledger`;
  document.getElementById("ownerAvatar").textContent = initials;
  document.getElementById("setBizName").value = businessName;
  document.getElementById("setBizCity").value = state.businessOwner.city;
  document.getElementById("profOwnerName").textContent = name;
  document.getElementById("profOwnerSub").textContent = `Business owner · ${businessName}`;
  document.getElementById("profNameInput").value = name;
}

function showView(id) {
  if (!ownerTitles[id]) return;
  document.querySelectorAll("#workspace .view").forEach(v => v.classList.toggle("active", v.id === id));
  document.querySelectorAll("#ownerNav button").forEach(b => b.classList.toggle("active", b.dataset.view === id));
  document.getElementById("pageTitle").textContent = ownerTitles[id];
  document.getElementById("crumb").textContent = ownerTitles[id];
  document.getElementById("sidebar").classList.remove("open");
  window.scrollTo(0, 0);
}

document.querySelectorAll("#ownerNav button").forEach(b => {
  b.addEventListener("click", () => showView(b.dataset.view));
});

function runDemoReconciliation() {
  toast("Reconciliation simulated: 27 auto-allocated, 8 pending confirmation, 7 unallocated.");
  if (document.getElementById("reconRunBadge")) {
    document.getElementById("reconRunBadge").textContent = "Completed · Just now";
  }
}

function confirmReverse(allocCode) {
  openModal("Reverse allocation?", "", `
    <p class="muted">Reversing <b>${allocCode}</b> will restore the invoice's unpaid/partial balance and remove any sender alias learned solely from this match. Allocation history is preserved.</p>
  `, `<button class="btn ghost" onclick="closeModal()">Keep</button><button class="btn danger" onclick="toast('Allocation ${allocCode} reversal simulated.');closeModal()">Confirm reverse</button>`);
}

function updateReminderLang() {
  const lang = document.getElementById("reminderLang").value;
  const ta = document.getElementById("reminderText");
  if (lang === "Urdu") {
    ta.value = "السلام علیکم Ali Traders، آپ کے کھاتے میں Rs. 182,000 واجب الادا ہیں۔ اگر آپ نے رقم منتقل کر دی ہے تو براہ کرم تصدیقی لنک پر ٹرانزیکشن آئی ڈی درج کریں۔ شکریہ۔";
  } else if (lang === "English") {
    ta.value = "Hello Ali Traders, your account currently has an outstanding balance of Rs. 182,000. If you have already transferred payment, please enter your bank transaction ID via the secure confirmation link. Thank you.";
  } else {
    ta.value = "Assalam-o-Alaikum Ali Traders, aap ke account mein Rs. 182,000 outstanding hain. Kindly payment status share kar dein. Agar aap ne payment already transfer ki hai, please secure confirmation link par apna bank transaction ID enter kar dein. Shukriya.";
  }
}

function answerAsk() {
  const q = document.getElementById("askInput").value.trim();
  const a = document.getElementById("askAnswer");
  if (!q) {
    a.textContent = "Please enter a question about your invoices, payments, or retailers.";
    a.classList.remove("hidden");
    return;
  }
  a.textContent = `Read-only summary for "${q}": Ali Traders has Rs. 182,000 outstanding (oldest due 63 days), Malik Karyana has Rs. 124,500, and unallocated cash stands at Rs. 184,500. (Simulated prototype response)`;
  a.classList.remove("hidden");
}

function saveBusinessSettings() {
  state.businessOwner.businessName = document.getElementById("setBizName").value.trim() || state.businessOwner.businessName;
  state.businessOwner.city = document.getElementById("setBizCity").value.trim() || state.businessOwner.city;
  syncBusinessBranding();
  toast("Business settings updated in prototype state.");
}

function saveOwnerProfile() {
  const n = document.getElementById("profNameInput").value.trim();
  if (n) state.businessOwner.name = n;
  syncBusinessBranding();
  toast("Owner profile updated in prototype state.");
}

function filterTable(input, tableId) {
  const q = input.value.toLowerCase();
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
    tr.style.display = tr.innerText.toLowerCase().includes(q) ? "" : "none";
  });
}

function filterRetailerRisk(level) {
  document.querySelectorAll("#retailerTable tbody tr").forEach(tr => {
    tr.style.display = (level === "all" || tr.dataset.risk === level) ? "" : "none";
  });
}

function filterByStatusText(val, tableId) {
  const q = val.toLowerCase();
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
    tr.style.display = (!q || tr.innerText.toLowerCase().includes(q)) ? "" : "none";
  });
}

function globalSearch(q) {
  if (!q) return;
  const btn = [...document.querySelectorAll("#ownerNav button")].find(b => b.innerText.toLowerCase().includes(q.toLowerCase()));
  if (btn) showView(btn.dataset.view);
}

/* ==================== SUPER ADMIN PORTAL LOGIC ==================== */
function showAdminView(id) {
  if (!adminTitles[id]) return;
  document.querySelectorAll("#adminPortal .view").forEach(v => v.classList.toggle("active", v.id === id));
  document.querySelectorAll("#adminNav button").forEach(b => b.classList.toggle("active", b.dataset.adminView === id));
  document.getElementById("adminPageTitle").textContent = adminTitles[id];
  document.getElementById("adminCrumb").textContent = adminTitles[id].replace("Super Admin ", "");
  document.getElementById("adminSidebar").classList.remove("open");
  window.scrollTo(0, 0);
}

document.querySelectorAll("#adminNav button").forEach(b => {
  b.addEventListener("click", () => showAdminView(b.dataset.adminView));
});

function logAudit(actor, module, action) {
  const now = new Date();
  const timeStr = now.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
  state.auditLogs.unshift({ actor, module, action, date: "07 Dec 2026", time: timeStr });
  renderAuditLogs();
}

function renderAllAdminViews() {
  renderAdminBusinesses();
  renderAdminUsers();
  renderPlansAndSubscriptions();
  renderAuditLogs();
}

function renderAdminBusinesses() {
  const q = (document.getElementById("bizSearch")?.value || "").toLowerCase();
  const st = document.getElementById("bizStatusFilter")?.value || "all";
  const tbody = document.getElementById("adminBusinessTbody");
  if (!tbody) return;

  const filtered = state.businesses.filter(b => {
    const matchText = !q || `${b.name} ${b.owner} ${b.city} ${b.email}`.toLowerCase().includes(q);
    const matchStatus = st === "all" || b.status === st;
    return matchText && matchStatus;
  });

  document.getElementById("bizCountLabel").textContent = `· Showing ${filtered.length} of ${state.businesses.length}`;

  tbody.innerHTML = filtered.map(b => {
    const pillCls = b.status === "Active" ? "success" : b.status === "Suspended" ? "dangerpill" : "neutral";
    const toggleLabel = b.status === "Active" ? "Suspend" : "Activate";
    return `
      <tr>
        <td><b>${b.name}</b><div class="muted small">${b.id} · ${b.city}</div></td>
        <td><b>${b.owner}</b><div class="muted small">${b.phone}</div></td>
        <td>${b.regDate}</td>
        <td><b>${b.plan}</b><div class="muted small">Exp: ${b.expiry} · <span class="pill ${b.subStatus === "Active" ? "success" : "warning"}" style="padding:2px 6px">${b.subStatus}</span></div></td>
        <td><span class="small">${b.retailers} retailers · ${b.invoices} inv<br><b>${b.payments}</b></span></td>
        <td><span class="pill ${pillCls}">${b.status}</span></td>
        <td>
          <div class="actions">
            <button class="iconbtn" onclick="viewBusinessDetail('${b.id}')">Details</button>
            <button class="iconbtn" onclick="toggleBusinessStatus('${b.id}')">${toggleLabel}</button>
          </div>
        </td>
      </tr>
    `;
  }).join("") || `<tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No matching businesses found.</td></tr>`;
}

function viewBusinessDetail(id) {
  const b = state.businesses.find(x => x.id === id);
  if (!b) return;
  openModal(`Business Details · ${b.name}`, "", `
    <div class="metricline"><span>Business ID</span><b>${b.id}</b></div>
    <div class="metricline"><span>Owner Name</span><b>${b.owner} (${b.email})</b></div>
    <div class="metricline"><span>Phone &amp; City</span><b>${b.phone} · ${b.city}</b></div>
    <div class="metricline"><span>Registration Date</span><b>${b.regDate}</b></div>
    <div class="metricline"><span>Subscription Plan</span><b>${b.plan} (${b.subStatus} until ${b.expiry})</b></div>
    <div class="metricline"><span>Ledger Footprint</span><b>${b.retailers} Retailers · ${b.invoices} Invoices · ${b.payments}</b></div>
  `, `<button class="btn primary sm" onclick="closeModal()">Close</button>`);
}

function toggleBusinessStatus(id) {
  const b = state.businesses.find(x => x.id === id);
  if (!b) return;
  b.status = b.status === "Active" ? "Suspended" : "Active";
  logAudit("Super Admin", "Business Management", `Changed ${b.name} status to ${b.status}`);
  renderAdminBusinesses();
  toast(`${b.name} is now ${b.status}.`);
}

function openAdminBusinessModal() {
  openModal("Register new business account", `
    <div class="formgrid">
      <div class="formgroup"><label>Business Name *</label><input class="field" id="nbName" placeholder="e.g. Swat Wholesale Traders"></div>
      <div class="formgroup"><label>Owner Name *</label><input class="field" id="nbOwner" placeholder="e.g. Usman Ghani"></div>
      <div class="formgroup"><label>Email *</label><input class="field" id="nbEmail" placeholder="usman@swatws.pk"></div>
      <div class="formgroup"><label>Phone *</label><input class="field" id="nbPhone" placeholder="+92 3XX XXXXXXX"></div>
      <div class="formgroup"><label>City</label><select class="field" id="nbCity"><option>Peshawar</option><option>D.I. Khan</option><option>Bannu</option></select></div>
      <div class="formgroup"><label>Plan</label><select class="field" id="nbPlan">${state.plans.map(p => `<option>${p.name}</option>`).join("")}</select></div>
    </div>
  `, "", `<button class="btn ghost" onclick="closeModal()">Cancel</button><button class="btn purple" onclick="saveNewAdminBusiness()">Create Account</button>`);
}

function saveNewAdminBusiness() {
  const name = document.getElementById("nbName").value.trim();
  const owner = document.getElementById("nbOwner").value.trim();
  if (!name || !owner) return toast("Business name and owner name are required.");
  const plan = document.getElementById("nbPlan").value;
  state.businesses.unshift({
    id: "BIZ-" + (106 + state.businesses.length),
    name,
    owner,
    email: document.getElementById("nbEmail").value.trim() || "owner@business.pk",
    phone: document.getElementById("nbPhone").value.trim() || "+92 300 0000000",
    city: document.getElementById("nbCity").value,
    regDate: "07 Dec 2026",
    plan,
    expiry: "07 Jan 2027",
    subStatus: "Active",
    amount: 18500,
    cycle: "Monthly",
    status: "Active",
    retailers: 0,
    invoices: 0,
    payments: "Rs. 0"
  });
  logAudit("Super Admin", "Business Management", `Created business account ${name} on ${plan}`);
  renderAdminBusinesses();
  closeModal();
  toast(`Registered ${name}.`);
}

function renderAdminUsers() {
  const q = (document.getElementById("userSearch")?.value || "").toLowerCase();
  const role = document.getElementById("userRoleFilter")?.value || "all";
  const st = document.getElementById("userStatusFilter")?.value || "all";
  const tbody = document.getElementById("adminUsersTbody");
  if (!tbody) return;

  const list = state.users.filter(u => {
    const okQ = !q || `${u.name} ${u.email} ${u.business}`.toLowerCase().includes(q);
    const okR = role === "all" || u.role === role;
    const okS = st === "all" || u.status === st;
    return okQ && okR && okS;
  });

  tbody.innerHTML = list.map(u => `
    <tr>
      <td><b>${u.name}</b><div class="muted small">${u.email}</div></td>
      <td>${u.business}</td>
      <td><span class="pill info">${u.role}</span><div class="muted small" style="margin-top:3px">${u.permissions}</div></td>
      <td>${u.joined}</td>
      <td><span class="pill ${u.status === "Active" ? "success" : "dangerpill"}">${u.status}</span></td>
      <td>
        <div class="actions">
          <button class="iconbtn" onclick="cycleUserRole('${u.id}')">Role</button>
          <button class="iconbtn" onclick="toggleUserStatus('${u.id}')">${u.status === "Active" ? "Disable" : "Activate"}</button>
        </div>
      </td>
    </tr>
  `).join("");
}

function cycleUserRole(id) {
  const u = state.users.find(x => x.id === id);
  if (!u) return;
  u.role = u.role === "Business Owner" ? "Accounting Staff" : "Business Owner";
  logAudit("Super Admin", "User Management", `Updated role for ${u.name} to ${u.role}`);
  renderAdminUsers();
  toast(`Role updated for ${u.name}.`);
}

function toggleUserStatus(id) {
  const u = state.users.find(x => x.id === id);
  if (!u) return;
  u.status = u.status === "Active" ? "Disabled" : "Active";
  logAudit("Super Admin", "User Management", `Set user ${u.name} status to ${u.status}`);
  renderAdminUsers();
  toast(`${u.name} is now ${u.status}.`);
}

function renderPlansAndSubscriptions() {
  const grid = document.getElementById("plansGrid");
  if (grid) {
    grid.innerHTML = state.plans.map(p => `
      <div class="card">
        <div class="cardhead"><h3>${p.name}</h3><span class="pill purplepill">${p.billing}</span></div>
        <h2>Rs. ${p.pricePKR.toLocaleString("en-US")} <span class="muted small">/ mo</span></h2>
        <p class="muted small" style="margin:8px 0">${p.features}</p>
        <div class="metricline"><span>Max Retailers</span><b>${p.maxRetailers}</b></div>
        <div class="metricline"><span>Bank Statement Imports</span><b>${p.maxBankUploads} / mo</b></div>
        <div class="formactions" style="margin-top:12px">
          <button class="btn sm" onclick="editPlanPrice('${p.id}')">Edit pricing &amp; limits</button>
        </div>
      </div>
    `).join("");
  }
  renderSubscriptionsTable();
}

function renderSubscriptionsTable() {
  const f = document.getElementById("subStatusFilter")?.value || "all";
  const tbody = document.getElementById("subscriptionsTbody");
  if (!tbody) return;
  const rows = state.businesses.filter(b => f === "all" || b.subStatus === f);
  tbody.innerHTML = rows.map(b => `
    <tr>
      <td><b>${b.name}</b></td>
      <td>${b.plan}</td>
      <td>${b.cycle}</td>
      <td class="amount">Rs. ${b.amount.toLocaleString("en-US")}</td>
      <td>${b.expiry}</td>
      <td><span class="pill ${b.subStatus === "Active" ? "success" : "warning"}">${b.subStatus}</span></td>
      <td><button class="iconbtn" onclick="toggleSubscriptionStatus('${b.id}')">${b.subStatus === "Active" ? "Mark Expired" : "Renew Active"}</button></td>
    </tr>
  `).join("");
}

function toggleSubscriptionStatus(id) {
  const b = state.businesses.find(x => x.id === id);
  if (!b) return;
  b.subStatus = b.subStatus === "Active" ? "Expired" : "Active";
  logAudit("Super Admin", "Plans & Subscriptions", `Updated ${b.name} subscription to ${b.subStatus}`);
  renderSubscriptionsTable();
  toast(`${b.name} subscription marked ${b.subStatus}.`);
}

function editPlanPrice(planId) {
  const p = state.plans.find(x => x.id === planId);
  if (!p) return;
  openModal(`Edit Plan · ${p.name}`, `
    <div class="formgrid">
      <div class="formgroup"><label>Monthly Price (PKR)</label><input class="field" type="number" id="epPrice" value="${p.pricePKR}"></div>
      <div class="formgroup"><label>Max Retailers</label><input class="field" type="number" id="epRet" value="${p.maxRetailers}"></div>
      <div class="formgroup full"><label>Plan Summary</label><input class="field" id="epFeat" value="${p.features}"></div>
    </div>
  `, "", `<button class="btn ghost" onclick="closeModal()">Cancel</button><button class="btn purple" onclick="savePlanEdit('${p.id}')">Save Plan</button>`);
}

function savePlanEdit(planId) {
  const p = state.plans.find(x => x.id === planId);
  if (!p) return;
  p.pricePKR = Number(document.getElementById("epPrice").value) || p.pricePKR;
  p.maxRetailers = Number(document.getElementById("epRet").value) || p.maxRetailers;
  p.features = document.getElementById("epFeat").value.trim() || p.features;
  logAudit("Super Admin", "Plans & Subscriptions", `Updated ${p.name} pricing to Rs. ${p.pricePKR.toLocaleString("en-US")}`);
  renderPlansAndSubscriptions();
  closeModal();
  toast(`Updated ${p.name}.`);
}

function openPlanModal() {
  openModal("Create new subscription plan", `
    <div class="formgrid">
      <div class="formgroup"><label>Plan Name *</label><input class="field" id="npName" placeholder="e.g. Regional Hub Pro"></div>
      <div class="formgroup"><label>Price (PKR / mo) *</label><input class="field" type="number" id="npPrice" value="28000"></div>
      <div class="formgroup"><label>Max Retailers</label><input class="field" type="number" id="npRet" value="600"></div>
      <div class="formgroup"><label>Bank Uploads / mo</label><input class="field" type="number" id="npUp" value="250"></div>
      <div class="formgroup full"><label>Included Capabilities</label><input class="field" id="npFeat" value="Multi-branch matching, Reminders & Audit exports"></div>
    </div>
  `, "", `<button class="btn ghost" onclick="closeModal()">Cancel</button><button class="btn purple" onclick="saveNewPlan()">Create Plan</button>`);
}

function saveNewPlan() {
  const name = document.getElementById("npName").value.trim();
  if (!name) return toast("Plan name is required.");
  state.plans.push({
    id: "PLN-" + (state.plans.length + 1),
    name,
    pricePKR: Number(document.getElementById("npPrice").value) || 15000,
    billing: "Monthly",
    maxRetailers: Number(document.getElementById("npRet").value) || 200,
    maxBankUploads: Number(document.getElementById("npUp").value) || 100,
    features: document.getElementById("npFeat").value.trim() || "Standard reconciliation suite"
  });
  logAudit("Super Admin", "Plans & Subscriptions", `Created new plan: ${name}`);
  renderPlansAndSubscriptions();
  closeModal();
  toast(`Created plan "${name}".`);
}

function switchAdminSettingsTab(tabKey, btnEl) {
  ["general", "email", "notifications", "security"].forEach(k => {
    const cap = k[0].toUpperCase() + k.slice(1);
    document.getElementById("admTab" + cap).classList.toggle("hidden", k !== tabKey);
  });
  document.querySelectorAll("#adminSettings .subtab").forEach(b => b.classList.remove("active"));
  if (btnEl) btnEl.classList.add("active");
}

function saveAdminPlatformSettings() {
  logAudit("Super Admin", "Platform Settings", "Saved platform-wide configuration settings");
  toast("Platform settings saved in prototype state.");
}

function renderAuditLogs() {
  const q = (document.getElementById("auditSearch")?.value || "").toLowerCase();
  const cat = document.getElementById("auditCategoryFilter")?.value || "all";
  const tbody = document.getElementById("auditLogsTbody");
  if (!tbody) return;

  const list = state.auditLogs.filter(l => {
    const okQ = !q || `${l.actor} ${l.action} ${l.module}`.toLowerCase().includes(q);
    const okC = cat === "all" || l.module === cat;
    return okQ && okC;
  });

  tbody.innerHTML = list.map(l => `
    <tr>
      <td><b>${l.actor}</b></td>
      <td><span class="pill purplepill">${l.module}</span></td>
      <td>${l.action}</td>
      <td>${l.date}</td>
      <td class="muted small">${l.time}</td>
    </tr>
  `).join("");
}

function globalAdminSearch(q) {
  if (!q) return;
  const btn = [...document.querySelectorAll("#adminNav button")].find(b => b.innerText.toLowerCase().includes(q.toLowerCase()));
  if (btn) showAdminView(btn.dataset.adminView);
}

/* ==================== MODAL & TOAST ==================== */
function openModal(title, typeOrHtml, customBodyHtml = "", customFooterHtml = "") {
  document.getElementById("modalTitle").textContent = title;
  const body = document.getElementById("modalBody");
  const footer = document.getElementById("modalFooter");

  if (customBodyHtml) {
    body.innerHTML = customBodyHtml;
  } else {
    const fields = typeOrHtml === "retailer"
      ? ["Retailer / shop name", "Phone number", "Credit limit (PKR)", "Known alternate sender names"]
      : typeOrHtml === "payment"
      ? ["Transaction reference / ID", "Amount (PKR)", "Date received", "Sender name", "Method (Bank Transfer / Cash / Cheque)", "Narration"]
      : ["Payment transaction ID", "Retailer to assign", "Invoice(s) to allocate", "Allocation amount"];
    body.innerHTML = '<div class="formgrid">' + fields.map((f, i) =>
      `<div class="formgroup ${i === fields.length - 1 ? "full" : ""}"><label>${f}</label><input class="field" placeholder="${f}"></div>`
    ).join("") + "</div>";
  }

  footer.innerHTML = customFooterHtml || `
    <button type="button" class="btn ghost" onclick="closeModal()">Cancel</button>
    <button type="button" class="btn primary" onclick="toast('Record saved in prototype preview.');closeModal()">Save record</button>
  `;

  document.getElementById("modal").classList.remove("hidden");
}

function closeModal() {
  document.getElementById("modal").classList.add("hidden");
}

let toastTimer;
function toast(msg) {
  const t = document.getElementById("toast");
  t.textContent = msg;
  t.style.display = "block";
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { t.style.display = "none"; }, 3000);
}
