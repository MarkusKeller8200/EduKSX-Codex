body{font-family:'{{ $t['font'] }}',Arial,sans-serif;color:{{ $t['text'] }};font-size:18px;line-height:1.55}
.top{background:{{ $t['dark'] }};color:#fff;font-size:14px;padding:6px 0} .holder{max-width:1200px;margin:0 auto;padding:0 24px}
#header .holder{display:flex;align-items:center;justify-content:space-between;height:96px} #header img{height:54px}
#header nav a{color:{{ $t['primary'] }};text-decoration:none;margin-left:18px;font-weight:600;font-size:15px;white-space:nowrap} #header nav a.on{color:#000}
.band{background:{{ $t['primary'] }};color:#fff;padding:26px 0} .band h1{margin:0;font-weight:600;font-size:32px}
.cw{display:grid;grid-template-columns:240px 1fr;gap:44px;padding:34px 24px 60px}
.sub a{display:block;color:rgba(0,0,0,.75);text-decoration:none;padding:7px 0;font-size:16px;border-bottom:1px solid #eee} .sub a.on{color:{{ $t['primary'] }};font-weight:700}
h3{font-size:21px;margin:30px 0 10px;color:#000} p{margin:0 0 12px}
table.docs{width:100%;border-collapse:collapse;font-size:15px} table.docs th{text-align:left;background:{{ $t['surface'] }};padding:8px 10px;font-weight:600}
table.docs td{padding:8px 10px;border-bottom:1px solid #e8e8e8} table.docs td:nth-child(n+2){white-space:nowrap;color:rgba(0,0,0,.5)}
table.docs a{color:{{ $t['primary'] }};text-decoration:none} table.docs a:hover{text-decoration:underline}
#footer{border-top:4px solid {{ $t['primary'] }};color:rgba(0,0,0,.5);padding:26px 0;font-size:16px}
@@media(max-width:800px){.cw{grid-template-columns:1fr} .sub,#header nav{display:none}}
main p a{color:{{ $t['primary'] }}}
