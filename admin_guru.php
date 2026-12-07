<?php require 'config.php';require 'admin_layout.php';need_admin();
$me=(int)$_SESSION['uid'];

if($_SERVER['REQUEST_METHOD']=='POST'){
 $a=$_POST['aksi']??'';$id=(int)($_POST['id']??0);
 if(!csrf_ok())flash('','Sesi tidak valid, silakan coba lagi.');
 elseif($a=='tambah'){
  $n=trim($_POST['nama']??'');$em=trim($_POST['email']??'');$pw=$_POST['password']??'';$role=($_POST['role']??'')==='admin'?'admin':'guru';
  if(!$n||!filter_var($em,FILTER_VALIDATE_EMAIL)||strlen($pw)<6)flash('','Isi nama, email valid, dan password minimal 6 karakter.');
  elseif(qv('SELECT 1 FROM users WHERE email=?',[$em]))flash('','Email sudah terdaftar.');
  else{$pdo->prepare('INSERT INTO users(nama,email,password,role) VALUES(?,?,?,?)')->execute([$n,$em,password_hash($pw,PASSWORD_DEFAULT),$role]);flash('ok',"Akun $n berhasil dibuat.");}
 }elseif($a=='role'){
  if($id==$me)flash('','Anda tidak dapat mengubah peran akun sendiri.');
  else{$pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([($_POST['role']??'')==='admin'?'admin':'guru',$id]);flash('ok','Peran akun diperbarui.');}
 }elseif($a=='reset'){
  $pw=$_POST['password']??'';
  if(strlen($pw)<6)flash('','Password baru minimal 6 karakter.');
  else{$pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw,PASSWORD_DEFAULT),$id]);flash('ok','Password berhasil direset.');}
 }elseif($a=='hapus'){
  if($id==$me)flash('','Anda tidak dapat menghapus akun sendiri.');
  else{$pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);flash('ok','Akun beserta seluruh jurnalnya telah dihapus.');}
 }
 header('Location: admin_guru.php');exit;}

$us=qa('SELECT u.id,u.nama,u.email,u.role,u.created_at,COUNT(j.id) n,MAX(j.tanggal) terakhir FROM users u LEFT JOIN jurnal j ON j.user_id=u.id GROUP BY u.id ORDER BY u.role,u.nama');
admin_head('Kelola Guru','guru');?>
<div class="bar"><div><h2>Kelola Guru</h2><p class="muted"><?=count($us)?> akun terdaftar</p></div></div>

<form method="post" class="card"><?=csrf_field()?><input type="hidden" name="aksi" value="tambah">
 <h3>Tambah akun</h3>
 <div class="grid">
  <label>Nama Lengkap<input name="nama" required></label>
  <label>Email<input type="email" name="email" required></label>
  <label>Password (min. 6 karakter)<input type="password" name="password" minlength="6" required></label>
  <label>Peran<select name="role"><option value="guru">Guru</option><option value="admin">Admin</option></select></label>
 </div>
 <p style="margin:14px 0 0"><button class="btn">+ Tambah Akun</button></p>
</form>

<div class="card"><div class="scroll"><table>
<tr><th>Nama</th><th>Email</th><th>Jurnal</th><th>Terakhir mengisi</th><th>Terdaftar</th><th>Aksi</th></tr>
<?php foreach($us as $u):$self=$u['id']==$me;?>
<tr><td><?=e($u['nama'])?> <?php if($u['role']=='admin'):?><span class="badge adm">Admin</span><?php endif;?><?php if($self):?> <span class="badge">Anda</span><?php endif;?></td>
<td><?=e($u['email'])?></td>
<td><a href="admin_jurnal.php?guru=<?=$u['id']?>"><?=$u['n']?> jurnal</a></td>
<td><?=$u['terakhir']?e(date('d-m-Y',strtotime($u['terakhir']))):'<span class="muted">belum pernah</span>'?></td>
<td><?=e(date('d-m-Y',strtotime($u['created_at'])))?></td>
<td><div class="act wrap">
 <details class="rs"><summary>🔑 Reset password</summary>
  <form method="post" class="inl"><?=csrf_field()?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?=$u['id']?>">
  <input type="password" name="password" placeholder="Password baru" minlength="6" required><button class="btn mini">Simpan</button></form></details>
 <?php if(!$self):?>
 <form method="post" onsubmit="return confirm('Ubah peran akun ini?')"><?=csrf_field()?><input type="hidden" name="aksi" value="role"><input type="hidden" name="id" value="<?=$u['id']?>">
  <input type="hidden" name="role" value="<?=$u['role']=='admin'?'guru':'admin'?>"><button class="btn ghost mini"><?=$u['role']=='admin'?'Jadikan Guru':'Jadikan Admin'?></button></form>
 <form method="post" onsubmit="return confirm('Hapus akun <?=e(addslashes($u['nama']))?>? Seluruh jurnal milik akun ini ikut terhapus dan tidak bisa dikembalikan.')"><?=csrf_field()?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=$u['id']?>"><button class="del" title="Hapus akun">🗑</button></form>
 <?php endif;?></div></td></tr>
<?php endforeach;?></table></div></div>
<?php admin_foot();
