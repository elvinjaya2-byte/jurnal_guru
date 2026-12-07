<?php require 'config.php';need();
$id=(int)($_GET['id']??0);$copy=(int)($_GET['copy']??0);$d=array_fill_keys(array_keys($F),'');
if($id||$copy){$s=$pdo->prepare('SELECT * FROM jurnal WHERE id=? AND user_id=?');$s->execute([$id?:$copy,$_SESSION['uid']]);
 $d=$s->fetch()?:$d;if($copy){$d['tanggal']=date('Y-m-d');$d['pertemuan']=(string)((int)$d['pertemuan']+1);foreach(['keaktifan','respon','masalah','tindak_lanjut','tugas','ref_baik','ref_perbaiki','ref_rencana','catatan','hadir','sakit','izin','alpa'] as $k)$d[$k]='';}}
if(!$d['nama_guru'])$d['nama_guru']=$_SESSION['nama'];
$err=[];
if($_SERVER['REQUEST_METHOD']=='POST'){
 // Validasi: semua kolom wajib kecuali bagian Tugas & Media Pembelajaran (tugas, media_pilih, media_lain)
 $post=[];foreach($F as $k=>$f){$x=$_POST[$k]??'';if(is_array($x))$x=implode(', ',$x);$post[$k]=trim($x);}
 $opsional=['tugas','media_pilih','media_lain','nip_guru'];
 foreach($F as $k=>$f){if(in_array($k,$opsional))continue;if($post[$k]==='')$err[$k]=1;}
 if($err)$d=array_merge($d,$post);
}
if($_SERVER['REQUEST_METHOD']=='POST'&&!$err){
 $v=[];foreach($F as $k=>$f){$x=$_POST[$k]??'';if(is_array($x))$x=implode(', ',$x);$x=trim($x);
  $v[$k]=$x!==''?$x:($f[1]=='number'?0:($f[1]=='date'?null:''));}
 if($id){$set=implode(',',array_map(fn($k)=>"$k=?",array_keys($F)));
  $pdo->prepare("UPDATE jurnal SET $set WHERE id=? AND user_id=?")->execute([...array_values($v),$id,$_SESSION['uid']]);$pid=$id;}
 else{$cols=implode(',',array_keys($F));$q=implode(',',array_fill(0,count($F),'?'));
  $pdo->prepare("INSERT INTO jurnal(user_id,$cols) VALUES(?,$q)")->execute([$_SESSION['uid'],...array_values($v)]);$pid=$pdo->lastInsertId();}
 header("Location: print.php?id=$pid");exit;}
$g='';
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Form Jurnal</title><link rel="stylesheet" href="style.css?v=<?=filemtime(__DIR__."/style.css")?>">
<style>/* cadangan: pesan error tetap tampil benar walau style.css di hosting masih versi lama */
.req{color:#d93025;font-weight:700}
.err{display:none;align-items:center;gap:6px;color:#d93025;font-size:.82rem;font-weight:500;margin-top:2px}
.err.show{display:flex}
.err::before{content:"!";display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;border-radius:50%;background:#d93025;color:#fff;font-size:.7rem;font-weight:700;flex-shrink:0}
.fld.invalid input:not([type=radio]):not([type=checkbox]),.fld.invalid textarea{border-color:#d93025;background:#fff8f7}
.fld.invalid .lb{color:#d93025}</style></head><body>
<header class="top">
  <b class="brand">
    <img src="Logo.png" alt="Logo Jurnal Mengajar" class="logo">
    Jurnal Mengajar
  </b>
  <span>Halo, <?=e($_SESSION['nama'])?> · <?php if(is_admin()):?><a href="admin.php">Panel Admin</a> · <?php endif;?><a href="logout.php">Keluar</a></span>
</header>
<main><h2><?=$id?'Edit':'Buat'?> Jurnal</h2><?php if($err):?><div class="alert" style="margin-top:14px">Masih ada <?=count($err)?> kolom wajib yang belum diisi. Silakan lengkapi kolom bertanda merah.</div><?php endif;?><form method="post" id="jf" novalidate>
<?php foreach($F as $k=>$f):
 if($f[2]!=$g){if($g)echo '</div></div>';$g=$f[2];echo '<div class="card"><h3>'.e($g).'</h3><div class="grid">';}
 if($f[1]=='radio'||$f[1]=='check'):
  $chk=$f[1]=='check';$sel=$chk?array_map('trim',explode(',',$d[$k])):[$d[$k]];?>
  <div class="full fld<?=isset($err[$k])?' invalid':''?>" data-name="<?=$k?>" data-type="<?=$f[1]?>"><span class="lb"><?=e($f[0])?><?=!in_array($k,['tugas','media_pilih','media_lain','nip_guru'])?' <span class="req">*</span>':''?></span><div class="opts">
  <?php foreach($OPT[$k] as $o):?><label class="chip"><input type="<?=$chk?'checkbox':'radio'?>" name="<?=$k.($chk?'[]':'')?>" value="<?=e($o)?>" <?=in_array($o,$sel)?'checked':''?>> <?=e($o)?></label><?php endforeach;?>
  </div><div class="err<?=isset($err[$k])?' show':''?>">Pertanyaan ini wajib diisi</div></div>
 <?php else:?>
  <label class="fld <?=$f[1]=='area'?'full':''?><?=isset($err[$k])?' invalid':''?>" data-name="<?=$k?>" data-type="<?=$f[1]?>"><span><?=e($f[0])?><?=!in_array($k,['tugas','media_pilih','media_lain','nip_guru'])?' <span class="req">*</span>':''?></span>
  <?php if($f[1]=='area'):?><textarea name="<?=$k?>" rows="3"><?=e($d[$k])?></textarea>
  <?php else:?><input type="<?=$f[1]?>" name="<?=$k?>" value="<?=e($d[$k])?>"><?php endif;?><div class="err<?=isset($err[$k])?' show':''?>">Pertanyaan ini wajib diisi</div></label>
 <?php endif;endforeach;?></div></div>
<div class="bar"><span></span><button class="btn">💾 Simpan & Lihat Hasil Cetak</button></div></form></main>
<script>
(function(){
 var f=document.getElementById('jf');
 function wajib(w){return ['tugas','media_pilih','media_lain','nip_guru'].indexOf(w.dataset.name)<0;}
 function terisi(w){
  if(w.dataset.type==='radio'||w.dataset.type==='check')return !!w.querySelector('input:checked');
  var i=w.querySelector('input,textarea');return i.value.trim()!=='';
 }
 function tandai(w,salah){w.classList.toggle('invalid',salah);var e=w.querySelector('.err');if(e)e.classList.toggle('show',salah);}
 function cek(w){var salah=wajib(w)&&!terisi(w);tandai(w,salah);return !salah;}
 var ws=f.querySelectorAll('.fld');
 f.addEventListener('submit',function(ev){
  var pertama=null;
  Array.prototype.forEach.call(ws,function(w){if(!cek(w)&&!pertama)pertama=w;});
  if(pertama){ev.preventDefault();pertama.scrollIntoView({behavior:'smooth',block:'center'});
   var i=pertama.querySelector('input,textarea');if(i)setTimeout(function(){i.focus({preventScroll:true});},350);}
 });
 // Pesan hilang otomatis saat kolom diisi
 Array.prototype.forEach.call(ws,function(w){
  w.addEventListener('input',function(){if(w.classList.contains('invalid'))cek(w);});
  w.addEventListener('change',function(){if(w.classList.contains('invalid'))cek(w);});
 });
 var inv=f.querySelector('.fld.invalid');if(inv)inv.scrollIntoView({block:'center'});
})();
</script>
</body></html>
