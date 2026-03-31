<?php
require_once 'koneksi.php'; require_once 'auth.php'; cekLogin();
if($_SERVER['REQUEST_METHOD']==='POST'){
    $lama=$_POST['password_lama']??'';$baru=$_POST['password_baru']??'';$ulang=$_POST['password_ulang']??'';
    $stmt=$koneksi->prepare("SELECT password FROM users WHERE id_user=?");$stmt->bind_param('i',$_SESSION['id_user']);$stmt->execute();$u=$stmt->get_result()->fetch_assoc();$stmt->close();
    if(!password_verify($lama,$u['password']))setNotif('Password lama salah.','danger');
    elseif(strlen($baru)<6)setNotif('Password baru minimal 6 karakter.','danger');
    elseif($baru!==$ulang)setNotif('Konfirmasi tidak cocok.','danger');
    else{$hash=password_hash($baru,PASSWORD_DEFAULT);$upd=$koneksi->prepare("UPDATE users SET password=? WHERE id_user=?");$upd->bind_param('si',$hash,$_SESSION['id_user']);$upd->execute()?setNotif('Password berhasil diubah!','success'):setNotif('Gagal mengubah password.','danger');$upd->close();}
    header('Location: ganti_password.php');exit;
}
$notif=getNotif();
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Ganti Password – Perpustakaan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<?php include 'sidebar.php';?>
</head><body>
<div class="topbar"><div class="d-flex align-items-center gap-3"><button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button><div><div class="tb-title">Ganti Password</div><nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Ganti Password</li></ol></nav></div></div></div>
<div class="page-content" style="max-width:480px">
<?php if($notif['msg']):?><div class="alert alert-<?=$notif['status']==='success'?'success':'danger'?> alert-dismissible fade show d-flex gap-2 mb-4"><i class="bi bi-<?=$notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill'?>"></i><?=htmlspecialchars($notif['msg'])?><button class="btn-close ms-auto" data-bs-dismiss="alert"></button></div><?php endif;?>
<div class="ccard"><div class="ccard-head" style="background:linear-gradient(135deg,var(--navy),#1a3c5e);color:#fff"><h6 style="color:#fff"><i class="bi bi-key-fill" style="color:var(--gold2)"></i>Ubah Password Akun</h6></div>
<div class="ccard-body">
<form method="POST" id="frmPass">
<div class="mb-3"><label class="form-label">Password Lama</label><div class="input-group"><input type="password" name="password_lama" id="p1" class="form-control" required placeholder="Password saat ini"><button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p1','e1')"><i class="bi bi-eye" id="e1"></i></button></div></div>
<div class="mb-3"><label class="form-label">Password Baru</label><div class="input-group"><input type="password" name="password_baru" id="p2" class="form-control" required minlength="6" placeholder="Min. 6 karakter" oninput="cekStr(this.value);cekMatch()"><button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p2','e2')"><i class="bi bi-eye" id="e2"></i></button></div><div style="height:4px;background:#e9ecef;border-radius:2px;margin-top:6px"><div id="sFill" style="height:100%;border-radius:2px;transition:.3s;width:0"></div></div><div id="sTxt" style="font-size:.73rem;margin-top:3px"></div></div>
<div class="mb-4"><label class="form-label">Konfirmasi Password</label><div class="input-group"><input type="password" name="password_ulang" id="p3" class="form-control" required placeholder="Ulangi password baru" oninput="cekMatch()"><button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p3','e3')"><i class="bi bi-eye" id="e3"></i></button></div><div id="matchInfo" style="font-size:.73rem;margin-top:3px"></div></div>
<button type="submit" class="btn-navy w-100"><i class="bi bi-shield-check me-1"></i>Ubah Password</button>
</form></div></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd(id,ico){const el=document.getElementById(id),ic=document.getElementById(ico);el.type=el.type==='password'?'text':'password';ic.className=el.type==='password'?'bi bi-eye':'bi bi-eye-slash';}
function cekStr(v){let s=0;if(v.length>=6)s++;if(v.length>=10)s++;if(/[A-Z]/.test(v)&&/[a-z]/.test(v))s++;if(/[0-9]/.test(v))s++;if(/[^A-Za-z0-9]/.test(v))s++;const l=[{w:'20%',c:'#ef4444',t:'Sangat Lemah'},{w:'40%',c:'#f97316',t:'Lemah'},{w:'60%',c:'#eab308',t:'Cukup'},{w:'80%',c:'#22c55e',t:'Kuat'},{w:'100%',c:'#16a34a',t:'Sangat Kuat'}];const lv=l[s-1]||l[0];const f=document.getElementById('sFill'),t=document.getElementById('sTxt');f.style.width=v?lv.w:'0';f.style.background=lv.c;t.textContent=v?lv.t:'';t.style.color=lv.c;}
function cekMatch(){const p=document.getElementById('p2').value,k=document.getElementById('p3').value,el=document.getElementById('matchInfo');if(!k){el.textContent='';return;}el.innerHTML=p===k?'<span style="color:#22c55e">✅ Cocok</span>':'<span style="color:#ef4444">❌ Tidak cocok</span>';}
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('sbOverlay').classList.toggle('show');}
</script></body></html>
