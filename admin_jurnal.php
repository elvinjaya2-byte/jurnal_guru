<?php require 'config.php';require 'admin_layout.php';need_admin();

// ---- Hapus jurnal (admin boleh menghapus jurnal siapa pun)
if($_SERVER['REQUEST_METHOD']=='POST'&&isset($_POST['hapus'])){
 if(csrf_ok()){$pdo->prepare('DELETE FROM jurnal WHERE id=?')->execute([(int)$_POST['hapus']]);flash('ok','Jurnal berhasil dihapus.');}
 else flash('','Sesi tidak valid, silakan coba lagi.');
 header('Location: '.$_SERVER['REQUEST_URI']);exit;}

// ---- Filter
$g=(int)($_GET['guru']??0);$qs=trim($_GET['q']??'');$dari=$_GET['dari']??'';$sd=$_GET['sampai']??'';
$tgl='/^\d{4}-\d{2}-\d{2}$/';if(!preg_match($tgl,$dari))$dari='';if(!preg_match($tgl,$sd))$sd='';
$w=['1=1'];$p=[];
if($g){$w[]='j.user_id=?';$p[]=$g;}
if($qs!==''){$w[]='(j.mapel LIKE ? OR j.kelas LIKE ? OR j.materi_pokok LIKE ? OR j.sub_materi LIKE ?)';array_push($p,...array_fill(0,4,"%$qs%"));}
if($dari){$w[]='j.tanggal>=?';$p[]=$dari;}
if($sd){$w[]='j.tanggal<=?';$p[]=$sd;}
$W=implode(' AND ',$w);

// ---- Unduh CSV (buka dengan Excel)
if(isset($_GET['export'])){
 $rows=qa("SELECT j.*,u.nama owner FROM jurnal j JOIN users u ON u.id=j.user_id WHERE $W ORDER BY j.tanggal DESC,j.id DESC",$p);
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="rekap_jurnal_'.date('Ymd').'.csv"');
 $o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");
 $safe=fn($v)=>preg_match('/^[=+\-@\t\r]/',(string)$v)?"'".$v:$v; // cegah rumus Excel dari isian teks
 fputcsv($o,['Tanggal','Guru','Mata Pelajaran','Kelas','Semester','Pertemuan','Jam','Materi Pokok','Sub Materi','Jumlah Siswa','Hadir','Sakit','Izin','Tanpa Keterangan','Keaktifan','Media','Permasalahan','Tindak Lanjut'],';');
 foreach($rows as $r)fputcsv($o,array_map($safe,[$r['tanggal'],$r['owner'],$r['mapel'],$r['kelas'],$r['semester'],$r['pertemuan'],$r['jam'],$r['materi_pokok'],$r['sub_materi'],$r['total'],$r['hadir'],$r['sakit'],$r['izin'],$r['alpa'],$r['keaktifan'],$r['media_pilih'],$r['masalah'],$r['tindak_lanjut']]),';');
 exit;}

// ---- Daftar + halaman
$per=15;$jml=(int)qv("SELECT COUNT(*) FROM jurnal j WHERE $W",$p);
$pages=max(1,(int)ceil($jml/$per));$hal=min($pages,max(1,(int)($_GET['hal']??1)));
$rows=qa("SELECT j.id,j.tanggal,j.mapel,j.kelas,j.pertemuan,j.sub_materi,u.nama FROM jurnal j JOIN users u ON u.id=j.user_id WHERE $W ORDER BY j.tanggal DESC,j.id DESC LIMIT $per OFFSET ".(($hal-1)*$per),$p);
$gurus=qa('SELECT id,nama FROM users ORDER BY nama');
$base=$_GET;unset($base['hal'],$base['export']);
$link=fn($h)=>'?'.http_build_query($base+['hal'=>$h]);
admin_head('Semua Jurnal','jurnal');?>
<div class="bar"><div><h2>Semua Jurnal</h2><p class="muted"><?=$jml?> jurnal ditemukan</p></div>
<a class="btn ghost" href="?<?=e(http_build_query($base+['export'=>1]))?>">⬇ Unduh CSV (Excel)</a></div>

<form method="get" class="card filter">
 <label>Guru<select name="guru"><option value="0">Semua guru</option><?php foreach($gurus as $u):?><option value="<?=$u['id']?>" <?=$g==$u['id']?'selected':''?>><?=e($u['nama'])?></option><?php endforeach;?></select></label>
 <label>Cari (mapel / kelas / materi)<input name="q" value="<?=e($qs)?>"></label>
 <label>Dari tanggal<input type="date" name="dari" value="<?=e($dari)?>"></label>
 <label>Sampai tanggal<input type="date" name="sampai" value="<?=e($sd)?>"></label>
 <div class="act"><button class="btn">Terapkan</button><a class="btn ghost" href="admin_jurnal.php">Reset</a></div>
</form>

<div class="card"><?php if(!$rows):?><p class="muted center">Tidak ada jurnal yang cocok dengan filter.</p><?php else:?>
<div class="scroll"><table><tr><th>Tanggal</th><th>Guru</th><th>Mapel</th><th>Kelas</th><th>Pert.</th><th>Sub Materi</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr><td><?=e(hari($r['tanggal']))?></td><td><?=e($r['nama'])?></td><td><?=e($r['mapel'])?></td><td><?=e($r['kelas'])?></td><td><?=e($r['pertemuan'])?></td><td><?=e($r['sub_materi'])?></td>
<td><div class="act"><a href="print.php?id=<?=$r['id']?>" target="_blank">🖨 Cetak</a>
<form method="post" onsubmit="return confirm('Hapus jurnal ini? Tindakan tidak bisa dibatalkan.')"><?=csrf_field()?><button name="hapus" value="<?=$r['id']?>" class="del" title="Hapus">🗑</button></form></div></td></tr><?php endforeach;?></table></div>
<?php if($pages>1):?><div class="pager"><?php if($hal>1):?><a href="<?=e($link($hal-1))?>">‹</a><?php endif;
 for($i=max(1,$hal-2);$i<=min($pages,$hal+2);$i++):?><?=$i==$hal?"<span>$i</span>":'<a href="'.e($link($i)).'">'.$i.'</a>'?><?php endfor;
 if($hal<$pages):?><a href="<?=e($link($hal+1))?>">›</a><?php endif;?></div><?php endif;endif;?></div>
<?php admin_foot();
