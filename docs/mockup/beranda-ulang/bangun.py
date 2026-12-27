"""Merakit tiga arah mockup beranda. Jalankan: python3 bangun.py"""
from pathlib import Path
O=Path(__file__).parent
S='SMP Negeri 1 Percontohan Nusantara'
FONT=lambda n,f:f"@font-face{{font-family:{n};src:url(aset/{f}.woff2) format('woff2');font-weight:300 900}}"
BASE='*{box-sizing:border-box}body{margin:0;-webkit-font-smoothing:antialiased}img{display:block;width:100%;object-fit:cover}a{color:inherit}h1,h2,h3,p{margin:0}h1,h2,h3{text-wrap:balance}ul{list-style:none;margin:0;padding:0}:focus-visible{outline:3px solid currentColor;outline-offset:3px}@media(prefers-reduced-motion:reduce){*{transition:none!important}}'
def page(f,t,css,body): (O/f).write_text(f'<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{t}</title><style>{BASE}{css}</style></head><body>{body}</body></html>\n')

# ---------- A: peta sekolah ----------
U=30; C=.866
def pt(x,y,z=0): return f'{640+(x-y)*C*U:.1f},{150+(x+y)*.5*U-z*U:.1f}'
def poly(ps,fill,extra=''): return f'<polygon points="{" ".join(pt(*p) for p in ps)}" fill="{fill}" {extra}/>'
W1,W2,R1,R2,R3,GL='#ffffff','#dbe5ee','#d8552b','#b8431e','#ec7a50','#7fa6c4'
def bld(x0,x1,y0,y1,h,r,ax,fl=1):
    o=poly([(x0,y1,0),(x1,y1,0),(x1,y1,h),(x0,y1,h)],W1)+poly([(x1,y0,0),(x1,y1,0),(x1,y1,h),(x1,y0,h)],W2)
    fh=h/fl
    for f in range(fl):
        z0,z1=f*fh+fh*.32,f*fh+fh*.78
        x=x0+.5
        while x+.7<=x1-.2: o+=poly([(x,y1,z0),(x+.7,y1,z0),(x+.7,y1,z1),(x,y1,z1)],GL); x+=1.2
        y=y0+.5
        while y+.7<=y1-.2: o+=poly([(x1,y,z0),(x1,y+.7,z0),(x1,y+.7,z1),(x1,y,z1)],'#5f88a8'); y+=1.2
    e=.35; X0,X1,Y0,Y1=x0-e,x1+e,y0-e,y1+e
    if ax=='x':
        m=(y0+y1)/2; o+=poly([(X0,Y0,h),(X1,Y0,h),(X1,m,h+r),(X0,m,h+r)],R3)+poly([(x1,y0,h),(x1,y1,h),(x1,m,h+r)],W2)+poly([(X0,Y1,h),(X1,Y1,h),(X1,m,h+r),(X0,m,h+r)],R1)
    else:
        m=(x0+x1)/2; o+=poly([(X0,Y0,h),(X0,Y1,h),(m,Y1,h+r),(m,Y0,h+r)],R3)+poly([(x0,y1,h),(x1,y1,h),(m,y1,h+r)],W1)+poly([(X1,Y0,h),(X1,Y1,h),(m,Y1,h+r),(m,Y0,h+r)],R2)
    return o
def tree(x,y,s=1):
    a,b=map(float,pt(x,y).split(','))
    return f'<ellipse cx="{a}" cy="{b}" rx="{15*s}" ry="{7*s}" fill="#8dbb84"/><rect x="{a-2}" y="{b-20*s}" width="4" height="{20*s}" fill="#7a5a3c"/><circle cx="{a}" cy="{b-32*s}" r="{17*s}" fill="#3f8a55"/><circle cx="{a-5*s}" cy="{b-37*s}" r="{10*s}" fill="#5aa56c"/>'
