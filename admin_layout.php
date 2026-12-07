<?php
// Fungsi bantu untuk semua halaman admin
function qv($sql,$p=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($p);return $s->fetchColumn();}
function qa($sql,$p=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($p);return $s->fetchAll();}
function flash($t,$m){$_SESSION['flash']=[$t,$m];} // $t: 'ok' = sukses, '' = galat
function bln($d){$b=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];return $b[(int)date('n',strtotime($d))].' '.date('Y',strtotime($d));}
function admin_head($title,$on){
 $nav=['admin.php'=>['Dashboard','dash'],'admin_jurnal.php'=>['Semua Jurnal','jurnal'],'admin_guru.php'=>['Kelola Guru','guru'],'index.php'=>['Jurnal Saya','me']];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> - Admin Jurnal Guru</title><link rel="stylesheet" href="style.css?v=<?=filemtime(__DIR__."/style.css")?>"></head><body>
<header class="top">
  <b class="brand"><img src="Logo.png" alt="Logo Jurnal Mengajar" class="logo">Jurnal Mengajar <span class="badge adm">Admin</span></b>
  <span>Halo, <?=e($_SESSION['nama'])?> · <a href="logout.php">Keluar</a></span>
</header>
<main><nav class="tabs"><?php foreach($nav as $u=>[$l,$k]):?><a href="<?=$u?>" class="<?=$k==$on?'on':''?>"><?=$l?></a><?php endforeach;?></nav>
<?php if(!empty($_SESSION['flash'])):[$t,$m]=$_SESSION['flash'];unset($_SESSION['flash']);?><div class="alert <?=e($t)?>"><?=e($m)?></div><?php endif;?>
<?php }
function admin_foot(){echo '</main></body></html>';}
