body{font-family:{{ $t['font'] }},-apple-system,'Segoe UI',Roboto,sans-serif;color:{{ $t['text'] }};font-size:17px;line-height:1.6}
h2,h4,#menu a{font-family:{{ $t['heading'] }},sans-serif}
#Top_bar{background:#fff;box-shadow:0 2px 6px rgba(0,0,0,.06)} .container{max-width:1220px;margin:0 auto;padding:0 20px}
#Top_bar .container{display:flex;align-items:center;justify-content:space-between;height:90px} #Top_bar img{height:66px}
#menu a{color:{{ $t['primary'] }};text-decoration:none;padding:10px 14px;font-size:16px} #menu a.on{background:rgba(0,0,0,.02);border-bottom:2px solid {{ $t['primary'] }}}
#Subheader{background:#f7f7f7;padding:30px 0} #Subheader h1{font-family:{{ $t['heading'] }},sans-serif;font-weight:400;font-size:30px;margin:0;color:#000}
.sec{padding:26px 0;border-bottom:1px solid #eee} h2{font-weight:400;font-size:26px;color:#000;margin:0 0 14px}
.items{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px 30px}
.item{display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px dotted #ddd;padding:6px 0}
h4{font-weight:400;font-size:18px;color:#0a0a0a;margin:0}
.button{background:{{ $t['button'] }};color:#fff;text-decoration:none;padding:5px 14px;border-radius:5px;font-size:14px;white-space:nowrap}
.button:hover{filter:brightness(1.1)} #Footer{color:#aeaeae;padding:30px 0;font-size:15px}