g=poly([(-.6,-.6,-.5),(20.6,-.6,-.5),(20.6,16.6,-.5),(-.6,16.6,-.5)],'#7fae7a')+poly([(-.6,16.6,0),(20.6,16.6,0),(20.6,16.6,-.6),(-.6,16.6,-.6)],'#8a6b4c')+poly([(20.6,-.6,0),(20.6,16.6,0),(20.6,16.6,-.6),(20.6,-.6,-.6)],'#6f543a')+poly([(-.6,-.6),(20.6,-.6),(20.6,16.6),(-.6,16.6)],'#a9d19f')
g+=poly([(11.6,10.4),(20.6,10.4),(20.6,12.6),(11.6,12.6)],'#efe9dc')+poly([(4.2,4.2),(5.4,4.2),(5.4,12.6),(4.2,12.6)],'#efe9dc')+poly([(4.2,3.4),(17,3.4),(17,4.6),(4.2,4.6)],'#efe9dc')+poly([(4.2,11.2),(12,11.2),(12,12.6),(4.2,12.6)],'#efe9dc')
g+=poly([(6.2,5.4),(12.2,5.4),(12.2,10.2),(6.2,10.2)],'#3c7fb1')+poly([(6.5,5.7),(11.9,5.7),(11.9,9.9),(6.5,9.9)],'none','stroke="#fff" stroke-width="2"')+poly([(9.2,5.7),(9.2,9.9)],'none','stroke="#fff" stroke-width="2"')
a,b=map(float,pt(9.2,7.8).split(',')); g+=f'<ellipse cx="{a}" cy="{b}" rx="26" ry="15" fill="none" stroke="#fff" stroke-width="2"/>'
for t in [(1,1),(18.6,1.2),(2.2,2.4)]: g+=tree(*t)
g+=bld(4.5,17,0,3,3.6,1.3,'x',2)+bld(0,3.4,4.2,10.4,2.1,1.4,'y')
a,b=map(float,pt(5,5).split(',')); g+=f'<rect x="{a-1.5}" y="{b-120}" width="3" height="120" fill="#6b7885"/><path d="M{a+1.5} {b-120}h34v11h-34z" fill="#d11f2d"/><path d="M{a+1.5} {b-109}h34v11h-34z" fill="#fff"/>'
for t in [(13.4,5.2),(18.8,4.6)]: g+=tree(*t)
g+=bld(14,18.6,6.2,9.4,1.9,1.2,'x')+tree(12.8,9.6,.8)+bld(.4,6.6,13,16,2.4,1.5,'x')
for t in [(8.4,14.2),(10.6,15.4),(13.4,14),(16.4,15.2),(19.4,14.6)]: g+=tree(*t)
for y in (10,12.8): g+=poly([(20,y,0),(20.5,y,0),(20.5,y,2),(20,y,2)],'#fff')+poly([(20.5,y-.5,0),(20.5,y,0),(20.5,y,2),(20.5,y-.5,2)],W2)
g+=poly([(20.5,9.5,2),(20.5,12.8,2),(20.5,12.8,2.7),(20.5,9.5,2.7)],'#d8552b')
pins=[('guru',pt(11,1.5,5.4),'Ruang guru','Kenali guru dan staf'),('perpus',pt(1.7,7,3.6),'Perpustakaan','Cari dan pinjam buku'),('lapangan',pt(9.2,7.6,.2),'Lapangan','Lihat kegiatan siswa'),('tu',pt(16.3,7.8,3.2),'Tata usaha','Izin, legalisir, lacak berkas'),('mading',pt(3.5,14.5,4),'Mading','Tiga kabar baru'),('gerbang',pt(23.6,10.2,1.2),'Gerbang','Pendaftaran siswa baru')]
VW,VH=1240,760; X0=20
def pos(p): x,y=map(float,p.split(',')); return f'left:{(x-X0)/VW*100:.2f}%;top:{(y-10)/VH*100:.2f}%'
P=''.join(f'<a class="pin" href="#{i}" style="{pos(p)}"><b>{n}</b><span>{d}</span></a>' for i,p,n,d in pins)
L=''.join(f'<li><a href="#{i}"><b>{n}</b><span>{d}</span></a></li>' for i,p,n,d in pins)
page('a-peta.html','Arah A: peta sekolah',FONT('G','gabarito')+FONT('H','hanken-grotesk')+'''
body{font:17px/1.55 H,sans-serif;color:#14283a;background:#fff}h1,h2,h3,.pin b,.list b,.nm{font-family:G,sans-serif}
.sky{background:#cfe5f5;overflow:hidden}.top{display:flex;justify-content:space-between;align-items:center;padding:20px 40px}.nm{font-weight:700;font-size:19px}.top a{font-weight:600}
.stage{position:relative;max-width:1240px;margin:-10px auto 0}.stage svg{display:block;width:100%}h1{position:absolute;left:40px;top:34px;font-size:60px;line-height:1;font-weight:800;letter-spacing:-.02em;max-width:7ch;z-index:2}
.pin{position:absolute;transform:translate(-50%,-100%);background:#14283a;color:#fff;text-decoration:none;padding:8px 14px 9px;border-radius:6px;white-space:nowrap;line-height:1.25;transition:background .15s,transform .15s}.pin:after{content:"";position:absolute;left:50%;top:100%;width:2px;height:16px;background:#14283a}.pin b{display:block;font-size:17px;font-weight:700}.pin span{font-size:14px}.pin[href='#gerbang']:after{top:50%;left:auto;right:100%;width:62px;height:2px}.pin:hover,.pin:focus-visible{background:#b8431e;transform:translate(-50%,-106%)}
.list{display:none}.info{max-width:1160px;margin:auto;padding:72px 0;display:grid;grid-template-columns:1.5fr 1fr;gap:80px}h2{font-size:34px;line-height:1.1;font-weight:700;margin-bottom:20px}
.news li{padding:18px 0;border-top:2px solid #14283a;display:grid;grid-template-columns:110px 1fr;gap:20px}.news h3{font-size:22px;line-height:1.2;font-weight:600}.gate p+p{margin-top:12px}.gate a{display:inline-block;margin-top:20px;background:#b8431e;color:#fff;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:6px}
footer{background:#14283a;color:#fff;padding:40px}footer div{max-width:1160px;margin:auto;display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap}
@media(max-width:800px){.top{padding:14px 16px}.nm{font-size:16px;max-width:20ch;line-height:1.2}h1{position:static;font-size:44px;padding:12px 16px 0;max-width:none}.stage{margin:0}.stage svg{width:124%;margin-left:-15%}.pin{display:none}.list{display:block;background:#14283a;color:#fff}.list a{display:flex;flex-direction:column;padding:14px 16px;text-decoration:none;border-bottom:1px solid #48596a}.list b{font-size:20px}.info{grid-template-columns:1fr;gap:48px;padding:48px 16px}.news li{grid-template-columns:1fr;gap:2px}footer{padding:32px 16px}}
''',f'''<div class="sky"><header class="top"><span class="nm">{S}</span><a href="#masuk">Masuk</a></header><main class="stage"><h1>Mau ke mana hari ini?</h1><svg viewBox="{X0} 10 {VW} {VH}" role="img" aria-label="Peta sekolah dari atas">{g}</svg>{P}</main></div><ul class="list">{L}</ul>
<div class="info"><section class="news" id="mading"><h2>Di mading</h2><ul><li><span>25 Desember</span><div><h3>Siswa raih juara Festival Sains Kota</h3><p>Proyek penyaring air dari bahan lokal.</p></div></li><li><span>20 Desember</span><div><h3>Perpustakaan punya sudut baca baru</h3><p>Lebih luas untuk membaca dan berdiskusi.</p></div></li><li><span>13 Desember</span><div><h3>Satu kelas, satu pohon</h3><p>Setiap kelas merawat pohon adopsinya.</p></div></li></ul></section><section class="gate" id="gerbang"><h2>Di gerbang</h2><p>Pendaftaran 2026/2027 sudah ditutup. Berkas sedang diverifikasi sampai 4 Januari 2027.</p><a href="#status">Cek status pendaftaran</a></section></div>
<footer><div><span>Jl. Pendidikan Merdeka No. 45, Jakarta Pusat</span><span>021-5550199</span><span>info@smpn1percontohan.sch.id</span></div></footer>''')

