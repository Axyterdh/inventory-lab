<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'asisten'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Handle approval actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['id']);
    $action = mysqli_real_escape_string($koneksi, $_GET['action']);
    $admin_id = $_SESSION['user_id'];
    
    if ($action == 'approve') {
        $query = "UPDATE peminjaman SET status = 'disetujui', admin_id = '$admin_id' WHERE id = '$id'";
        mysqli_query($koneksi, $query);
        $success = "Peminjaman disetujui!";
    } 
    elseif ($action == 'reject') {
        $alasan = isset($_GET['alasan']) ? mysqli_real_escape_string($koneksi, $_GET['alasan']) : 'Tidak ada alasan';
        $query = "UPDATE peminjaman SET status = 'ditolak', admin_id = '$admin_id', alasan_penolakan = '$alasan' WHERE id = '$id'";
        mysqli_query($koneksi, $query);
        
        // Kembalikan stok barang
        $get_loan = "SELECT barang_id, jumlah FROM peminjaman WHERE id = '$id'";
        $loan_result = mysqli_query($koneksi, $get_loan);
        $loan = mysqli_fetch_assoc($loan_result);
        
        $update_stock = "UPDATE barang SET stok = stok + {$loan['jumlah']} WHERE id = '{$loan['barang_id']}'";
        mysqli_query($koneksi, $update_stock);
        
        $success = "Peminjaman ditolak!";
    }
    elseif ($action == 'cancel') {
        // Batalkan peminjaman (hanya untuk status menunggu)
        $query = "UPDATE peminjaman SET status = 'ditolak' WHERE id = '$id' AND status = 'menunggu'";
        mysqli_query($koneksi, $query);
        
        // Kembalikan stok
        $get_loan = "SELECT barang_id, jumlah FROM peminjaman WHERE id = '$id'";
        $loan_result = mysqli_query($koneksi, $get_loan);
        $loan = mysqli_fetch_assoc($loan_result);
        
        $update_stock = "UPDATE barang SET stok = stok + {$loan['jumlah']} WHERE id = '{$loan['barang_id']}'";
        mysqli_query($koneksi, $update_stock);
        
        $success = "Peminjaman dibatalkan!";
    }
    elseif ($action == 'mark_returned') {
        $tgl_kembali = date('Y-m-d');
        $query = "UPDATE peminjaman SET status = 'dikembalikan', tgl_aktual_kembali = '$tgl_kembali' WHERE id = '$id'";
        mysqli_query($koneksi, $query);
        
        // Kembalikan stok barang
        $get_loan = "SELECT barang_id, jumlah FROM peminjaman WHERE id = '$id'";
        $loan_result = mysqli_query($koneksi, $get_loan);
        $loan = mysqli_fetch_assoc($loan_result);
        
        $update_stock = "UPDATE barang SET stok = stok + {$loan['jumlah']} WHERE id = '{$loan['barang_id']}'";
        mysqli_query($koneksi, $update_stock);
        
        $success = "Barang ditandai sebagai dikembalikan!";
    }
    
    header("Location: peminjaman.php?success=1");
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($koneksi, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

// Build query based on user role
if ($_SESSION['role'] == 'asisten') {
    // Asisten hanya bisa lihat peminjaman yang diajukan ke lab mereka
    $query = "SELECT p.*, b.nama_barang, b.kode_barang, u.nama_lengkap as peminjam, u.email 
              FROM peminjaman p
              JOIN barang b ON p.barang_id = b.id
              JOIN users u ON p.user_id = u.id
              WHERE 1=1";
} else {
    // Admin bisa lihat semua
    $query = "SELECT p.*, b.nama_barang, b.kode_barang, u.nama_lengkap as peminjam, u.email, 
                     a.nama_lengkap as admin_name
              FROM peminjaman p
              JOIN barang b ON p.barang_id = b.id
              JOIN users u ON p.user_id = u.id
              LEFT JOIN users a ON p.admin_id = a.id
              WHERE 1=1";
}

// Apply filters
if ($status_filter) {
    $query .= " AND p.status = '$status_filter'";
}

if ($search) {
    $query .= " AND (b.nama_barang LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%' OR p.kode_peminjaman LIKE '%$search%')";
}

$query .= " ORDER BY p.created_at DESC";
$result = mysqli_query($koneksi, $query);

// Get statistics
$stats_query = "SELECT 
    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as waiting,
    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as borrowed,
    SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as returned,
    SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as rejected,
    COUNT(*) as total
    FROM peminjaman";
$stats_result = mysqli_query($koneksi, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Peminjaman - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .status-badge { font-size: 0.8em; }
        .loan-card { transition: all 0.3s; }
        .loan-card:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .action-btn { width: 100px; }
        .filter-badge { cursor: pointer; }
        .table-responsive { max-height: 500px; overflow-y: auto; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-flask"></i> Inventory Lab</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)
                </span>
                <a class="nav-link" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3 col-lg-2">
                <!-- Admin Sidebar -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-bars"></i> Menu Admin</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li class="list-group-item"><a href="barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
                            <li class="list-group-item"><a href="barang_list.php"><i class="fas fa-boxes"></i> Daftar Barang</a></li>
                            <li class="list-group-item active"><a href="peminjaman.php" class="text-white"><i class="fas fa-handshake"></i> Peminjaman</a></li>
                            <li class="list-group-item"><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-bar"></i> Loan Stats</h6>
                        <div class="mt-2">
                            <span class="badge bg-warning d-block mb-1 p-2">⏳ Waiting: <?php echo $stats['waiting']; ?></span>
                            <span class="badge bg-success d-block mb-1 p-2">✅ Approved: <?php echo $stats['approved']; ?></span>
                            <span class="badge bg-primary d-block mb-1 p-2">📦 Borrowed: <?php echo $stats['borrowed']; ?></span>
                            <span class="badge bg-info d-block mb-1 p-2">🔄 Returned: <?php echo $stats['returned']; ?></span>
                            <span class="badge bg-danger d-block p-2">❌ Rejected: <?php echo $stats['rejected']; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-bolt"></i> Quick Actions</h6>
                        <div class="d-grid gap-2 mt-2">
                            <a href="?status=menunggu" class="btn btn-warning btn-sm">
                                <i class="fas fa-clock"></i> View Waiting
                            </a>
                            <a href="?status=dipinjam" class="btn btn-primary btn-sm">
                                <i class="fas fa-box-open"></i> Active Loans
                            </a>
                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#exportModal">
                                <i class="fas fa-file-export"></i> Export
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-9 col-lg-10">
                <!-- Success Message -->
                <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Action berhasil dilakukan!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-0"><i class="fas fa-handshake"></i> Management Peminjaman</h2>
                        <p class="text-muted mb-0">Total: <?php echo $stats['total']; ?> transaksi</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark fs-6">
                            <i class="fas fa-user-shield"></i> <?php echo $_SESSION['role']; ?>
                        </span>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <form method="GET" class="row g-3">
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                                            <input type="text" class="form-control" name="search" 
                                                   placeholder="Cari kode/nama/barang..." value="<?php echo htmlspecialchars($search); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <select class="form-select" name="status">
                                            <option value="">Semua Status</option>
                                            <option value="menunggu" <?php echo $status_filter == 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                            <option value="disetujui" <?php echo $status_filter == 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                            <option value="dipinjam" <?php echo $status_filter == 'dipinjam' ? 'selected' : ''; ?>>Dipinjam</option>
                                            <option value="dikembalikan" <?php echo $status_filter == 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                                            <option value="ditolak" <?php echo $status_filter == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-4">
                                <!-- Status Filter Badges -->
                                <div class="d-flex flex-wrap gap-2 justify-content-end">
                                    <span class="badge bg-warning filter-badge p-2" onclick="window.location.href='?status=menunggu'">
                                        <i class="fas fa-clock"></i> Menunggu
                                    </span>
                                    <span class="badge bg-success filter-badge p-2" onclick="window.location.href='?status=disetujui'">
                                        <i class="fas fa-check"></i> Disetujui
                                    </span>
                                    <span class="badge bg-primary filter-badge p-2" onclick="window.location.href='?status=dipinjam'">
                                        <i class="fas fa-box-open"></i> Dipinjam
                                    </span>
                                    <a href="?" class="badge bg-secondary p-2 text-decoration-none">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loans Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Daftar Peminjaman</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Barang</th>
                                        <th>Peminjam</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($result) > 0): ?>
                                        <?php while ($loan = mysqli_fetch_assoc($result)): 
                                            // Determine status badge
                                            $status_badge = '';
                                            $status_text = '';
                                            switch ($loan['status']) {
                                                case 'menunggu':
                                                    $status_badge = 'bg-warning';
                                                    $status_text = 'Menunggu';
                                                    break;
                                                case 'disetujui':
                                                    $status_badge = 'bg-success';
                                                    $status_text = 'Disetujui';
                                                    break;
                                                case 'dipinjam':
                                                    $status_badge = 'bg-primary';
                                                    $status_text = 'Dipinjam';
                                                    break;
                                                case 'dikembalikan':
                                                    $status_badge = 'bg-info';
                                                    $status_text = 'Dikembalikan';
                                                    break;
                                                case 'ditolak':
                                                    $status_badge = 'bg-danger';
                                                    $status_text = 'Ditolak';
                                                    break;
                                                case 'terlambat':
                                                    $status_badge = 'bg-dark';
                                                    $status_text = 'Terlambat';
                                                    break;
                                            }
                                        ?>
                                        <tr class="loan-card">
                                            <td>
                                                <strong><?php echo htmlspecialchars($loan['kode_peminjaman']); ?></strong><br>
                                                <small class="text-muted">Qty: <?php echo $loan['jumlah']; ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($loan['nama_barang']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($loan['kode_barang']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($loan['peminjam']); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($loan['email']); ?></small>
                                            </td>
                                            <td>
                                                <small>Pinjam: <?php echo date('d/m/Y', strtotime($loan['tgl_pinjam'])); ?></small><br>
                                                <small>Kembali: <?php echo date('d/m/Y', strtotime($loan['tgl_rencana_kembali'])); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $status_badge; ?> status-badge p-2">
                                                    <?php echo $status_text; ?>
                                                </span>
                                                <?php if ($loan['status'] == 'ditolak' && !empty($loan['alasan_penolakan'])): ?>
                                                <br><small class="text-danger"><i>Alasan: <?php echo htmlspecialchars($loan['alasan_penolakan']); ?></i></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <!-- View Details Button -->
                                                    <button type="button" class="btn btn-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#detailModal<?php echo $loan['id']; ?>">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    
                                                    <!-- Action Buttons based on status -->
                                                    <?php if ($loan['status'] == 'menunggu'): ?>
                                                        <a href="?action=approve&id=<?php echo $loan['id']; ?>" 
                                                           class="btn btn-success action-btn"
                                                           onclick="return confirm('Setujui peminjaman ini?')">
                                                            <i class="fas fa-check"></i> Approve
                                                        </a>
                                                        <button type="button" class="btn btn-danger"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#rejectModal<?php echo $loan['id']; ?>">
                                                            <i class="fas fa-times"></i> Reject
                                                        </button>
                                                    <?php elseif ($loan['status'] == 'disetujui'): ?>
                                                        <a href="?action=mark_returned&id=<?php echo $loan['id']; ?>" 
                                                           class="btn btn-info action-btn"
                                                           onclick="return confirm('Tandai sebagai dikembalikan?')">
                                                            <i class="fas fa-undo"></i> Return
                                                        </a>
                                                    <?php elseif ($loan['status'] == 'dipinjam'): ?>
                                                        <a href="?action=mark_returned&id=<?php echo $loan['id']; ?>" 
                                                           class="btn btn-success action-btn"
                                                           onclick="return confirm('Tandai sebagai dikembalikan?')">
                                                            <i class="fas fa-check-circle"></i> Complete
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Cancel button for waiting loans -->
                                                    <?php if ($loan['status'] == 'menunggu'): ?>
                                                        <a href="?action=cancel&id=<?php echo $loan['id']; ?>" 
                                                           class="btn btn-secondary"
                                                           onclick="return confirm('Batalkan peminjaman ini?')">
                                                            <i class="fas fa-ban"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        
                                        <!-- Detail Modal -->
                                        <div class="modal fade" id="detailModal<?php echo $loan['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Detail Peminjaman</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <p><strong>Kode Peminjaman:</strong><br>
                                                                   <?php echo htmlspecialchars($loan['kode_peminjaman']); ?></p>
                                                                <p><strong>Barang:</strong><br>
                                                                   <?php echo htmlspecialchars($loan['nama_barang']); ?> (<?php echo htmlspecialchars($loan['kode_barang']); ?>)</p>
                                                                <p><strong>Jumlah:</strong> <?php echo $loan['jumlah']; ?> unit</p>
                                                                <p><strong>Peminjam:</strong><br>
                                                                   <?php echo htmlspecialchars($loan['peminjam']); ?><br>
                                                                   <small><?php echo htmlspecialchars($loan['email']); ?></small></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <p><strong>Tanggal Pinjam:</strong> <?php echo date('d F Y', strtotime($loan['tgl_pinjam'])); ?></p>
                                                                <p><strong>Rencana Kembali:</strong> <?php echo date('d F Y', strtotime($loan['tgl_rencana_kembali'])); ?></p>
                                                                <p><strong>Status:</strong> 
                                                                    <span class="badge <?php echo $status_badge; ?>">
                                                                        <?php echo $status_text; ?>
                                                                    </span>
                                                                </p>
                                                                <?php if ($loan['tgl_aktual_kembali']): ?>
                                                                <p><strong>Actual Return:</strong> <?php echo date('d F Y', strtotime($loan['tgl_aktual_kembali'])); ?></p>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <p><strong>Keperluan:</strong></p>
                                                        <p><?php echo nl2br(htmlspecialchars($loan['keterangan'])); ?></p>
                                                        <?php if (!empty($loan['alasan_penolakan'])): ?>
                                                        <p><strong>Alasan Penolakan:</strong></p>
                                                        <p class="text-danger"><?php echo nl2br(htmlspecialchars($loan['alasan_penolakan'])); ?></p>
                                                        <?php endif; ?>
                                                        <?php if (!empty($loan['catatan_admin'])): ?>
                                                        <p><strong>Catatan Admin:</strong></p>
                                                        <p><?php echo nl2br(htmlspecialchars($loan['catatan_admin'])); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Reject Modal -->
                                        <div class="modal fade" id="rejectModal<?php echo $loan['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Tolak Peminjaman</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="peminjaman.php" method="GET">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="reject">
                                                            <input type="hidden" name="id" value="<?php echo $loan['id']; ?>">
                                                            <div class="mb-3">
                                                                <label for="alasan<?php echo $loan['id']; ?>" class="form-label">Alasan Penolakan *</label>
                                                                <textarea class="form-control" id="alasan<?php echo $loan['id']; ?>" 
                                                                          name="alasan" rows="3" required 
                                                                          placeholder="Berikan alasan penolakan..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-danger">Tolak Peminjaman</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                <h5>Tidak ada data peminjaman</h5>
                                                <p class="text-muted mb-0">Belum ada pengajuan peminjaman</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                Menampilkan <?php echo mysqli_num_rows($result); ?> dari <?php echo $stats['total']; ?> peminjaman
                            </small>
                            <small>
                                <i class="fas fa-sync-alt"></i> Terakhir update: <?php echo date('H:i:s'); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-export"></i> Export Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group">
                        <a href="export_peminjaman.php?type=csv" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-csv text-success"></i> Export ke CSV
                        </a>
                        <a href="export_peminjaman.php?type=excel" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-excel text-success"></i> Export ke Excel
                        </a>
                        <a href="export_peminjaman.php?type=pdf" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-pdf text-danger"></i> Export ke PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Auto-refresh page every 30 seconds
        setTimeout(function() {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>