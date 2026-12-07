<?php require 'config.php';require 'admin_layout.php';need_admin();
$today=date('Y-m-d');$awal=date('Y-m-01');$akhir=date('Y-m-t');

// ---- Angka ringkasan
$jmlGuru=qv("SELECT COUNT(*) FROM users WHERE role='guru'");
$jmlJurnal=qv('SELECT COUNT(*) FROM jurnal');
$bulanIni=qv('SELECT COUNT(*) FROM jurnal WHERE tanggal BETWEEN ? AND ?',[$awal,$akhir]);
$hariIni=qv('SELECT COUNT(*) FROM jurnal WHERE tanggal=?',[$today]);
$h=qa('SELECT SUM(hadir) h,SUM(total) t FROM jurnal WHERE tanggal BETWEEN ? AND ?',[$awal,$akhir])[0];
$pctHadir=$h['t']>0?round(100*$h['h']/$h['t'],1):null;

// ---- Grafik 14 hari terakhir
$mulai=date('Y-m-d',strtotime('-13 days'));
$per=array_column(qa('SELECT tanggal,COUNT(*) n FROM jurnal WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal',[$mulai,$today]),'n','tanggal');
$days=[];for($i=13;$i>=0;$i--){$d=date('Y-m-d',strtotime("-$i days"));$days[$d]=(int)($per[$d]??0);}
$max=max(1,max($days));$wd=['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

// ---- Mapel, guru teraktif, guru belum mengisi, jurnal terbaru
$mapel=qa("SELECT mapel,COUNT(*) n FROM jurnal WHERE tanggal BETWEEN ? AND ? AND mapel<>'' GROUP BY mapel ORDER BY n DESC LIMIT 6",[$awal,$akhir]);
$mmax=max(1,$mapel?$mapel[0]['n']:1);
$top=qa('SELECT u.nama,COUNT(j.id) n FROM users u JOIN jurnal j ON j.user_id=u.id WHERE j.tanggal BETWEEN ? AND ? GROUP BY u.id ORDER BY n DESC,u.nama LIMIT 5',[$awal,$akhir]);
$lalai=qa("SELECT u.nama,MAX(j.tanggal) terakhir FROM users u LEFT JOIN jurnal j ON j.user_id=u.id WHERE u.role='guru' GROUP BY u.id HAVING MAX(j.tanggal) IS NULL OR MAX(j.tanggal)<? ORDER BY MAX(j.tanggal) IS NULL DESC,MAX(j.tanggal) ASC",[date('Y-m-d',strtotime('-6 days'))]);
$baru=qa('SELECT j.id,j.tanggal,j.mapel,j.kelas,j.sub_materi,u.nama FROM jurnal j JOIN users u ON u.id=j.user_id ORDER BY j.created_at DESC,j.id DESC LIMIT 8');

admin_head('Dashboard','dash');?>
<div class="bar"><div><h2>Dashboard Admin</h2><p class="muted">Ringkasan aktivitas jurnal · <?=e(bln($today))?></p></div>
<a class="btn" href="admin_jurnal.php?dari=<?=$awal?>&sampai=<?=$akhir?>&export=1">⬇ Unduh Rekap Bulan Ini</a></div>

<div class="stats">
 <div class="stat"><b><?=$jmlGuru?></b><span>Guru terdaftar</span></div>
 <div class="stat"><b><?=$jmlJurnal?></b><span>Total jurnal</span></div>
 <div class="stat g"><b><?=$bulanIni?></b><span>Jurnal bulan ini</span></div>
 <div class="stat g"><b><?=$hariIni?></b><span>Jurnal hari ini</span></div>
 <div class="stat"><b><?=$pctHadir!==null?str_replace('.',',',$pctHadir).'%':'–'?></b><span>Kehadiran siswa bulan ini</span></div>
</div>

<div class="cols">
 <div class="card"><h3>Jurnal masuk 14 hari terakhir</h3>
  <div class="chart"><?php foreach($days as $d=>$n):$w=(int)date('w',strtotime($d));?>
   <div class="c<?=$w==0||$w==6?' we':''?>" title="<?=e(hari($d))?>: <?=$n?> jurnal"><em><?=$n?:''?></em><i style="height:<?=round($n/$max*120)?>px"></i><small><?=$wd[$w]?><br><?=date('d',strtotime($d))?></small></div>
  <?php endforeach;?></div></div>
 <div class="card"><h3>Mapel bulan ini</h3>
  <?php if(!$mapel):?><p class="muted">Belum ada data bulan ini.</p><?php endif;?>
  <?php foreach($mapel as $m):?><div class="hbar"><div><span><?=e($m['mapel'])?></span><b><?=$m['n']?></b></div><i style="width:<?=round($m['n']/$mmax*100)?>%"></i></div><?php endforeach;?></div>
</div>

<div class="cols">
 <div class="card"><h3>Jurnal terbaru</h3>
  <?php if(!$baru):?><p class="muted center">Belum ada jurnal.</p><?php else:?>
  <div class="scroll"><table><tr><th>Tanggal</th><th>Guru</th><th>Mapel</th><th>Kelas</th><th></th></tr>
  <?php foreach($baru as $r):?><tr><td><?=e(hari($r['tanggal']))?></td><td><?=e($r['nama'])?></td><td><?=e($r['mapel'])?></td><td><?=e($r['kelas'])?></td><td><a href="print.php?id=<?=$r['id']?>" target="_blank">🖨 Cetak</a></td></tr><?php endforeach;?></table></div>
  <p class="center" style="margin:12px 0 0"><a href="admin_jurnal.php">Lihat semua jurnal</a></p><?php endif;?></div>
 <div>
  <div class="card"><h3>Paling aktif bulan ini</h3>
   <?php if(!$top):?><p class="muted">Belum ada data.</p><?php endif;?>
   <ol class="rank"><?php foreach($top as $t):?><li><span><?=e($t['nama'])?></span><b><?=$t['n']?></b></li><?php endforeach;?></ol></div>
  <div class="card"><h3>Belum mengisi 7 hari terakhir</h3>
   <?php if(!$lalai):?><p class="muted">Semua guru sudah mengisi jurnal. 🎉</p><?php else:?>
   <ul class="rank"><?php foreach(array_slice($lalai,0,6) as $t):?><li><span><?=e($t['nama'])?></span><small class="muted"><?=$t['terakhir']?date('d-m-Y',strtotime($t['terakhir'])):'belum pernah'?></small></li><?php endforeach;?></ul>
   <?php if(count($lalai)>6):?><p class="muted" style="margin:8px 0 0">dan <?=count($lalai)-6?> guru lainnya · <a href="admin_guru.php">lihat semua</a></p><?php endif;endif;?></div>
 </div>
</div>
<?php admin_foot();
