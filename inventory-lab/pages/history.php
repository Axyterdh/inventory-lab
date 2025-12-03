<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

$user_id = $_SESSION['user_id'];

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : '';
$month_filter = isset($_GET['month']) ? mysqli_real_escape_string($koneksi, $_GET['month']) : date('Y-m');

// Build query
$query = "SELECT p.*, b.nama_barang, b.kode_barang, b.foto, 
                 k.nama_kategori, u.nama_lengkap as admin_name
          FROM peminjaman p
          JOIN barang b ON p.barang_id = b.id
          JOIN kategori k ON b.kategori_id = k.id
          LEFT JOIN users u ON p.admin_id = u.id
          WHERE p.user_id = '$user_id'";

if ($status_filter) {
    $query .= " AND p.status = '$status_filter'";
}

if ($month_filter) {
    $query .= " AND DATE_FORMAT(p.created_at, '%Y-%m') = '$month_filter'";
}

$query .= " ORDER BY p.created_at DESC";
$result = mysqli_query($koneksi, $query);

// Get statistics for this user
$stats_query = "SELECT 
    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as waiting,
    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as active,
    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as returned,
    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as rejected,
    COUNT(*) as total
    FROM peminjaman WHERE user_id = '$user_id'";
$stats_result = mysqli_query($koneksi, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get available months for filter
$months_query = "SELECT DISTINCT DATE_FORMAT(created_at, '%Y-%m') as month 
                 FROM peminjaman 
                 WHERE user_id = '$user_id' 
                 ORDER BY month DESC";
$months_result = mysqli_query($koneksi, $months_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History Peminjaman - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .timeline { position: relative; padding-left: 30px; }
        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -25px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #6c757d;
        }
        .timeline-item.waiting::before { background: #ffc107; }
        .timeline-item.approved::before { background: #198754; }
        .timeline-item.active::before { background: #0d6efd; }
        .timeline-item.returned::before { background: #0dcaf0; }
        .timeline-item.rejected::before { background: #dc3545; }
        .loan-card { transition: transform 0.2s; }
        .loan-card:hover { transform: translateY(-3px); }
        .status-badge { font-size: 0.75em; }
        .item-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-flask"></i> Inventory Lab</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['nama_lengkap']; ?>
                </span>
                <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <!-- User Sidebar -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-user-circle"></i> User Menu</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li class="list-group-item"><a href="pinjam.php"><i class="fas fa-hand-paper"></i> Ajukan Pinjam</a></li>
                            <li class="list-group-item active"><a href="history.php" class="text-white"><i class="fas fa-history"></i> History</a></li>
                            <?php if ($_SESSION['role'] == 'asisten'): ?>
                            <li class="list-group-item"><a href="../admin/peminjaman.php"><i class="fas fa-tasks"></i> Manage Peminjaman</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <!-- User Stats -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-pie"></i> Statistik Anda</h6>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Pinjaman:</span>
                                <strong><?php echo $stats['total']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span><span class="badge bg-warning">⏳</span> Menunggu:</span>
                                <strong><?php echo $stats['waiting']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span><span class="badge bg-success">✅</span> Disetujui:</span>
                                <strong><?php echo $stats['approved']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span><span class="badge bg-primary">📦</span> Aktif:</span>
                                <strong><?php echo $stats['active']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span><span class="badge bg-info">🔄</span> Dikembalikan:</span>
                                <strong><?php echo $stats['returned']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><span class="badge bg-danger">❌</span> Ditolak:</span>
                                <strong><?php echo $stats['rejected']; ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Card -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-filter"></i> Filter History</h6>
                        <form method="GET" class="mt-2">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">Semua Status</option>
                                    <option value="menunggu" <?php echo $status_filter == 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                    <option value="disetujui" <?php echo $status_filter == 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                    <option value="dipinjam" <?php echo $status_filter == 'dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                                    <option value="dikembalikan" <?php echo $status_filter == 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                                    <option value="ditolak" <?php echo $status_filter == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Bulan</label>
                                <select class="form-select" name="month">
                                    <option value="">Semua Bulan</option>
                                    <?php while ($month = mysqli_fetch_assoc($months_result)): ?>
                                    <option value="<?php echo $month['month']; ?>" <?php echo $month_filter == $month['month'] ? 'selected' : ''; ?>>
                                        <?php echo date('F Y', strtotime($month['month'] . '-01')); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter"></i> Terapkan Filter
                                </button>
                                <a href="history.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Reset Filter
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-0"><i class="fas fa-history"></i> History Peminjaman</h2>
                        <p class="text-muted mb-0">Riwayat semua peminjaman Anda</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-calendar-alt"></i> 
                            <?php echo $month_filter ? date('F Y', strtotime($month_filter . '-01')) : 'Semua Waktu'; ?>
                        </span>
                    </div>
                </div>

                <!-- Timeline View -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-stream"></i> Timeline Peminjaman</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($loan = mysqli_fetch_assoc($result)): 
                                    // Determine status class and text
                                    $status_class = '';
                                    $status_text = '';
                                    $status_icon = '';
                                    
                                    switch ($loan['status']) {
                                        case 'menunggu':
                                            $status_class = 'waiting';
                                            $status_text = 'Menunggu Approval';
                                            $status_icon = '⏳';
                                            $badge_class = 'bg-warning';
                                            break;
                                        case 'disetujui':
                                            $status_class = 'approved';
                                            $status_text = 'Disetujui';
                                            $status_icon = '✅';
                                            $badge_class = 'bg-success';
                                            break;
                                        case 'dipinjam':
                                            $status_class = 'active';
                                            $status_text = 'Sedang Dipinjam';
                                            $status_icon = '📦';
                                            $badge_class = 'bg-primary';
                                            break;
                                        case 'dikembalikan':
                                            $status_class = 'returned';
                                            $status_text = 'Sudah Dikembalikan';
                                            $status_icon = '🔄';
                                            $badge_class = 'bg-info';
                                            break;
                                        case 'ditolak':
                                            $status_class = 'rejected';
                                            $status_text = 'Ditolak';
                                            $status_icon = '❌';
                                            $badge_class = 'bg-danger';
                                            break;
                                    }
                                    
                                    // Calculate days info
                                    $created_date = new DateTime($loan['created_at']);
                                    $now = new DateTime();
                                    $interval = $created_date->diff($now);
                                    $days_ago = $interval->days;
                                    
                                    if ($days_ago == 0) {
                                        $time_text = 'Hari ini';
                                    } elseif ($days_ago == 1) {
                                        $time_text = 'Kemarin';
                                    } else {
                                        $time_text = "$days_ago hari yang lalu";
                                    }
                                ?>
                                <div class="timeline-item <?php echo $status_class; ?>">
                                    <div class="card loan-card">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-1 text-center">
                                                    <div class="mb-2">
                                                        <span class="badge <?php echo $badge_class; ?> p-2">
                                                            <?php echo $status_icon; ?>
                                                        </span>
                                                    </div>
                                                    <small class="text-muted"><?php echo $time_text; ?></small>
                                                </div>
                                                <div class="col-md-2">
                                                    <img src="../uploads/barang/<?php echo htmlspecialchars($loan['foto']); ?>" 
                                                         alt="<?php echo htmlspecialchars($loan['nama_barang']); ?>"
                                                         class="item-img"
                                                         onerror="this.src='../uploads/barang/default.jpg'">
                                                </div>
                                                <div class="col-md-5">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($loan['nama_barang']); ?></h6>
                                                    <p class="mb-1 text-muted">
                                                        <small>
                                                            <?php echo htmlspecialchars($loan['kode_barang']); ?> | 
                                                            <span class="badge bg-info"><?php echo htmlspecialchars($loan['nama_kategori']); ?></span>
                                                        </small>
                                                    </p>
                                                    <p class="mb-1">
                                                        <small>
                                                            <i class="fas fa-hashtag"></i> <strong><?php echo htmlspecialchars($loan['kode_peminjaman']); ?></strong> | 
                                                            <i class="fas fa-layer-group"></i> <?php echo $loan['jumlah']; ?> unit
                                                        </small>
                                                    </p>
                                                    <p class="mb-0">
                                                        <small>
                                                            <i class="fas fa-calendar-plus"></i> <?php echo date('d M Y', strtotime($loan['tgl_pinjam'])); ?> → 
                                                            <i class="fas fa-calendar-check"></i> <?php echo date('d M Y', strtotime($loan['tgl_rencana_kembali'])); ?>
                                                        </small>
                                                    </p>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <span>Status:</span>
                                                        <span class="badge <?php echo $badge_class; ?> status-badge">
                                                            <?php echo $status_text; ?>
                                                        </span>
                                                    </div>
                                                    <div class="d-flex justify-content-between mb-2">
                                                        <span>Tanggal Ajuan:</span>
                                                        <small><?php echo date('d/m/Y H:i', strtotime($loan['created_at'])); ?></small>
                                                    </div>
                                                    <?php if (!empty($loan['admin_name'])): ?>
                                                    <div class="d-flex justify-content-between">
                                                        <span>Disetujui oleh:</span>
                                                        <small><?php echo htmlspecialchars($loan['admin_name']); ?></small>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($loan['status'] == 'ditolak' && !empty($loan['alasan_penolakan'])): ?>
                                                    <div class="mt-2">
                                                        <small class="text-danger">
                                                            <i class="fas fa-exclamation-circle"></i> 
                                                            <?php echo htmlspecialchars($loan['alasan_penolakan']); ?>
                                                        </small>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Loan Details (Collapsible) -->
                                            <div class="mt-3">
                                                <button class="btn btn-sm btn-outline-info" type="button" 
                                                        data-bs-toggle="collapse" 
                                                        data-bs-target="#details<?php echo $loan['id']; ?>">
                                                    <i class="fas fa-chevron-down"></i> Lihat Detail
                                                </button>
                                                <div class="collapse mt-2" id="details<?php echo $loan['id']; ?>">
                                                    <div class="card card-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <p><strong>Keperluan:</strong></p>
                                                                <p><?php echo nl2br(htmlspecialchars($loan['keterangan'])); ?></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <p><strong>Timeline:</strong></p>
                                                                <ul class="list-unstyled">
                                                                    <li><small><i class="fas fa-paper-plane text-primary"></i> Diajukan: <?php echo date('d M Y H:i', strtotime($loan['created_at'])); ?></small></li>
                                                                    <?php if (!empty($loan['admin_id']) && !empty($loan['updated_at']) && $loan['updated_at'] != '0000-00-00 00:00:00'): ?>
                                                                    <li><small><i class="fas fa-user-check text-success"></i> Diproses: <?php echo date('d M Y H:i', strtotime($loan['updated_at'])); ?></small></li>
                                                                    <?php endif; ?>
                                                                    <?php if (!empty($loan['tgl_aktual_kembali'])): ?>
                                                                    <li><small><i class="fas fa-check-circle text-info"></i> Dikembalikan: <?php echo date('d M Y', strtotime($loan['tgl_aktual_kembali'])); ?></small></li>
                                                                    <?php endif; ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <h5>Tidak ada history peminjaman</h5>
                                    <p class="text-muted mb-0">
                                        <?php if ($status_filter || $month_filter): ?>
                                        Tidak ada data dengan filter yang dipilih
                                        <?php else: ?>
                                        Belum ada riwayat peminjaman. <a href="pinjam.php">Ajukan pinjaman pertama!</a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistics Card -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar"></i> Ringkasan Aktivitas</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center">
                                <div class="p-3 border rounded">
                                    <h2 class="text-primary"><?php echo $stats['total']; ?></h2>
                                    <small class="text-muted">Total Pinjaman</small>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="p-3 border rounded">
                                    <h2 class="text-success"><?php echo $stats['returned']; ?></h2>
                                    <small class="text-muted">Selesai Dikembalikan</small>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="p-3 border rounded">
                                    <h2 class="text-warning"><?php echo $stats['waiting']; ?></h2>
                                    <small class="text-muted">Sedang Menunggu</small>
                                </div>
                            </div>
                            <div class="col-md-3 text-center">
                                <div class="p-3 border rounded">
                                    <h2 class="text-danger"><?php echo $stats['rejected']; ?></h2>
                                    <small class="text-muted">Ditolak</small>
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3 mb-0">
                            <small>
                                <i class="fas fa-info-circle"></i> 
                                <strong>Tips:</strong> Pinjaman yang sudah selesai akan tetap tersimpan dalam history untuk referensi.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-expand if there's an error message in details
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('show')) {
                const loanId = urlParams.get('show');
                const collapseElement = document.getElementById('details' + loanId);
                if (collapseElement) {
                    new bootstrap.Collapse(collapseElement, { toggle: true });
                }
            }
        });
    </script>
</body>
</html>