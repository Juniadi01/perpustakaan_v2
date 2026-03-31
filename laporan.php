<?php
require_once 'koneksi.php'; require_once 'auth.php'; cekAdmin();

$bulan = $_GET['bulan'] ?? date('Y-m');
$tgl_awal  = $bulan . '-01';
$tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

// Stats umum
$totalBuku  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM buku"))['n'];
$totalEksem = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT SUM(jumlah_buku) n FROM buku"))['n']??0;
$totalUser  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM users WHERE role='pembaca'"))['n'];

// Rekap bulan
$qB=$koneksi->prepare("SELECT COUNT(*) n, COALESCE(SUM(denda),0) d FROM peminjaman WHERE tanggal_pinjam BETWEEN ? AND ?");
$qB->bind_param('ss',$tgl_awal,$tgl_akhir);$qB->execute();$rB=$qB->get_result()->fetch_assoc();$qB->close();
$qK=$koneksi->prepare("SELECT COUNT(*) n FROM peminjaman WHERE status='dikembalikan' AND tanggal_kembali_aktual BETWEEN ? AND ?");
$qK->bind_param('ss',$tgl_awal,$tgl_akhir);$qK->execute();$kembali_bln=$qK->get_result()->fetch_assoc()['n'];$qK->close();

// Detail transaksi
$detailPinjam=mysqli_query($koneksi,"SELECT p.*,u.nama,b.judul_buku,b.kode_buku FROM peminjaman p JOIN users u ON p.id_user=u.id_user JOIN buku b ON p.id_buku=b.id_buku WHERE p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' ORDER BY p.tanggal_pinjam DESC");

// Buku populer bulan ini
$bukuPopuler=mysqli_query($koneksi,"SELECT b.judul_buku,b.penulis,b.kategori,COUNT(p.id_pinjam) n FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' GROUP BY b.id_buku ORDER BY n DESC LIMIT 5");

// Peminjam teraktif
$peminjamAktif=mysqli_query($koneksi,"SELECT u.nama,u.username,COUNT(p.id_pinjam) n,COALESCE(SUM(p.denda),0) d FROM users u LEFT JOIN peminjaman p ON u.id_user=p.id_user AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' WHERE u.role='pembaca' GROUP BY u.id_user ORDER BY n DESC LIMIT 5");

