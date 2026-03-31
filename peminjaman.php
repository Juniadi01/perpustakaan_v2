<?php
require_once 'koneksi.php'; require_once 'auth.php'; cekLogin();
$notif=getNotif();
mysqli_query($koneksi,"UPDATE peminjaman SET status='terlambat' WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE()");
$sf=$_GET['status']??'';$cari=trim($_GET['cari']??'');$limit=10;$page=max(1,(int)($_GET['page']??1));$offset=($page-1)*$limit;
$uF=isAdmin()?"":" AND p.id_user={$_SESSION['id_user']}";
$where="WHERE 1=1 $uF";
if($sf) $where.=" AND p.status='".mysqli_real_escape_string($koneksi,$sf)."'";
if($cari) $where.=" AND (b.judul_buku LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%'".(isAdmin()?" OR u.nama LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%'":'').")";
$total_rows=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman p JOIN users u ON p.id_user=u.id_user JOIN buku b ON p.id_buku=b.id_buku $where"))['n'];
$total_pages=max(1,ceil($total_rows/$limit));
$result=mysqli_query($koneksi,"SELECT p.*,u.nama,u.username,b.judul_buku,b.kode_buku FROM peminjaman p JOIN users u ON p.id_user=u.id_user JOIN buku b ON p.id_buku=b.id_buku $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
$uid=$_SESSION['id_user'];
if(isAdmin()){$sD=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='dipinjam'"))['n'];$sT=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='terlambat'"))['n'];$sK=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='dikembalikan'"))['n'];$tD=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman"))['n'];}
else{$sD=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='dipinjam'"))['n'];$sT=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='terlambat'"))['n'];$sK=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='dikembalikan'"))['n'];$tD=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman WHERE id_user=$uid"))['n'];}
$bukus=isAdmin()?mysqli_query($koneksi,"SELECT id_buku,kode_buku,judul_buku,stok_tersedia FROM buku WHERE stok_tersedia>0 ORDER BY judul_buku"):null;
$users_list=isAdmin()?mysqli_query($koneksi,"SELECT id_user,nama,username FROM users ORDER BY nama"):null;
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?=isAdmin()?'Peminjaman':'Pinjaman Saya'?> – Perpustakaan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<?php include 'sidebar.php';?>
</head><body>
<div class="topbar"><div class="d-flex align-items-center gap-3"><button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button><div><div class="tb-title"><i class="bi bi-<?=isAdmin()?'arrow-left-right':'bookmark-fill'?> me-2" style="color:var(--gold)"></i><?=isAdmin()?'Manajemen Peminjaman':'Pinjaman Saya'?></div><nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Peminjaman</li></ol></nav></div></div>
<?php if(isAdmin()):?><button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalPinjam"><i class="bi bi-plus-circle-fill"></i>Catat Pinjaman</button><?php else:?><a href="index.php" class="btn-navy"><i class="bi bi-book"></i>Cari Buku</a><?php endif;?>
</div>
<div class="page-content">
<?php if($notif['msg']):?><div class="alert alert-<?=$notif['status']==='success'?'success':'danger'?> alert-dismissible fade show d-flex gap-2 mb-4"><i class="bi bi-<?=$notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill'?>"></i><?=htmlspecialchars($notif['msg'])?><button class="btn-close ms-auto" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if(!isAdmin()&&$sT>0):?><div class="alert alert-danger d-flex align-items-center gap-2 mb-3"><i class="bi bi-exclamation-triangle-fill fs-5"></i><div>Kamu memiliki <b><?=$sT?> buku terlambat</b>! Segera kembalikan.</div></div><?php endif;?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#fffbeb;color:#b45309"><i class="bi bi-book-half"></i></div><div><div class="s-val"><?=$sD?></div><div class="s-lbl">Dipinjam</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-clock-history"></i></div><div><div class="s-val"><?=$sT?></div><div class="s-lbl">Terlambat</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#d1fae5;color:#059669"><i class="bi bi-check-circle-fill"></i></div><div><div class="s-val"><?=$sK?></div><div class="s-lbl">Dikembalikan</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-cash-coin"></i></div><div><div class="s-val" style="font-size:1.1rem">Rp <?=number_format($tD,0,',','.')?></div><div class="s-lbl">Total Denda</div></div></div></div>
</div>
<div class="ccard mb-4"><div class="ccard-body py-3"><form method="GET" class="d-flex flex-wrap gap-2"><input type="text" name="cari" class="form-control" style="max-width:260px" placeholder="Cari judul..." value="<?=htmlspecialchars($cari)?>">
<select name="status" class="form-select" style="width:auto"><option value="">Semua</option><option value="dipinjam" <?=$sf==='dipinjam'?'selected':''?>>Dipinjam</option><option value="terlambat" <?=$sf==='terlambat'?'selected':''?>>Terlambat</option><option value="dikembalikan" <?=$sf==='dikembalikan'?'selected':''?>>Dikembalikan</option></select>
<button type="submit" class="btn-navy">Filter</button><?php if($cari||$sf):?><a href="peminjaman.php" class="btn-outline-navy">Reset</a><?php endif;?></form></div></div>
<div class="ccard"><div class="ccard-head"><h6><i class="bi bi-table" style="color:var(--gold)"></i>Data Peminjaman</h6><span class="text-muted small"><b><?=$total_rows?></b> transaksi</span></div>
<div class="table-responsive"><table class="table table-hover mb-0">
<thead><tr><th>No</th><?php if(isAdmin()):?><th>Peminjam</th><?php endif;?><th>Buku</th><th>Tgl Pinjam</th><th>Rencana</th><th>Aktual</th><th>Denda</th><th>Status</th><?php if(isAdmin()):?><th class="text-center">Aksi</th><?php endif;?></tr></thead>
<tbody>
<?php $no=$offset+1;$cnt=0;while($row=mysqli_fetch_assoc($result)):$cnt++;?>
<tr <?=$row['status']==='terlambat'?'style="background:#fff5f5"':''?>>
    <td class="text-muted small"><?=$no++?></td>
    <?php if(isAdmin()):?><td><div class="fw-600 small"><?=htmlspecialchars($row['nama'])?></div><div class="text-muted" style="font-size:.72rem">@<?=$row['username']?></div></td><?php endif;?>
    <td><div class="fw-600 small" style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=htmlspecialchars($row['judul_buku'])?></div><code class="small"><?=$row['kode_buku']?></code></td>
    <td class="small"><?=date('d/m/Y',strtotime($row['tanggal_pinjam']))?></td>
    <td class="small"><?=date('d/m/Y',strtotime($row['tanggal_kembali_rencana']))?></td>
    <td class="small"><?=$row['tanggal_kembali_aktual']?date('d/m/Y',strtotime($row['tanggal_kembali_aktual'])):'<span class="text-muted">—</span>'?></td>
    <td><?=$row['denda']>0?'<span class="tag tag-red small">Rp '.number_format($row['denda'],0,',','.').'</span>':'<span class="text-muted small">—</span>'?></td>
    <td><?php if($row['status']==='dipinjam')echo'<span class="tag tag-yellow">Dipinjam</span>';elseif($row['status']==='dikembalikan')echo'<span class="tag tag-green">Kembali</span>';else echo'<span class="tag tag-red">⚠ Terlambat</span>';?></td>
    <?php if(isAdmin()):?><td class="text-center"><?php if($row['status']!=='dikembalikan'):?><button onclick="konfKembali(<?=$row['id_pinjam']?>,'<?=htmlspecialchars(addslashes($row['nama']))?>','<?=htmlspecialchars(addslashes($row['judul_buku']))?>','<?=$row['tanggal_kembali_rencana']?>')" class="btn-icon btn-icon-success" title="Kembalikan"><i class="bi bi-arrow-return-left"></i></button><?php else:?><span class="text-muted small">✓</span><?php endif;?></td><?php endif;?>