# ---------- B: satu kalimat ----------
import json
T={'orang tua siswa':[['mengajukan izin','Siapkan nama siswa, kelas, dan alasan. Surat dokter bila sakit.','Ajukan izin'],['melacak berkas','Siapkan nomor pengajuan dan PIN.','Lacak berkas'],['menyampaikan masalah','Ceritakan yang terjadi. Nama boleh dikosongkan.','Tulis laporan']],'calon siswa':[['mengecek status pendaftaran','Berkas sedang diverifikasi sampai 4 Januari 2027.','Cek status'],['mengenal sekolah ini','Program belajar, ekstrakurikuler, dan guru.','Lihat profil']],'alumni':[['melegalisir ijazah','Siapkan pindaian ijazah. Bisa dari luar kota.','Ajukan legalisir'],['mencari lowongan','Tiga lowongan dari alumni sedang dibuka.','Lihat lowongan']],'siswa':[['masuk ke kelas daring','Gunakan akun yang diberikan sekolah.','Masuk'],['mencari buku','Lihat buku yang tersedia di perpustakaan.','Cari buku']]}
opt=lambda l:''.join(f'<option>{x}</option>' for x in l)
page('b-kalimat.html','Arah B: satu kalimat',FONT('F','familjen-grotesk')+'''
body{font:18px/1.5 F,sans-serif;color:#1c1633;background:#fff}.ask{background:#ffc53d;min-height:760px;display:flex;flex-direction:column}.top{display:flex;justify-content:space-between;padding:28px 48px;font-weight:700;font-size:19px}.ask form{padding:0 48px;margin:auto 0}
.big{font-size:clamp(40px,7.2vw,96px);line-height:1.3;letter-spacing:-.035em;font-weight:600}select{font:inherit;letter-spacing:inherit;color:#fff;background:#1c1633;border:0;border-radius:.12em;padding:0 .82em .06em .2em;max-width:100%;appearance:none;cursor:pointer;field-sizing:content;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='white' stroke-width='2.4'%3E%3Cpath d='M4 7l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right .2em center;background-size:.42em}.nw{white-space:nowrap}select:hover{background-color:#3a2f66}
.ans{display:flex;align-items:center;gap:32px;padding:32px 48px 44px;flex-wrap:wrap}.ans p{font-size:22px;max-width:36ch;flex:1 1 320px}.go{background:#1c1633;color:#fff;text-decoration:none;font-weight:700;font-size:24px;padding:20px 34px;border-radius:8px}
.kabar{padding:88px 48px}.kabar li a{display:grid;grid-template-columns:200px 1fr;gap:32px;align-items:baseline;text-decoration:none;padding:26px 0;border-bottom:2px solid #1c1633}.kabar h3{font-size:clamp(26px,3.6vw,50px);line-height:1.08;letter-spacing:-.025em;font-weight:600}.kabar a:hover h3{text-decoration:underline;text-decoration-thickness:3px;text-underline-offset:.12em}h2{font-size:22px;font-weight:700}
.end{background:#1c1633;color:#fff;padding:72px 48px;display:grid;grid-template-columns:1.6fr 1fr;gap:64px}.end blockquote{margin:0;font-size:32px;line-height:1.28;letter-spacing:-.015em}.end p{margin-top:20px}.end dd{margin:0 0 16px;font-size:20px}.end dt{color:#ffc53d}
@media(max-width:800px){.top{padding:18px 16px;font-size:16px;gap:16px}.top span:first-child{max-width:20ch;line-height:1.2}.ask{min-height:700px}.ask form{padding:24px 16px}.big{font-size:37px;line-height:1.5}.ans{padding:16px 16px 28px;gap:20px}.go{width:100%;text-align:center}.kabar{padding:56px 16px}.kabar li a{grid-template-columns:1fr;gap:4px}.end{grid-template-columns:1fr;padding:48px 16px}.end blockquote{font-size:25px}}
''',f'''<main class="ask"><header class="top"><span>{S}</span><a href="#masuk">Masuk</a></header><form><h1 class="big">Saya <span class="nw"><select id="s" aria-label="Siapa Anda">{opt(T)}</select>,</span> mau <select id="m" aria-label="Keperluan Anda">{opt(x[0] for x in T['orang tua siswa'])}</select></h1></form><div class="ans" aria-live="polite"><p id="k">{T['orang tua siswa'][0][1]}</p><a class="go" id="g" href="#">{T['orang tua siswa'][0][2]}</a></div></main>
<section class="kabar"><h2>Kabar sekolah</h2><ul><li><a href="#"><span>25 Desember 2026</span><h3>Siswa raih juara Festival Sains Kota</h3></a></li><li><a href="#"><span>20 Desember 2026</span><h3>Perpustakaan punya sudut baca baru</h3></a></li><li><a href="#"><span>13 Desember 2026</span><h3>Satu kelas, satu pohon</h3></a></li></ul></section>
<footer class="end"><div><blockquote>Sekolah bukan sekadar tempat mengejar nilai, melainkan tempat anak-anak bertemu gagasan dan sahabat.</blockquote><p>Drs. H. Mulyadi, M.Pd., kepala sekolah</p></div><dl><dt>Alamat</dt><dd>Jl. Pendidikan Merdeka No. 45, Jakarta Pusat</dd><dt>Telepon</dt><dd>021-5550199</dd><dt>Surel</dt><dd>info@smpn1percontohan.sch.id</dd></dl></footer>
<script>const T={json.dumps(T)},s=document.getElementById('s'),m=document.getElementById('m');function u(){{const x=T[s.value][m.selectedIndex];k.textContent=x[1];g.textContent=x[2]}}s.onchange=()=>{{m.replaceChildren(...T[s.value].map(x=>new Option(x[0])));u()}};m.onchange=u</script>''')

