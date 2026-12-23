body{font-family:{{ $t['font'] }},Arial,sans-serif;color:{{ $t['text'] }};background:#fff}
.hdr{border-bottom:1px solid #e2e2e2;background:#fff} .wrap{max-width:1200px;margin:0 auto;padding:0 20px}
.hdr .wrap{display:flex;align-items:center;justify-content:space-between;height:96px} .hdr img{height:56px}
.hdr nav a{margin-left:28px;color:#000;text-decoration:none;font-weight:600;font-size:15px} .hdr nav a.on{color:{{ $t['primary'] }}}
.mast{background:{{ $t['surface'] }};padding:36px 0 26px} .crumb{font-size:13px;color:#5d5f5f} .crumb a{color:#5d5f5f}
h1{font-size:40px;font-weight:700;margin:10px 0 0}
.grid{display:grid;grid-template-columns:260px 1fr;gap:40px;padding:36px 0 60px}
aside a{display:block;padding:9px 0;border-bottom:1px solid #e2e2e2;color:#000;text-decoration:none;font-size:15px}
aside a.on{color:{{ $t['primary'] }};font-weight:700}
h3{font-size:17px;font-weight:600;margin:0 0 8px} h2{font-size:28px;margin:34px 0 14px}
.filter input{border:1px solid #aaabab;border-radius:4px;padding:10px 12px;width:280px;font:inherit}
table{width:100%;border-collapse:collapse;margin-top:14px} th,td{text-align:left;padding:12px 8px;border-bottom:1px solid #e2e2e2;font-weight:400}
thead th{font-weight:700;border-bottom:2px solid #000} th a{color:#000;font-size:14px} .meta{color:#5d5f5f;font-size:13px}
.btn{display:inline-block;border:2px solid {{ $t['button'] }};color:{{ $t['button'] }};padding:6px 18px;border-radius:24px;text-decoration:none;font-weight:600;font-size:14px}
.btn:hover{background:{{ $t['button'] }};color:#fff}
.pager{display:flex;gap:6px;justify-content:space-between;align-items:center;margin-top:14px;font-size:14px}
.pager button{border:1px solid #c6c6c6;background:#fff;padding:6px 12px;border-radius:4px;cursor:pointer;font:inherit}
.pager button.on{background:{{ $t['primary'] }};color:#fff;border-color:{{ $t['primary'] }}}
footer{background:{{ $t['primary'] }};color:#fff;padding:30px 0;font-size:14px}
@@media(max-width:800px){.grid{grid-template-columns:1fr} aside{display:none} .hdr nav{display:none}}
