<?php
require_once 'koneksi.php'; require_once 'auth.php'; cekLogin();
mysqli_query($koneksi,"CREATE TABLE IF NOT EXISTS request_buku (id_request INT AUTO_INCREMENT PRIMARY KEY,id_user INT NOT NULL,judul_buku VARCHAR(150) NOT NULL,penulis VARCHAR(150),penerbit VARCHAR(150),alasan TEXT,status ENUM('pending','disetujui','ditolak') DEFAULT 'pending',catatan_admin TEXT,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$notif=getNotif();
if(isAdmin()&&$_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['aksi_admin'])){
    $id_req=(int)$_POST['id_request'];$status=in_array($_POST['aksi_admin'],['disetujui','ditolak'])?$_POST['aksi_admin']:'pending';$catatan=trim($_POST['catatan_admin']??'');
    $stmt=$koneksi->prepare("UPDATE request_buku SET status=?,catatan_admin=? WHERE id_request=?");$stmt->bind_param('ssi',$status,$catatan,$id_req);$stmt->execute()?setNotif("Request berhasil di-$status.",'success'):setNotif('Gagal.','danger');$stmt->close();
    header('Location: request_buku.php');exit;
}
if(!isAdmin()&&$_SERVER['REQUEST_METHOD']==='POST'){
    $judul=trim($_POST['judul_buku']??'');$penulis=trim($_POST['penulis']??'');$penerbit=trim($_POST['penerbit']??'');$alasan=trim($_POST['alasan']??'');
    if(empty($judul)){setNotif('Judul wajib diisi.','danger');header('Location: request_buku.php');exit;}
    $stmt=$koneksi->prepare("INSERT INTO request_buku (id_user,judul_buku,penulis,penerbit,alasan) VALUES (?,?,?,?,?)");$stmt->bind_param('issss',$_SESSION['id_user'],$judul,$penulis,$penerbit,$alasan);
    $stmt->execute()?setNotif("Request \"$judul\" berhasil dikirim!",'success'):setNotif('Gagal.','danger');$stmt->close();
    header('Location: request_buku.php');exit;
}
$filter=$_GET['status']??'';
if(isAdmin()){$wh=$filter?"WHERE r.status='$filter'":'';$requests=mysqli_query($koneksi,"SELECT r.*,u.nama,u.username FROM request_buku r JOIN users u ON r.id_user=u.id_user $wh ORDER BY r.created_at DESC");}
else{$requests=mysqli_query($koneksi,"SELECT * FROM request_buku WHERE id_user={$_SESSION['id_user']} ORDER BY created_at DESC");}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Request Buku – Perpustakaan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<?php include 'sidebar.php';?>
</head><body>
<div class="topbar"><div class="d-flex align-items-center gap-3"><button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button><div><div class="tb-title"><i class="bi bi-envelope-paper-fill me-2" style="color:var(--gold)"></i><?=isAdmin()?'Kelola Request':'Request Buku Baru'?></div><nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Request Buku</li></ol></nav></div></div>
<?php if(!isAdmin()):?><button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalReq"><i class="bi bi-plus-circle-fill"></i>Ajukan Request</button><?php endif;?>
</div>
<div class="page-content">
<?php if($notif['msg']):?><div class="alert alert-<?=$notif['status']==='success'?'success':'danger'?> alert-dismissible fade show d-flex gap-2 mb-4"><i class="bi bi-<?=$notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill'?>"></i><?=htmlspecialchars($notif['msg'])?><button class="btn-close ms-auto" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if(!isAdmin()):?><div class="ccard mb-4" style="background:linear-gradient(135deg,var(--navy),#1a3c5e);color:#fff"><div class="ccard-body"><div class="d-flex align-items-center gap-3 flex-wrap"><i class="bi bi-lightbulb-fill" style="font-size:2rem;color:#fbbf24"></i><div><div class="fw-700 fs-5">Tidak menemukan buku yang dicari?</div><div style="opacity:.85;font-size:.9rem">Ajukan request ke admin dan kami akan menambahkannya!</div></div><button class="btn-gold ms-auto" data-bs-toggle="modal" data-bs-target="#modalReq">Request Sekarang</button></div></div></div><?php endif;?>
<?php if(isAdmin()):?><div class="ccard mb-4"><div class="ccard-body py-2"><div class="d-flex gap-2 flex-wrap"><?php foreach([''=> 'Semua','pending'=>'Pending','disetujui'=>'Disetujui','ditolak'=>'Ditolak'] as $val=>$lbl):?><a href="request_buku.php<?=$val?"?status=$val":''?>" class="btn <?=$filter===$val?'btn-primary-custom':'btn-outline-secondary'?> btn-sm"><?=$lbl?></a><?php endforeach;?></div></div></div><?php endif;?>
<div class="ccard"><div class="ccard-head"><h6><i class="bi bi-list-ul" style="color:var(--gold)"></i><?=isAdmin()?'Request Masuk':'Riwayat Request'?></h6><span class="text-muted small"><?=mysqli_num_rows($requests)?> request</span></div>
<div class="table-responsive"><table class="table table-hover mb-0">
<thead><tr><th>No</th><?php if(isAdmin()):?><th>Pengaju</th><?php endif;?><th>Judul</th><th>Penulis</th><th>Alasan</th><th>Tanggal</th><th>Status</th><?php if(isAdmin()):?><th class="text-center">Aksi</th><?php endif;?></tr></thead>
<tbody>
<?php $no=1;$cnt=0;while($row=mysqli_fetch_assoc($requests)):$cnt++;?><tr>
<td class="text-muted small"><?=$no++?></td>
<?php if(isAdmin()):?><td><div class="fw-600 small"><?=htmlspecialchars($row['nama'])?></div><div class="text-muted" style="font-size:.72rem">@<?=$row['username']?></div></td><?php endif;?>
<td><div class="fw-600"><?=htmlspecialchars($row['judul_buku'])?></div><?php if($row['penerbit']):?><div class="text-muted small"><?=htmlspecialchars($row['penerbit'])?></div><?php endif;?></td>
<td class="small"><?=htmlspecialchars($row['penulis']?:'—')?></td>
<td><span class="text-muted small" style="max-width:180px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=$row['alasan']?htmlspecialchars($row['alasan']):'—'?></span></td>
<td class="text-muted small"><?=date('d/m/Y',strtotime($row['created_at']))?></td>
<td><?php if($row['status']==='pending')echo'<span class="tag tag-yellow">⏳ Pending</span>';elseif($row['status']==='disetujui')echo'<span class="tag tag-green">✅ Disetujui</span>';else echo'<span class="tag tag-red">❌ Ditolak</span>';?><?php if(!isAdmin()&&$row['catatan_admin']):?><div class="text-muted small mt-1"><?=htmlspecialchars($row['catatan_admin'])?></div><?php endif;?></td>
<?php if(isAdmin()):?><td class="text-center"><?php if($row['status']==='pending'):?><div class="d-flex gap-1 justify-content-center"><button onclick="prosesReq(<?=$row['id_request']?>,'<?=htmlspecialchars(addslashes($row['judul_buku']))?>','disetujui')" class="btn-icon btn-icon-success" title="Setujui"><i class="bi bi-check-lg"></i></button><button onclick="prosesReq(<?=$row['id_request']?>,'<?=htmlspecialchars(addslashes($row['judul_buku']))?>','ditolak')" class="btn-icon btn-icon-delete" title="Tolak"><i class="bi bi-x-lg"></i></button></div><?php else:?><span class="text-muted small">Selesai</span><?php endif;?></td><?php endif;?>
</tr><?php endwhile;if($cnt===0):?><tr><td colspan="8" class="text-center py-5 text-muted"><i class="bi bi-inbox d-block" style="font-size:3rem;opacity:.3"></i><div class="mt-2"><?=isAdmin()?'Belum ada request':'Belum ada request yang diajukan'?></div></td></tr><?php endif;?>
</tbody></table></div></div></div></div>

