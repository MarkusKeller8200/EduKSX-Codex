body{font-family:{{ $t['font'] }},'PT Sans',Roboto,Arial,sans-serif;color:{{ $t['text'] }};font-size:16px}
#header{border-bottom:1px solid #e6e6e6} .holder{max-width:1440px;margin:0 auto;padding:0 24px}
#header .holder{display:flex;align-items:center;gap:40px;height:100px} #header img{height:62px}
.menu a{color:{{ $t['text'] }};text-decoration:none;font-weight:600;margin-right:26px} .menu a.on{color:{{ $t['primary'] }}}
.hero{height:120px;background:linear-gradient(90deg,{{ $t['primary'] }},#b5141b)}
.cw{display:grid;grid-template-columns:250px 1fr;gap:48px;max-width:1120px;margin:0 auto;padding:30px 24px 60px}
.sub a{display:block;padding:8px 0;color:{{ $t['text'] }};text-decoration:none;border-bottom:1px solid #eee} .sub a.on{color:{{ $t['primary'] }};font-weight:700}
.crumbs{font-size:12px;color:#aeaeae;margin-bottom:14px} .crumbs b{font-weight:700}
h1.pt{font-size:30px;margin:0 0 20px}
.folder-sitemap-section{margin-bottom:22px} .folder-sitemap-section h1{font-size:20px;color:{{ $t['primary'] }};margin:18px 0 8px;border-bottom:2px solid {{ $t['primary'] }};padding-bottom:4px}
em{font-style:normal;color:#999;font-size:.85em} ul{list-style:none;margin:0;padding-left:28px}
details{margin:4px 0 4px 6px} summary{cursor:pointer;font-weight:600;padding:3px 0} .ico{margin-right:6px}
.doc a{color:{{ $t['primary'] }};text-decoration:none;font-size:14px;line-height:1.9} .doc a:before{content:"📄 "}
.doc a:hover{text-decoration:underline} .empty{color:#999;font-style:italic;padding-left:28px}
#footer{background:#2b2b2b;color:#ddd;padding:28px 24px;font-size:14px}
@@media(max-width:800px){.cw{grid-template-columns:1fr} .sub,.menu{display:none}}