// Chart 6 bulan
$chart6=[];
for($i=5;$i>=0;$i--){$dt=date('Y-m',strtotime("-$i months"));$al=$dt.'-01';$ak=date('Y-m-t',strtotime($al));$n=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE tanggal_pinjam BETWEEN '$al' AND '$ak'"))['n'];$chart6[]=['label'=>date('M Y',strtotime($al)),'val'=>(int)$n];}

// Chart kategori
$qKat=mysqli_query($koneksi,"SELECT b.kategori,COUNT(p.id_pinjam) n FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' WHERE b.kategori!='' GROUP BY b.kategori ORDER BY n DESC LIMIT 6");
$katL=[];$katD=[];while($rk=mysqli_fetch_assoc($qKat)){$katL[]=$rk['kategori'];$katD[]=(int)$rk['n'];}

// Dropdown bulan
$bulanList=[];for($i=11;$i>=0;$i--){$dt=date('Y-m',strtotime("-$i months"));$bulanList[$dt]=date('F Y',strtotime($dt.'-01'));}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Laporan – Perpustakaan</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<?php include 'sidebar.php';?>
<style>
@media print{.sidebar,.topbar,.no-print,nav{display:none!important}.main-wrap{margin-left:0!important}.ccard{box-shadow:none!important;border:1px solid #ddd!important}body{background:#fff!important}.page-content{padding:0!important}}
.print-header{display:none}
@media print{.print-header{display:block!important;text-align:center;padding:16px 0 24px;border-bottom:2px solid var(--navy);margin-bottom:20px}}
</style>
</head><body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div><div class="tb-title"><i class="bi bi-file-earmark-bar-graph-fill me-2" style="color:var(--gold)"></i>Laporan & Rekap</div>
        <nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Laporan</li></ol></nav></div>
    </div>
    <div class="d-flex gap-2 align-items-center no-print">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="bulan" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                <?php foreach($bulanList as $val=>$lbl):?><option value="<?=$val?>" <?=$bulan===$val?'selected':''?>><?=$lbl?></option><?php endforeach;?>
            </select>
        </form>
        <button onclick="window.print()" class="btn-outline-navy btn-sm"><i class="bi bi-printer-fill me-1"></i>Cetak</button>
    </div>
</div>

<div class="page-content">
<!-- Print Header -->
<div class="print-header"><h4 class="fw-700 mb-1">📚 Perpustakaan Digital</h4><h5>Laporan Peminjaman Buku</h5><p class="text-muted mb-0">Periode: <?=date('F Y',strtotime($tgl_awal))?> &nbsp;|&nbsp; Dicetak: <?=date('d F Y, H:i')?></p></div>

<!-- Stats bulan ini -->
<div class="d-flex align-items-center justify-content-between mb-3 no-print">
    <h6 class="fw-700 mb-0" style="color:var(--navy)"><i class="bi bi-calendar-month me-2"></i>Rekap: <?=date('F Y',strtotime($tgl_awal))?></h6>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#e3f0ff;color:#1a3c5e"><i class="bi bi-arrow-left-right"></i></div><div><div class="s-val"><?=$rB['n']?></div><div class="s-lbl">Total Pinjaman</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#d1fae5;color:#059669"><i class="bi bi-check-circle-fill"></i></div><div><div class="s-val"><?=$kembali_bln?></div><div class="s-lbl">Dikembalikan</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-cash-coin"></i></div><div><div class="s-val" style="font-size:1.1rem">Rp <?=number_format($rB['d'],0,',','.')?></div><div class="s-lbl">Total Denda</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card-stat"><div class="stat-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-people-fill"></i></div><div><div class="s-val"><?=$totalUser?></div><div class="s-lbl">Total Pembaca</div></div></div></div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4 no-print">
    <div class="col-lg-8"><div class="ccard"><div class="ccard-head"><h6><i class="bi bi-bar-chart" style="color:var(--gold)"></i>Tren Peminjaman 6 Bulan</h6></div><div class="ccard-body"><canvas id="chartTren" height="100"></canvas></div></div></div>
    <div class="col-lg-4"><div class="ccard"><div class="ccard-head"><h6><i class="bi bi-pie-chart" style="color:var(--gold)"></i>Per Kategori</h6></div><div class="ccard-body"><canvas id="chartKat" height="200"></canvas></div></div></div>
</div>

<!-- Buku Populer & Peminjam Aktif -->
<div class="row g-4 mb-4">
    <div class="col-md-6"><div class="ccard h-100"><div class="ccard-head"><h6><i class="bi bi-trophy-fill" style="color:var(--gold)"></i>Buku Terbanyak Dipinjam</h6></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th class="text-center">Pinjam</th></tr></thead><tbody>
    <?php $r=1;while($row=mysqli_fetch_assoc($bukuPopuler)):?><tr><td><b style="color:#9ca3af"><?=$r++?></b></td><td><div class="fw-600 small"><?=htmlspecialchars($row['judul_buku'])?></div><div class="text-muted" style="font-size:.75rem"><?=htmlspecialchars($row['penulis'])?></div></td><td><span class="tag tag-blue"><?=htmlspecialchars($row['kategori'])?></span></td><td class="text-center"><span class="tag tag-yellow"><?=$row['n']?>x</span></td></tr><?php endwhile;?>
    </tbody></table></div></div></div>
    <div class="col-md-6"><div class="ccard h-100"><div class="ccard-head"><h6><i class="bi bi-person-check-fill" style="color:var(--gold)"></i>Peminjam Teraktif</h6></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>#</th><th>Nama</th><th class="text-center">Pinjam</th><th>Denda</th></tr></thead><tbody>
    <?php $r=1;while($row=mysqli_fetch_assoc($peminjamAktif)):?><tr><td><b style="color:#9ca3af"><?=$r++?></b></td><td><div class="fw-600 small"><?=htmlspecialchars($row['nama'])?></div><div class="text-muted" style="font-size:.74rem">@<?=$row['username']?></div></td><td class="text-center"><span class="tag tag-green"><?=$row['n']?>x</span></td><td><?=$row['d']>0?'<span class="tag tag-red small">Rp '.number_format($row['d'],0,',','.').'</span>':'<span class="text-muted small">—</span>'?></td></tr><?php endwhile;?>
    </tbody></table></div></div></div>
</div>

<!-- Detail Transaksi -->
<div class="ccard">
    <div class="ccard-head"><h6><i class="bi bi-table" style="color:var(--gold)"></i>Detail Transaksi — <?=date('F Y',strtotime($tgl_awal))?></h6><span class="text-muted small"><?=mysqli_num_rows($detailPinjam)?> transaksi</span></div>
    <div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>No</th><th>Peminjam</th><th>Judul Buku</th><th>Kode</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Aktual</th><th>Denda</th><th>Status</th></tr></thead>
    <tbody>
    <?php $no=1;$cnt=0;while($row=mysqli_fetch_assoc($detailPinjam)):$cnt++;?><tr>
    <td class="text-muted small"><?=$no++?></td><td class="small"><?=htmlspecialchars($row['nama'])?></td>
    <td class="fw-600 small"><?=htmlspecialchars($row['judul_buku'])?></td>
    <td><code class="small"><?=$row['kode_buku']?></code></td>
    <td class="small"><?=date('d/m/Y',strtotime($row['tanggal_pinjam']))?></td>
    <td class="small"><?=date('d/m/Y',strtotime($row['tanggal_kembali_rencana']))?></td>
    <td class="small"><?=$row['tanggal_kembali_aktual']?date('d/m/Y',strtotime($row['tanggal_kembali_aktual'])):'—'?></td>
    <td class="small"><?=$row['denda']>0?'Rp '.number_format($row['denda'],0,',','.'):'—'?></td>
    <td><?php if($row['status']==='dipinjam')echo'<span class="tag tag-yellow">Dipinjam</span>';elseif($row['status']==='dikembalikan')echo'<span class="tag tag-green">Kembali</span>';else echo'<span class="tag tag-red">Terlambat</span>';?></td>
    </tr><?php endwhile;?>
    <?php if($cnt===0):?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini</td></tr><?php endif;?>
    </tbody>
    <?php if($cnt>0):?><tfoot><tr style="background:#f8fafc;font-weight:700"><td colspan="7" class="text-end">Total Denda:</td><td colspan="2" style="color:#dc2626">Rp <?=number_format($rB['d'],0,',','.')?></td></tr></tfoot><?php endif;?>
    </table></div>
</div>

</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'DM Sans', sans-serif";
new Chart(document.getElementById('chartTren'),{type:'bar',data:{labels:<?=json_encode(array_column($chart6,'label'))?>,datasets:[{label:'Peminjaman',data:<?=json_encode(array_column($chart6,'val'))?>,backgroundColor:(ctx)=>ctx.dataIndex===<?=count($chart6)-1?>?'#c9892a':'rgba(13,27,42,0.75)',borderRadius:8,borderSkipped:false}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1,color:'#9ca3af'},grid:{color:'#f3f4f6'}},x:{ticks:{color:'#9ca3af'},grid:{display:false}}}}});
new Chart(document.getElementById('chartKat'),{type:'doughnut',data:{labels:<?=json_encode($katL?:['Belum ada'])?>,datasets:[{data:<?=json_encode($katD?:[1])?>,backgroundColor:['#0d1b2a','#1a3c5e','#c9892a','#15803d','#be123c','#6d28d9'],borderWidth:0,hoverOffset:6}]},options:{plugins:{legend:{position:'bottom',labels:{font:{size:11},padding:12}}},cutout:'68%'}});
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('show');document.getElementById('sbOverlay').classList.toggle('show');}
</script>
</body></html>