</tr>
<?php endwhile;if($cnt===0):?><tr><td colspan="<?=isAdmin()?10:8?>" class="text-center py-5 text-muted"><i class="bi bi-inbox d-block" style="font-size:3rem;opacity:.3"></i><div class="mt-2"><?=isAdmin()?'Tidak ada data':'Kamu belum memiliki pinjaman'?></div><?php if(!isAdmin()):?><a href="index.php" class="btn-gold mt-3 px-4">Cari Buku</a><?php endif;?></td></tr><?php endif;?>
</tbody></table></div>
<?php if($total_pages>1):?><div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2"><div class="text-muted small">Hal. <b><?=$page?></b> dari <b><?=$total_pages?></b></div><nav><ul class="pagination mb-0"><?php $qStr=http_build_query(array_filter(['cari'=>$cari,'status'=>$sf]));if($page>1):?><li class="page-item"><a class="page-link" href="?<?=$qStr?>&page=<?=$page-1?>"><i class="bi bi-chevron-left"></i></a></li><?php endif;for($i=max(1,$page-2);$i<=min($total_pages,$page+2);$i++):?><li class="page-item <?=$i===$page?'active':''?>"><a class="page-link" href="?<?=$qStr?>&page=<?=$i?>"><?=$i?></a></li><?php endfor;if($page<$total_pages):?><li class="page-item"><a class="page-link" href="?<?=$qStr?>&page=<?=$page+1?>"><i class="bi bi-chevron-right"></i></a></li><?php endif;?></ul></nav></div><?php endif;?>
</div></div></div>

