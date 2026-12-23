body{font-family:'{{ $t['font'] }}',Arial,sans-serif;color:{{ $t['text'] }};font-size:16px;line-height:1.55}
h1,h2,h3{font-family:'{{ $t['heading'] }}','{{ $t['font'] }}',Arial,sans-serif}
.wrap{max-width:1200px;margin:0 auto;padding:0 20px}
.hdr{border-bottom:1px solid #e3e3e3;background:#fff} .hdr .wrap{display:flex;align-items:center;justify-content:space-between;min-height:88px;gap:20px}
.hdr nav a{margin-left:22px;color:{{ $t['text'] }};text-decoration:none;font-weight:600;font-size:15px} .hdr nav a.on{color:{{ $t['primary'] }};border-bottom:3px solid {{ $t['primary'] }};padding-bottom:4px}
.band{background:{{ $t['surface'] }};padding:28px 0 20px} .crumb{font-size:13px;opacity:.75} .band h1{margin:6px 0 0;font-size:34px}
.grid{display:grid;grid-template-columns:250px 1fr;gap:36px;padding:30px 20px 60px}
aside a{display:block;padding:8px 0;border-bottom:1px solid #e3e3e3;color:{{ $t['text'] }};text-decoration:none;font-size:15px} aside a.on{color:{{ $t['primary'] }};font-weight:700}
footer.fuss{background:{{ $t['dark'] }};color:#fff;padding:26px 0;font-size:14px}
@@media(max-width:800px){.grid{grid-template-columns:1fr} aside,.hdr nav{display:none}}
