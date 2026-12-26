<style>
.week-hero,.week-hero a,.week-controls,.week-days,.week-percent{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.week-hero{justify-content:space-between;background:linear-gradient(115deg,#063e43,#007467)}
.week-hero a{background:white;color:#075d57;padding:12px 16px;font-weight:650;border-radius:12px;font-size:13px}
.week-hero svg{width:18px}
.week-controls{margin-block:24px;justify-content:space-between}
.week-days{gap:6px}
.week-controls select,.week-days button{background:var(--paper);border:1px solid var(--line);border-radius:12px;font-weight:600;padding:10px 14px;max-width:100%}
.week-controls select{padding-right:34px;color:var(--ink)}
.week-days button{cursor:pointer;font-size:13px}
.week-days button[aria-pressed=true]{background:#007467;color:white;border-color:#007467}
.week-class{margin:12px 0 20px}
.week-summary,.week-meeting{display:grid;align-items:center;grid-template-columns:150px 1fr minmax(170px,22%);gap:18px}
.week-summary h3{font-size:18px;font-weight:700;margin-block:3px}
.week-summary small,.week-meeting time{display:block;color:var(--muted);font-size:13px}
.week-time{border-left:3px solid var(--accent);padding:6px 0 6px 14px}
.week-time b{color:var(--accent);font-size:16px}
.week-percent{justify-content:space-between;gap:5px}
.week-percent progress{width:100%;accent-color:#079479;height:9px}
.week-class details,.week-meeting{margin-top:15px;padding-top:14px;border-top:1px solid var(--line)}
.week-class summary{cursor:pointer;color:var(--accent);font-weight:650;font-size:13px}
.week-badge{display:inline-block;margin-left:10px;background:#daf6e8;color:#06624d;border-radius:8px;padding:4px 10px;font-size:12px}
.week-badge.below{color:#9e3617;background:#ffebe2}
@media(max-width:700px){
.week-summary,.week-meeting{grid-template-columns:1fr;gap:10px}
.week-controls select{width:100%}
.week-time{display:flex;align-items:center;justify-content:space-between;gap:8px}
.week-meeting{gap:4px}
.week-badge{margin:4px}
.week-days button{padding:9px 11px}
}
</style>
