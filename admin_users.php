<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();
catatSessionAktif($koneksi);
$notif = getNotif();

$view = $_GET['view'] ?? 'list'; // list | detail
$editId = (int)($_GET['edit'] ?? 0);

// ── Ambil data user untuk detail ────────────────────────────
$detailUser = null;
if ($view === 'detail' && isset($_GET['id'])) {
    $did = (int)$_GET['id'];
    $stmt = $koneksi->prepare(
        "SELECT u.*,
            COUNT(DISTINCT p.id_pinjam) AS total_pinjam,
            SUM(CASE WHEN p.status IN ('dipinjam','terlambat') THEN 1 ELSE 0 END) AS aktif_pinjam,
            COALESCE(SUM(p.denda),0) AS total_denda,
            COUNT(DISTINCT r.id_request) AS total_request
         FROM users u
         LEFT JOIN peminjaman p ON u.id_user=p.id_user
         LEFT JOIN request_buku r ON u.id_user=r.id_user
         WHERE u.id_user=?
         GROUP BY u.id_user");
    $stmt->bind_param('i',$did); $stmt->execute();
    $detailUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ── Daftar semua user ─────────────────────────────────────────
$filterRole = $_GET['role'] ?? '';
$cari       = trim($_GET['cari'] ?? '');
$where      = "WHERE 1=1";
if ($filterRole) $where .= " AND u.role='".mysqli_real_escape_string($koneksi,$filterRole)."'";
if ($cari)        $where .= " AND (u.nama LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%' OR u.username LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%')";

$users = mysqli_query($koneksi,
    "SELECT u.*, COUNT(p.id_pinjam) AS total_pinjam,
        COALESCE(SUM(p.denda),0) AS total_denda
     FROM users u
     LEFT JOIN peminjaman p ON u.id_user=p.id_user
     $where
     GROUP BY u.id_user ORDER BY u.created_at DESC");
$total_users = mysqli_num_rows($users);

// Statistik role
$jmlAdmin   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM users WHERE role='admin'"))['n'];
$jmlPembaca = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM users WHERE role='pembaca'"))['n'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User – Perpustakaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        .avatar-lg{width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid #fff;box-shadow:0 4px 15px rgba(0,0,0,.15)}
        .avatar-lg-placeholder{width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,rgba(201,137,42,.2),rgba(201,137,42,.05));border:3px solid #fff;box-shadow:0 4px 15px rgba(0,0,0,.1);display:flex;align-items:center;justify-content:center;font-size:1.8rem;color:var(--gold)}
        .avatar-sm{width:38px;height:38px;border-radius:50%;object-fit:cover}
        .avatar-sm-ph{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,rgba(201,137,42,.15),rgba(13,27,42,.1));display:flex;align-items:center;justify-content:center;color:var(--gold);font-size:.95rem}
        .role-badge-admin{background:#fee2e2;color:#991b1b;font-size:.72rem;padding:3px 10px;border-radius:20px;font-weight:700}
        .role-badge-pembaca{background:#dbeafe;color:#1e40af;font-size:.72rem;padding:3px 10px;border-radius:20px;font-weight:700}
        .stat-mini{text-align:center;padding:14px 10px;background:#f8fafc;border-radius:12px}
        .stat-mini .v{font-size:1.4rem;font-weight:800;color:var(--navy)}
        .stat-mini .l{font-size:.74rem;color:var(--muted);margin-top:2px}
        .detail-row{padding:12px 0;border-bottom:1px solid #f0f2f5;display:flex;gap:12px}
        .detail-row:last-child{border-bottom:none}
        .detail-lbl{font-size:.78rem;font-weight:700;text-transform:uppercase;color:#9ca3af;min-width:130px}
        .detail-val{font-size:.9rem;color:var(--text)}
    </style>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <div class="tb-title"><i class="bi bi-people-fill me-2" style="color:var(--gold)"></i>Kelola Pengguna</div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Pengguna</li>
            </ol></nav>
        </div>
    </div>
    <button class="btn-gold" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-person-plus-fill"></i>Tambah User
    </button>
</div>

<div class="page-content">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2 mb-4">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Stats row -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#f5f3ff;color:#6d28d9"><i class="bi bi-people-fill"></i></div>
            <div><div class="s-val"><?= $jmlAdmin + $jmlPembaca ?></div><div class="s-lbl">Total Pengguna</div></div>
        </div>
    </div>
    <div class="col-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#fee2e2;color:#991b1b"><i class="bi bi-shield-fill-check"></i></div>
            <div><div class="s-val"><?= $jmlAdmin ?></div><div class="s-lbl">Admin</div></div>
        </div>
    </div>
    <div class="col-4">
        <div class="card-stat">
            <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8"><i class="bi bi-person-fill"></i></div>
            <div><div class="s-val"><?= $jmlPembaca ?></div><div class="s-lbl">Pembaca</div></div>
        </div>
    </div>
</div>

<!-- Filter + Tabel -->
<div class="ccard">
    <div class="ccard-head">
        <h6><i class="bi bi-table" style="color:var(--gold)"></i>Daftar Pengguna
            <span class="tag tag-gray ms-2"><?= $total_users ?> user</span>
        </h6>
    </div>

    <!-- Toolbar -->
    <div class="px-4 py-3 border-bottom" style="background:#fafbfc">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <div style="position:relative;max-width:260px;flex:1">
                <i class="bi bi-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#9ca3af"></i>
                <input type="text" name="cari" class="form-control ps-5" placeholder="Cari nama / username..."
                       value="<?= htmlspecialchars($cari) ?>" style="border-radius:10px">
            </div>
            <select name="role" class="form-select" style="width:auto;border-radius:10px">
                <option value="">Semua Role</option>
                <option value="admin"   <?= $filterRole==='admin'   ?'selected':'' ?>>Admin</option>
                <option value="pembaca" <?= $filterRole==='pembaca' ?'selected':'' ?>>Pembaca</option>
            </select>
            <button type="submit" class="btn-navy">Filter</button>
            <?php if ($cari||$filterRole): ?>
            <a href="admin_users.php" class="btn-outline-navy">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>No</th><th>Foto</th><th>Nama & Username</th><th>Email</th><th>Role</th>
                <th class="text-center">Pinjaman</th><th class="text-center">Denda</th>
                <th>Bergabung</th><th class="text-center">Aksi</th></tr>
            </thead>
            <tbody>
            <?php $no=1; while ($u=mysqli_fetch_assoc($users)):
                $fp='uploads/profil/'.$u['foto_profil'];
                $isMe=($u['id_user']==$_SESSION['id_user']);
            ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td>
                    <?php if (!empty($u['foto_profil'])&&file_exists($fp)): ?>
                    <img src="<?= $fp ?>" class="avatar-sm">
                    <?php else: ?>
                    <div class="avatar-sm-ph"><i class="bi bi-person-fill"></i></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($u['nama']) ?>
                        <?php if ($isMe): ?><span class="tag tag-gold ms-1">Anda</span><?php endif; ?>
                    </div>
                    <div class="text-muted small">@<?= htmlspecialchars($u['username']) ?></div>
                </td>
                <td class="text-muted small"><?= htmlspecialchars($u['email']??'—') ?></td>
                <td>
                    <span class="role-badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span>
                </td>
                <td class="text-center"><span class="tag tag-blue"><?= $u['total_pinjam'] ?>x</span></td>
                <td class="text-center">
                    <?php if ($u['total_denda']>0): ?>
                    <span class="tag tag-red">Rp <?= number_format($u['total_denda'],0,',','.') ?></span>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                </td>
                <td class="text-muted small"><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <a href="admin_users.php?view=detail&id=<?= $u['id_user'] ?>"
                           class="btn-icon btn-icon-view" title="Detail"><i class="bi bi-eye-fill"></i></a>
                        <button onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)"
                                class="btn-icon btn-icon-edit" title="Edit"><i class="bi bi-pencil-fill"></i></button>
                        <?php if (!$isMe): ?>
                        <button onclick="hapusUser(<?= $u['id_user'] ?>,'<?= htmlspecialchars(addslashes($u['nama'])) ?>')"
                                class="btn-icon btn-icon-delete" title="Hapus"><i class="bi bi-trash-fill"></i></button>
                        <?php else: ?>
                        <button class="btn-icon" style="background:#f9fafb;border-color:#e5e7eb;color:#d1d5db;cursor:not-allowed" disabled title="Tidak bisa hapus akun sendiri"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($total_users===0): ?>
            <tr><td colspan="9" class="text-center text-muted py-5">
                <i class="bi bi-people d-block" style="font-size:3rem;opacity:.3"></i>
                <div class="mt-2">Tidak ada pengguna ditemukan</div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── DETAIL USER ── -->
<?php if ($view==='detail' && $detailUser): ?>
<div class="modal fade show d-block" tabindex="-1" style="background:rgba(0,0,0,.5)">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden">
            <div style="background:linear-gradient(135deg,var(--navy),#1a3c5e);padding:28px 32px;position:relative">
                <a href="admin_users.php" class="btn-icon btn-icon-view position-absolute" style="top:20px;right:20px;background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff">
                    <i class="bi bi-x-lg"></i>
                </a>
                <div class="d-flex align-items-center gap-4">
                    <?php $fp2='uploads/profil/'.$detailUser['foto_profil'];
                    if (!empty($detailUser['foto_profil'])&&file_exists($fp2)): ?>
                    <img src="<?= $fp2 ?>" class="avatar-lg">
                    <?php else: ?>
                    <div class="avatar-lg-placeholder"><i class="bi bi-person-fill"></i></div>
                    <?php endif; ?>
                    <div>
                        <h4 class="fw-700 text-white mb-1" style="font-family:'Playfair Display',serif">
                            <?= htmlspecialchars($detailUser['nama']) ?>
                        </h4>
                        <div class="text-white-50 mb-2">@<?= htmlspecialchars($detailUser['username']) ?></div>
                        <span class="role-badge-<?= $detailUser['role'] ?>"><?= ucfirst($detailUser['role']) ?></span>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <!-- Mini stats -->
                <div class="row g-3 mb-4">
                    <div class="col-3"><div class="stat-mini"><div class="v"><?= $detailUser['total_pinjam'] ?></div><div class="l">Total Pinjaman</div></div></div>
                    <div class="col-3"><div class="stat-mini"><div class="v" style="color:var(--gold)"><?= $detailUser['aktif_pinjam'] ?></div><div class="l">Sedang Pinjam</div></div></div>
                    <div class="col-3"><div class="stat-mini"><div class="v" style="color:#dc2626;font-size:1.1rem">Rp <?= number_format($detailUser['total_denda'],0,',','.') ?></div><div class="l">Total Denda</div></div></div>
                    <div class="col-3"><div class="stat-mini"><div class="v"><?= $detailUser['total_request'] ?></div><div class="l">Request Buku</div></div></div>
                </div>

                <!-- Info -->
                <div class="ccard mb-3">
                    <div class="ccard-head"><h6><i class="bi bi-info-circle" style="color:var(--gold)"></i>Informasi Akun</h6></div>
                    <div class="ccard-body">
                        <div class="detail-row"><div class="detail-lbl">ID User</div><div class="detail-val"><code>#<?= $detailUser['id_user'] ?></code></div></div>
                        <div class="detail-row"><div class="detail-lbl">Email</div><div class="detail-val"><?= htmlspecialchars($detailUser['email']??'Belum diisi') ?></div></div>
                        <div class="detail-row"><div class="detail-lbl">Role</div><div class="detail-val"><span class="role-badge-<?= $detailUser['role'] ?>"><?= ucfirst($detailUser['role']) ?></span></div></div>
                        <div class="detail-row"><div class="detail-lbl">Bergabung</div><div class="detail-val"><?= date('d F Y, H:i',strtotime($detailUser['created_at'])) ?></div></div>
                    </div>
                </div>

                <!-- Riwayat pinjaman -->
                <?php $rPinjam=mysqli_query($koneksi,"SELECT p.*,b.judul_buku FROM peminjaman p JOIN buku b ON p.id_buku=b.id_buku WHERE p.id_user={$detailUser['id_user']} ORDER BY p.created_at DESC LIMIT 5"); ?>
                <div class="ccard">
                    <div class="ccard-head"><h6><i class="bi bi-clock-history" style="color:var(--gold)"></i>Riwayat Pinjaman Terakhir</h6></div>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Judul</th><th>Tgl Pinjam</th><th>Kembali</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php $cnt=0; while ($rp=mysqli_fetch_assoc($rPinjam)): $cnt++; ?>
                            <tr>
                                <td class="small fw-600"><?= htmlspecialchars($rp['judul_buku']) ?></td>
                                <td class="small text-muted"><?= date('d/m/Y',strtotime($rp['tanggal_pinjam'])) ?></td>
                                <td class="small text-muted"><?= date('d/m/Y',strtotime($rp['tanggal_kembali_rencana'])) ?></td>
                                <td>
                                    <?php if ($rp['status']==='dipinjam') echo '<span class="tag tag-yellow">Dipinjam</span>';
                                    elseif($rp['status']==='dikembalikan') echo '<span class="tag tag-green">Kembali</span>';
                                    else echo '<span class="tag tag-red">Terlambat</span>'; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php if ($cnt===0): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">Belum ada riwayat pinjaman</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-3">
                    <button onclick="editUser(<?= htmlspecialchars(json_encode($detailUser)) ?>)" class="btn-navy">
                        <i class="bi bi-pencil-fill"></i>Edit User
                    </button>
                    <a href="admin_users.php" class="btn-outline-navy">Tutup</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

</div><!-- /page-content -->
</div><!-- /main-wrap -->

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden">
            <div class="modal-header" style="background:linear-gradient(135deg,var(--navy),#1a3c5e);color:#fff;border:none">
                <h6 class="modal-title fw-700"><i class="bi bi-person-plus-fill me-2"></i>Tambah Pengguna Baru</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap <span style="color:red">*</span></label>
                            <input type="text" name="nama" class="form-control" required maxlength="100" placeholder="Nama lengkap pengguna">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username <span style="color:red">*</span></label>
                            <input type="text" name="username" class="form-control" required maxlength="50" placeholder="Username unik">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="pembaca">Pembaca</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" maxlength="100" placeholder="email@contoh.com">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password <span style="color:red">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-gold"><i class="bi bi-person-plus me-1"></i>Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:18px;overflow:hidden">
            <div class="modal-header" style="background:linear-gradient(135deg,#b45309,#d97706);color:#fff;border:none">
                <h6 class="modal-title fw-700"><i class="bi bi-pencil-square me-2"></i>Edit Pengguna</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_user" id="editId">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap <span style="color:red">*</span></label>
                            <input type="text" name="nama" id="editNama" class="form-control" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username <span style="color:red">*</span></label>
                            <input type="text" name="username" id="editUsername" class="form-control" required maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" id="editRole" class="form-select">
                                <option value="pembaca">Pembaca</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control" maxlength="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password Baru
                                <small class="text-muted fw-normal">(kosongkan jika tidak diubah)</small>
                            </label>
                            <input type="password" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diubah">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-navy"><i class="bi bi-save me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="modalHapus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:18px">
            <div class="modal-header bg-danger text-white border-0">
                <h6 class="modal-title fw-700"><i class="bi bi-person-x-fill me-2"></i>Hapus Pengguna</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_user" id="hapusId">
                <div class="modal-body text-center py-4">
                    <div style="font-size:3rem;margin-bottom:12px">⚠️</div>
                    <p class="fw-600 fs-6 mb-1">Hapus pengguna: <b id="hapusNama"></b>?</p>
                    <p class="text-muted small">Semua data peminjaman terkait juga akan terhapus.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center pb-4">
                    <button type="button" class="btn-outline-navy" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-600 px-4">
                        <i class="bi bi-trash me-1"></i>Hapus Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editUser(u) {
    document.getElementById('editId').value      = u.id_user;
    document.getElementById('editNama').value    = u.nama;
    document.getElementById('editUsername').value= u.username;
    document.getElementById('editEmail').value   = u.email || '';
    document.getElementById('editRole').value    = u.role;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
function hapusUser(id, nama) {
    document.getElementById('hapusId').value  = id;
    document.getElementById('hapusNama').textContent = nama;
    new bootstrap.Modal(document.getElementById('modalHapus')).show();
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sbOverlay').classList.toggle('show');
}
</script>
</body>
</html>
