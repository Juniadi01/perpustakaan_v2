<?php
require_once 'koneksi.php'; require_once 'auth.php'; cekLogin();
$id=(int)($_GET['id']??0); if(!$id){header('Location: index.php');exit;}
$stmt=$koneksi->prepare('SELECT * FROM buku WHERE id_buku=?');
$stmt->bind_param('i',$id);$stmt->execute();$buku=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$buku){header('Location: index.php');exit;}
$cekPinjam=$koneksi->prepare('SELECT id_pinjam FROM peminjaman WHERE id_user=? AND id_buku=? AND status IN ("dipinjam","terlambat") LIMIT 1');
$cekPinjam->bind_param('ii',$_SESSION['id_user'],$id);$cekPinjam->execute();$cekPinjam->store_result();$sdpinjam=($cekPinjam->num_rows>0);$cekPinjam->close();
$qP=$koneksi->prepare('SELECT p.*,u.nama FROM peminjaman p JOIN users u ON p.id_user=u.id_user WHERE p.id_buku=? ORDER BY p.created_at DESC LIMIT '.(isAdmin()?10:5));
$qP->bind_param('i',$id);$qP->execute();$rP=$qP->get_result();
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?=htmlspecialchars($buku['judul_buku'])?> - Perpustakaan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<?php include 'sidebar.php';?>
<style>.info-row{padding:10px 0;border-bottom:1px solid #f0f2f5;display:flex;gap:12px}.info-row:last-child{border-bottom:none}.info-lbl{font-size:.78rem;font-weight:700;text-transform:uppercase;color:#9ca3af;min-width:120px}.info-val{font-size:.9rem;color:var(--text)}</style>
</head><body>
<div class="topbar"><div class="d-flex align-items-center gap-3"><button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button><div><div class="tb-title">Detail Buku</div><nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item"><a href="index.php">Katalog</a></li><li class="breadcrumb-item active">Detail</li></ol></nav></div></div><div class="d-flex gap-2"><?php if(isAdmin()):?><a href="edit.php?id=<?=$buku['id_buku']?>" class="btn-navy"><i class="bi bi-pencil-fill"></i>Edit</a><?php endif;?><a href="index.php" class="btn-outline-navy"><i class="bi bi-arrow-left"></i>Kembali</a></div></div>
<div class="page-content"><div class="row g-4">
<div class="col-md-4"><div class="ccard text-center p-4">
<?php $fp='uploads/'.$buku['foto_sampul'];if(!empty($buku['foto_sampul'])&&file_exists($fp)):?><img src="<?=$fp?>" style="max-height:280px;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,.2);margin-bottom:16px" class="img-fluid"><?php else:?><div style="height:200px;background:#f1f5f9;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:16px"><i class="bi bi-book" style="font-size:4rem;color:#cbd5e1"></i></div><?php endif;?>
<h5 class="fw-700" style="color:var(--navy);font-family:Playfair Display,serif"><?=htmlspecialchars($buku['judul_buku'])?></h5>
<p class="text-muted"><?=htmlspecialchars($buku['penulis'])?></p>
<span class="tag tag-blue"><?=htmlspecialchars($buku['kategori'])?></span>
<div class="mt-3 p-3 rounded-3" style="background:#f8fafc"><div class="d-flex justify-content-between mb-1"><span class="text-muted small">Total Eksemplar</span><b><?=$buku['jumlah_buku']?></b></div><div class="d-flex justify-content-between"><span class="text-muted small">Stok</span><?php $stok=(int)$buku['stok_tersedia'];$col=$stok>2?'#15803d':($stok>0?'#b45309':'#be123c');?><b style="color:<?=$col?>"><?=$stok?> buku</b></div></div>
<?php if(!isAdmin()):if($sdpinjam):?><div class="alert alert-warning small mt-3 mb-0">Kamu sedang meminjam buku ini.</div><?php elseif($stok>0):?><a href="#" class="btn-gold w-100 mt-3 d-flex justify-content-center" data-bs-toggle="modal" data-bs-target="#modalPinjam"><i class="bi bi-bookmark-plus-fill me-1"></i>Ajukan Pinjam</a><?php else:?><div class="btn btn-secondary w-100 mt-3" style="border-radius:10px">Stok Habis</div><?php endif;else:?><div class="d-grid gap-2 mt-3"><a href="edit.php?id=<?=$buku['id_buku']?>" class="btn-navy d-flex justify-content-center"><i class="bi bi-pencil me-1"></i>Edit Buku</a></div><?php endif;?>
</div></div>
<div class="col-md-8">
<div class="ccard mb-4"><div class="ccard-head"><h6><i class="bi bi-info-circle" style="color:var(--gold)"></i>Informasi Buku</h6></div><div class="ccard-body">
<div class="info-row"><div class="info-lbl">Kode Buku</div><div class="info-val"><code><?=htmlspecialchars($buku['kode_buku'])?></code></div></div>
<div class="info-row"><div class="info-lbl">Penerbit</div><div class="info-val"><?=htmlspecialchars($buku['penerbit']?:'-')?></div></div>
<div class="info-row"><div class="info-lbl">Tahun Terbit</div><div class="info-val"><?=$buku['tahun_terbit']?:'-'?></div></div>
<div class="info-row"><div class="info-lbl">Tgl Masuk</div><div class="info-val"><?=$buku['tanggal_masuk']?date('d F Y',strtotime($buku['tanggal_masuk'])):'-'?></div></div>
<div class="info-row"><div class="info-lbl">Deskripsi</div><div class="info-val" style="line-height:1.7"><?=nl2br(htmlspecialchars($buku['deskripsi']?:'Tidak ada deskripsi.'))?></div></div>
</div></div>
<div class="ccard"><div class="ccard-head"><h6><i class="bi bi-clock-history" style="color:var(--gold)"></i>Riwayat Peminjaman</h6></div>
<div class="table-responsive"><table class="table mb-0"><thead><tr><th>Peminjam</th><th>Tgl Pinjam</th><th>Kembali</th><th>Status</th></tr></thead><tbody>
<?php $cnt=0;while($rp=$rP->fetch_assoc()):$cnt++;?><tr><td><?=htmlspecialchars($rp['nama'])?></td><td class="small"><?=date('d/m/Y',strtotime($rp['tanggal_pinjam']))?></td><td class="small"><?=$rp['tanggal_kembali_aktual']?date('d/m/Y',strtotime($rp['tanggal_kembali_aktual'])):'<span class="text-muted">Belum</span>'?></td><td><?php if($rp['status']==='dipinjam')echo'<span class="tag tag-yellow">Dipinjam</span>';elseif($rp['status']==='dikembalikan')echo'<span class="tag tag-green">Kembali</span>';else echo'<span class="tag tag-red">Terlambat</span>';?></td></tr><?php endwhile;if($cnt===0):?><tr><td colspan="4" class="text-center text-muted py-3 small">Belum pernah dipinjam</td></tr><?php endif;?>
</tbody></table></div></div>
</div></div></div></div>
<?php if(!isAdmin()&&!$sdpinjam&&(int)$buku['stok_tersedia']>0):?>
<div class="modal fade" id="modalPinjam" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden"><div class="modal-header" style="background:var(--navy);color:#fff;border:none"><h6 class="modal-title"><i class="bi bi-bookmark-plus me-2"></i>Ajukan Peminjaman</h6><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<form action="proses_pinjam.php" method="POST"><input type="hidden" name="id_buku" value="<?=$buku['id_buku']?>"><input type="hidden" name="id_user" value="<?=$_SESSION['id_user']?>">
<div class="modal-body p-4"><div class="row g-2"><div class="col-6"><label class="form-label fw-600">Tgl Pinjam</label><input type="date" name="tanggal_pinjam" class="form-control" value="<?=date('Y-m-d')?>" required></div><div class="col-6"><label class="form-label fw-600">Tgl Kembali</label><input type="date" name="tanggal_kembali_rencana" class="form-control" value="<?=date('Y-m-d',strtotime('+7 days'))?>" required></div></div><div class="mt-3"><label class="form-label fw-600">Catatan</label><textarea name="catatan" class="form-control" rows="2" placeholder="Opsional"></textarea></div><div class="alert alert-info small py-2 mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Denda: Rp <?=number_format(DENDA_PER_HARI)?>/hari</div></div>
<div class="modal-footer border-0"><button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-gold"><i class="bi bi-send me-1"></i>Ajukan</button></div>
</form></div></div></div><?php endif;?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('sbOverlay').classList.toggle('show');}</script>
</body></html>