<?php if(!isAdmin()):?>
<div class="modal fade" id="modalReq" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden"><div class="modal-header" style="background:var(--navy);color:#fff;border:none"><h6 class="modal-title"><i class="bi bi-envelope-plus me-2"></i>Ajukan Request Buku</h6><button class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<form method="POST"><div class="modal-body p-4"><div class="mb-3"><label class="form-label fw-600">Judul Buku <span style="color:red">*</span></label><input type="text" name="judul_buku" class="form-control" required maxlength="150" placeholder="Judul yang diinginkan"></div><div class="row g-2"><div class="col-6"><label class="form-label fw-600">Penulis</label><input type="text" name="penulis" class="form-control" maxlength="150" placeholder="Nama penulis"></div><div class="col-6"><label class="form-label fw-600">Penerbit</label><input type="text" name="penerbit" class="form-control" maxlength="150" placeholder="Nama penerbit"></div></div><div class="mt-3"><label class="form-label fw-600">Alasan</label><textarea name="alasan" class="form-control" rows="3" placeholder="Mengapa butuh buku ini?"></textarea></div></div>
<div class="modal-footer border-0"><button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn-gold"><i class="bi bi-send-fill me-1"></i>Kirim</button></div></form></div></div></div>
<?php endif;?>

<?php if(isAdmin()):?>
<div class="modal fade" id="modalProses" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden"><div class="modal-header" id="mPH"><h6 class="modal-title fw-600" id="mPT"></h6><button class="btn-close" id="mPC" data-bs-dismiss="modal"></button></div>
<form method="POST"><input type="hidden" name="id_request" id="pId"><input type="hidden" name="aksi_admin" id="pAksi"><div class="modal-body p-4"><p>Buku: <b id="pJudul"></b></p><div class="mb-3"><label class="form-label fw-600">Catatan (opsional)</label><textarea name="catatan_admin" class="form-control" rows="3" placeholder="Contoh: Buku sudah diorder..."></textarea></div></div>
<div class="modal-footer border-0"><button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn fw-600 px-4" id="pBtn"></button></div></form></div></div></div>
<?php endif;?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if(isAdmin()):?>
function prosesReq(id,judul,aksi){document.getElementById('pId').value=id;document.getElementById('pAksi').value=aksi;document.getElementById('pJudul').textContent=judul;const ok=aksi==='disetujui';const h=document.getElementById('mPH'),t=document.getElementById('mPT'),b=document.getElementById('pBtn'),c=document.getElementById('mPC');h.className='modal-header '+(ok?'bg-success text-white':'bg-danger text-white')+' border-0';c.className='btn-close btn-close-white';t.textContent=(ok?'✅ Setujui':'❌ Tolak')+' Request';b.className='btn fw-600 px-4 '+(ok?'btn-success':'btn-danger');b.textContent=ok?'Ya, Setujui':'Ya, Tolak';new bootstrap.Modal(document.getElementById('modalProses')).show();}
<?php endif;?>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('sbOverlay').classList.toggle('show');}
</script></body></html>