<?php if(isAdmin()):?>
<div class="modal fade" id="modalPinjam" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden">
<div class="modal-header" style="background:var(--navy);color:#fff;border:none"><h6 class="modal-title fw-600"><i class="bi bi-bookmark-plus me-2"></i>Catat Peminjaman</h6><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<form action="proses_pinjam.php" method="POST"><div class="modal-body p-4">
<div class="mb-3"><label class="form-label fw-600">Peminjam</label><select name="id_user" class="form-select" required><option value="">-- Pilih User --</option><?php while($u=mysqli_fetch_assoc($users_list)):?><option value="<?=$u['id_user']?>"><?=htmlspecialchars($u['nama'])?> (@<?=$u['username']?>)</option><?php endwhile;?></select></div>
<div class="mb-3"><label class="form-label fw-600">Buku</label><select name="id_buku" class="form-select" required><option value="">-- Pilih Buku --</option><?php while($bk=mysqli_fetch_assoc($bukus)):?><option value="<?=$bk['id_buku']?>">[<?=$bk['kode_buku']?>] <?=htmlspecialchars($bk['judul_buku'])?> (Stok: <?=$bk['stok_tersedia']?>)</option><?php endwhile;?></select></div>
<div class="row g-2"><div class="col-6"><label class="form-label fw-600">Tgl Pinjam</label><input type="date" name="tanggal_pinjam" class="form-control" value="<?=date('Y-m-d')?>" required></div><div class="col-6"><label class="form-label fw-600">Tgl Kembali</label><input type="date" name="tanggal_kembali_rencana" class="form-control" value="<?=date('Y-m-d',strtotime('+7 days'))?>" required></div></div>
<div class="mt-3"><label class="form-label fw-600">Catatan</label><textarea name="catatan" class="form-control" rows="2" placeholder="Opsional"></textarea></div>
</div><div class="modal-footer border-0"><button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-gold"><i class="bi bi-check"></i>Simpan</button></div></form>
</div></div></div>
<div class="modal fade" id="modalKembali" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden">
<div class="modal-header bg-success text-white border-0"><h6 class="modal-title fw-600"><i class="bi bi-arrow-return-left me-2"></i>Konfirmasi Pengembalian</h6><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<form action="proses_kembali.php" method="POST"><input type="hidden" name="id_pinjam" id="kembali_id">
<div class="modal-body p-4"><p class="mb-3"><b id="kembali_info"></b></p><div class="mb-3"><label class="form-label fw-600">Tanggal Pengembalian</label><input type="date" name="tanggal_kembali_aktual" id="tgl_kembali" class="form-control" value="<?=date('Y-m-d')?>" required></div><div class="alert py-2 mb-0" id="dendaInfo"></div></div>
<div class="modal-footer border-0"><button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success fw-600 px-4"><i class="bi bi-check me-1"></i>Konfirmasi</button></div>
</form></div></div></div>
<?php endif;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if(isAdmin()):?>
function konfKembali(id,nama,judul,rencana){document.getElementById('kembali_id').value=id;document.getElementById('kembali_info').textContent=nama+' — '+judul;const tglEl=document.getElementById('tgl_kembali');tglEl.value=new Date().toISOString().split('T')[0];hitungDenda(rencana,tglEl.value);tglEl.addEventListener('change',()=>hitungDenda(rencana,tglEl.value));new bootstrap.Modal(document.getElementById('modalKembali')).show();}
function hitungDenda(r,a){const s=Math.floor((new Date(a)-new Date(r))/86400000);const el=document.getElementById('dendaInfo');if(s>0){el.className='alert alert-danger py-2 mb-0';el.innerHTML=`⚠ Terlambat <b>${s} hari</b> — Denda: <b>Rp ${(s*<?=DENDA_PER_HARI?>).toLocaleString('id')}</b>`;}else{el.className='alert alert-success py-2 mb-0';el.innerHTML='✅ Tepat waktu — Tidak ada denda';}}
<?php endif;?>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('sbOverlay').classList.toggle('show');}
</script></body></html>
