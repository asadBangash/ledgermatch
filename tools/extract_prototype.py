"""Extract CSS, JS, and HTML sections from prototype index.html."""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
HTML = ROOT / "_prototype" / "index.html"
OUT = ROOT / "resources" / "prototype-parts"
OUT.mkdir(parents=True, exist_ok=True)

text = HTML.read_text(encoding="utf-8")

m_style = re.search(r"<style>(.*?)</style>", text, re.S)
m_script = re.search(r"<script>(.*?)</script>", text, re.S)
if m_style:
    (ROOT / "public" / "css").mkdir(parents=True, exist_ok=True)
    (ROOT / "public" / "css" / "ledgermatch.css").write_text(m_style.group(1).strip() + "\n", encoding="utf-8")

# Extra rules for route-based nav links (same appearance as buttons)
nav_extra = """
.nav a.nav-btn{
  width:100%;display:flex;gap:11px;align-items:center;text-align:left;
  color:#aebed9;padding:10px 12px;border-radius:11px;margin:2px 0;transition:.18s;
  text-decoration:none;
}
.nav a.nav-btn:hover,.nav a.nav-btn.active{
  background:linear-gradient(100deg,#3457a4,#28416d);
  color:#fff;box-shadow:inset 3px 0 #55d1d4;
}
.sidebar.admin-side .nav a.nav-btn:hover,.sidebar.admin-side .nav a.nav-btn.active{
  background:linear-gradient(100deg,#4839b8,#2f2c63);
  box-shadow:inset 3px 0 #7dd3fc;
}
"""
css_path = ROOT / "public" / "css" / "ledgermatch.css"
if css_path.exists():
    css_path.write_text(css_path.read_text(encoding="utf-8") + nav_extra, encoding="utf-8")

if m_script:
    js = m_script.group(1).strip()
    (ROOT / "public" / "js").mkdir(parents=True, exist_ok=True)
    (ROOT / "public" / "js" / "ledgermatch-ui.js").write_text(js + "\n", encoding="utf-8")

# Auth block
auth = re.search(
    r"<!-- ==================== AUTHENTICATION.*?<!-- ==================== BUSINESS USER WORKSPACE",
    text,
    re.S,
)
if auth:
    (OUT / "auth.html").write_text(auth.group(0).replace(
        "<!-- ==================== BUSINESS USER WORKSPACE", ""
    ).strip() + "\n", encoding="utf-8")

# Workspace sidebar + header (until first section)
ws_start = text.find('<!-- ==================== BUSINESS USER WORKSPACE')
ws_main = text.find("<main class=\"main\">", ws_start)
ws_first = text.find('<!-- Business Dashboard -->', ws_main)
workspace_shell = text[ws_start:ws_first]
(OUT / "workspace_shell.html").write_text(workspace_shell.strip() + "\n", encoding="utf-8")

# Each business section
section_ids = [
    "dashboard", "retailers", "invoices", "invoiceform", "payments", "bank",
    "reconciliation", "pending", "unallocated", "disputes", "allocations",
    "aliases", "credit", "risk", "aging", "reminders", "ask", "reports",
    "settings", "profile", "retailerportal",
]
for sid in section_ids:
    pattern = rf'<section id="{sid}" class="view[^"]*">(.*?)</section>'
    m = re.search(pattern, text, re.S)
    if m:
        (OUT / f"business_{sid}.html").write_text(
            f'<section id="{sid}" class="view active">\n{m.group(1).strip()}\n</section>\n',
            encoding="utf-8",
        )

# Admin
adm_start = text.find("<!-- ==================== SUPER ADMIN PORTAL")
adm_end = text.find("<!-- ==================== SHARED MODAL", adm_start)
admin_block = text[adm_start:adm_end]
(OUT / "admin_block.html").write_text(admin_block.strip() + "\n", encoding="utf-8")

modal = re.search(r"<!-- ==================== SHARED MODAL.*?</div>\s*\n\s*<div class=\"toast\"", text, re.S)
if modal:
    (OUT / "modal_toast.html").write_text(modal.group(0) + "</div>\n", encoding="utf-8")

print("Extracted to", OUT)