<style>
.campus{--bg:#f5f7fa;--paper:white;--ink:#182f38;--muted:#5c707b;--line:#e1e9eb;--accent:#007467;background:var(--bg);color:var(--ink);min-height:100dvh;width:100%;overflow-wrap:anywhere;font-size:14px}
.dark .campus{--bg:#101b22;--paper:#192932;--ink:#f2f8fa;--muted:#adc1ca;--line:#30414c;--accent:#66e2c5}
.campus-width{width:min(1152px,92%);margin:auto}
.campus-top{background:var(--paper);border-bottom:1px solid var(--line)}
.campus-top>.campus-width,.campus-brand,.campus-nav,.campus-user,.campus-heading,.campus-nav a,.campus-period,.campus-row,.campus-empty{display:flex;align-items:center;gap:12px}
.campus-top>.campus-width,.campus-heading{justify-content:space-between}
.campus-top>.campus-width{min-height:76px}
.campus-brand{font-weight:850;font-size:19px;letter-spacing:.04em;line-height:1.15}
.campus-brand svg{background:#007467;color:white;width:42px;padding:7px;border-radius:13px}
.campus-brand small{display:block;font-size:11px;font-weight:500;color:var(--muted);letter-spacing:0}
.campus-nav a{gap:6px;font-size:13px;font-weight:600;color:var(--muted);padding:12px 9px;border-radius:10px}
.campus-nav svg,.campus-period svg{width:18px;height:18px}
.campus-nav a:hover,.campus-nav a[aria-current],.campus-row time{color:var(--accent);background:color-mix(in srgb,var(--accent) 9%,transparent)}
.campus main{padding-block:28px 60px}
.campus-hero{position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(112deg,#063e43 12%,#006e65 61%,#41ad98);color:white;padding:32px 38px;border-radius:24px}
.campus-art{position:absolute;right:0;bottom:0;width:46%;z-index:-1;mask-image:linear-gradient(to right,transparent,#000 22%)}
.campus-identity{max-width:60%}
.campus-period{font-size:13px;font-weight:600;color:#b5f7da;gap:7px}
.campus h1{font-size:clamp(25px,3vw,36px);font-weight:750;letter-spacing:-.035em;line-height:1.22;margin:12px 0 6px}
.campus-identity p,.campus-stats dt{color:#d2ede9}
.campus-stats{display:flex;margin-top:28px;max-width:58%;flex-wrap:wrap;gap:14px 0}
.campus-stats div{padding:0 24px;border-left:1px solid #ffffff42}
.campus-stats div:first-child{padding-left:0;border:0}
.campus-stats dt{font-size:12px}
.campus-stats dd,.campus-money{font-size:22px;font-weight:700;letter-spacing:-.025em}
.campus h2{font-weight:700;font-size:18px;letter-spacing:-.025em}
.campus #services{margin:26px 0}
.campus-links{margin-top:14px;display:grid;grid-template-columns:repeat(10,1fr);gap:8px}
.campus-links a{display:flex;align-items:center;flex-direction:column;text-align:center;font-weight:600;font-size:12px;gap:9px;padding:10px 0;border-radius:14px}
.campus-links svg{width:48px;height:48px;padding:12px;background:#d7f4eb;color:#007861;border-radius:16px;transition:transform .15s}
.campus-links a:nth-child(4n+2) svg{background:#e2eaff;color:#3658c6}
.campus-links a:nth-child(4n+3) svg{background:#ffedd3;color:#a95410}
.campus-links a:nth-child(4n) svg{background:#ece5ff;color:#704bc3}
.campus-links a:hover svg{transform:translateY(-3px)}
.campus-grid{display:grid;grid-template-columns:1.4fr 1fr;gap:22px}
.campus-grid>div{display:grid;align-content:start;gap:20px;min-width:0}
.campus-card,.campus-grid .fi-section{border:1px solid var(--line);background:var(--paper);border-radius:18px;box-shadow:0 3px 8px #15263503}
.campus-card{padding:22px}
.campus-heading a{font-size:12px;font-weight:650;color:var(--accent)}
.campus-heading a:hover{text-decoration:underline}
.campus-row{margin-top:14px;padding-top:14px;border-top:1px solid var(--line);font-weight:650}
.campus-row time{padding:8px;min-width:76px;text-align:center;border-radius:10px}
.campus-card p,.campus-row small,.campus-empty{display:block;color:var(--muted);font-size:13px;font-weight:400;margin-top:4px}
.campus-empty{display:flex;justify-content:center;padding:24px 0 12px}
.campus-empty svg{width:24px;flex:none;color:var(--accent)}
.campus-money{display:block;margin:12px 0}
.campus-access{display:flex;gap:8px;flex-wrap:wrap}
.campus-access span{padding:5px 10px;border-radius:8px;background:#d9f5e8;color:#076847;font-weight:600;font-size:12px}
.campus-access .restricted{color:#a03921;background:#ffebe2}
@media(max-width:1000px){
.campus-nav{position:fixed;inset:auto 0 0;background:var(--paper);z-index:30;border-top:1px solid var(--line);justify-content:space-around;padding:6px 4px calc(6px + env(safe-area-inset-bottom));gap:0}
.campus-nav a{flex-direction:column;font-size:11px;padding:6px;gap:3px;min-width:52px}
.campus-nav svg{width:21px;height:21px}
.campus main{padding-bottom:110px}
.campus-links{grid-template-columns:repeat(5,1fr)}
.campus-stats div{padding:0 14px}
}
@media(max-width:760px){
.campus-grid{grid-template-columns:100%;gap:16px}
.campus main{padding-top:16px}
.campus-hero,.campus-card{padding:18px;border-radius:18px}
.campus-identity{max-width:100%}
.campus-identity p{font-size:12px}
.campus-art{width:54%;bottom:64px;right:-7%;opacity:.5;mask-image:linear-gradient(to right,transparent,#000 80%)}
.campus-identity h1,.campus-identity p{max-width:78%}
.campus-stats{max-width:none;margin-top:22px;background:#063e43a8;border-radius:12px;padding:12px 0;display:grid;grid-template-columns:repeat(4,1fr);text-align:center}
.campus-stats div,.campus-stats div:first-child{padding:0 4px}
.campus-stats dd{font-size:16px}
.campus-stats dt,.campus-links a{font-size:11px}
.campus-links{gap:2px}
.campus-links svg{width:42px;height:42px;padding:10px}
.campus #services{margin:20px 0}
.campus h2{font-size:16px}
.campus-top>.campus-width{min-height:66px}
.campus-brand{font-size:15px;gap:7px}
.campus-brand svg{width:34px}
.campus-user{flex-wrap:wrap;justify-content:flex-end;gap:4px}
.campus-user .fi-btn{padding:6px;font-size:11px}
}
@media(max-width:420px){.campus-brand small{display:none}.campus-links a{font-size:10px}}
@media(max-width:355px){.campus-links{grid-template-columns:repeat(4,1fr)}}
.portal{display:grid;gap:20px;grid-template-columns:minmax(0,1fr)}
.portal .campus-hero{padding:24px 28px;background:linear-gradient(112deg,#063e43,#007467)}
.portal .campus-hero a{font-size:13px;color:#cffbed}
.portal h1{font-size:clamp(23px,4vw,31px);margin-bottom:0}
.portal .campus-heading{flex-wrap:wrap;margin-bottom:12px}
.portal .tools,.portal .facts{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.portal .facts{gap:16px 32px;margin-block:12px}
.portal .facts strong,.portal .facts small{display:block}
.portal .facts strong{font-size:19px}
.portal small,.portal .muted{font-size:13px;color:var(--muted)}
.portal .action,.portal .pill{display:inline-flex;align-items:center;justify-content:center;padding:11px 15px;border-radius:11px;font-weight:650;font-size:13px;line-height:1.4;background:#007467;color:white;cursor:pointer}
.portal .action:hover{filter:brightness(.92)}
.portal .action:disabled{opacity:.5;cursor:not-allowed}
.portal .pill,.portal .light{background:#d9f5e8;color:#076847}
.portal .pill{padding:5px 10px;cursor:default}
.portal .warn{background:#ffebe2;color:#913920}
.portal .field{min-height:44px;padding:10px 15px;border:1px solid var(--line);background:var(--paper);border-radius:11px;max-width:100%;color:var(--ink)}
.portal .entry{display:flex;align-items:center;justify-content:space-between;gap:14px;border-top:1px solid var(--line);padding:16px 0}
.portal .entry:last-child{padding-bottom:0}
.portal h3{font-size:16px;font-weight:700}
.portal .entry .action{flex:none}
.portal progress{width:100%;accent-color:#00977c}
.portal .notice{border-left:4px solid #ec954b;padding:14px;background:var(--paper);border-radius:10px}
.portal .split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.3fr);gap:20px;align-items:start}
@media(max-width:850px){
.portal .split{grid-template-columns:minmax(0,1fr)}
.portal .campus-hero{padding:20px}
.portal .entry{flex-wrap:wrap}
.portal .field{width:100%;font-size:16px}
.portal .facts{gap:12px 20px}
}
</style>