# ---------- C: album foto ----------
page('c-foto.html','Arah C: album foto','''
body{font:17px/1.55 "Red Hat Text",sans-serif;color:#1d2420;background:#fff}h1,h2,h3,.q{font-family:"Red Hat Display",sans-serif}
.hero{position:relative;height:820px;color:#fff}.hero>img{position:absolute;inset:0;height:100%}.hero:after{content:"";position:absolute;inset:0;background:linear-gradient(#0a1f1699 0,#0a1f1600 22%,#0a1f1600 38%,#0a1f16e6 100%)}.hero:after{z-index:1}.hero>:not(img){z-index:2}.top{position:absolute;inset:0 0 auto;display:flex;justify-content:flex-end;gap:32px;padding:28px 48px;font-weight:600}.top a{text-decoration:none}
.ttl{position:absolute;left:48px;right:48px;bottom:128px}h1{font-size:clamp(46px,8.2vw,116px);line-height:.94;letter-spacing:-.045em;font-weight:800;max-width:11ch}
.bar{position:absolute;inset:auto 48px 0;display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid #ffffff99}.bar a{padding:22px 0 30px;text-decoration:none;font-weight:600;font-size:18px}.bar a:hover{text-decoration:underline;text-underline-offset:5px}
.album{padding:120px 48px 80px;display:grid;grid-template-columns:repeat(12,1fr);column-gap:24px;row-gap:0;align-items:start}.album h3{font-size:30px;line-height:1.1;letter-spacing:-.02em;font-weight:700;margin:16px 0 4px}.album article:nth-of-type(1){grid-column:1/8}.album article:nth-of-type(1) img{height:560px}.album article:nth-of-type(1) h3{font-size:44px}.album article:nth-of-type(2){grid-column:9/13;margin-top:180px}.album article:nth-of-type(2) img{height:440px}.album article:nth-of-type(3){grid-column:3/9;margin-top:-20px}.album article:nth-of-type(3) img{height:340px}.all{grid-column:9/13;align-self:end;font-weight:700;font-size:20px}
.q{padding:72px 48px 120px;font-size:clamp(28px,4vw,58px);line-height:1.12;letter-spacing:-.03em;font-weight:700;max-width:22em}.q small{display:block;font:500 17px/1.5 "Red Hat Text";letter-spacing:0;margin-top:24px}
footer{position:relative;background:#0d3b2a;color:#fff;padding:56px 48px;display:grid;grid-template-columns:2fr 1fr 1fr;gap:32px}footer b{display:block}
@media(max-width:800px){.hero{height:700px}.top{padding:18px 16px;justify-content:space-between;gap:10px;font-size:15px}.ttl{left:16px;right:16px;bottom:208px}h1{font-size:46px}.bar{inset:auto 16px 0;grid-template-columns:1fr 1fr;column-gap:16px}.bar a{padding:14px 0;font-size:16px;min-height:80px}.album{display:block;padding:56px 0 24px}.album article{margin:0 0 48px!important}.album article:nth-of-type(n) img{height:300px}.album article:nth-of-type(2){margin-left:64px!important}.album article:nth-of-type(3){margin-right:64px!important}.album h3,.album p{padding:0 16px}.album article:nth-of-type(1) h3{font-size:32px}.all{padding:0 16px}.q{padding:48px 16px 72px}footer{grid-template-columns:1fr;padding:40px 16px}}
''',f'''<main><section class="hero"><img src="aset/kampus.webp" alt="Halaman depan sekolah"><nav class="top"><a href="#">Profil</a><a href="#">Kabar</a><a href="#">SPMB</a><a href="#">Kontak</a><a href="#">Masuk</a></nav><div class="ttl"><h1>{S}</h1></div><div class="bar"><a href="#">Ajukan izin siswa</a><a href="#">Lacak berkas</a><a href="#">Legalisir ijazah</a><a href="#">Lapor atau mengadu</a></div></section>
<section class="album" aria-label="Kabar sekolah"><article><img src="aset/lab.webp" alt="Siswa bekerja dengan mikroskop di laboratorium"><h3>Siswa raih juara Festival Sains Kota</h3><p>25 Desember 2026</p></article><article><img src="aset/perpus.webp" alt="Sudut baca di perpustakaan"><h3>Perpustakaan punya sudut baca baru</h3><p>20 Desember 2026</p></article><article><img src="aset/pohon.webp" alt="Siswa dan guru menanam pohon"><h3>Satu kelas, satu pohon</h3><p>13 Desember 2026</p></article><a class="all" href="#">Semua kabar</a></section>
<p class="q">Sekolah bukan sekadar tempat mengejar nilai, melainkan tempat anak-anak bertemu gagasan dan sahabat.<small>Drs. H. Mulyadi, M.Pd., kepala sekolah</small></p></main>
<footer><b>{S}</b><span>Jl. Pendidikan Merdeka No. 45, Jakarta Pusat</span><span>021-5550199<br>info@smpn1percontohan.sch.id</span></footer>''')
