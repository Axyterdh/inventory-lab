<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Manually trigger late loan update
if (isset($_GET['update_late'])) {
    $update_query = "UPDATE peminjaman 
                     SET status = 'terlambat',
                         hari_terlambat = DATEDIFF(CURDATE(), tgl_rencana_kembali),
                         total_denda = GREATEST(0, DATEDIFF(CURDATE(), tgl_rencana_kembali) * 5000),
                         tanggal_dihitung = NOW()
                     WHERE status = 'dipinjam' 
                     AND tgl_rencana_kembali < CURDATE()";
    mysqli_query($koneksi, $update_query);
    $success = "Late loans updated successfully!";
}

// Handle denda payment
if (isset($_POST['bayar_denda'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id']);
    $jumlah_bayar = mysqli_real_escape_string($koneksi, $_POST['jumlah_bayar']);
    $metode_bayar = mysqli_real_escape_string($koneksi, $_POST['metode_bayar']);
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $admin_id = $_SESSION['user_id'];
    
    // Update denda status
    $update_denda = "UPDATE peminjaman 
                     SET total_denda = total_denda - $jumlah_bayar,
                         status_denda = CASE 
                            WHEN (total_denda - $jumlah_bayar) <= 0 THEN 'lunas'
                            ELSE 'sebagian'
                         END,
                         catatan_admin = CONCAT(IFNULL(catatan_admin, ''), '\n[PEMBAYARAN DENDA] ', NOW(), ': Rp', $jumlah_bayar, ' via ', '$metode_bayar', ' - ', '$keterangan')
                     WHERE id = '$id'";
    
    if (mysqli_query($koneksi, $update_denda)) {
        $success = "Pembayaran denda berhasil dicatat!";
    } else {
        $error = "Error: " . mysqli_error($koneksi);
    }
}

// Handle waive denda
if (isset($_GET['waive'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['waive']);
    $waive_query = "UPDATE peminjaman 
                    SET total_denda = 0,
                        status_denda = 'lunas',
                        catatan_admin = CONCAT(IFNULL(catatan_admin, ''), '\n[DENDA DIHAPUS] ', NOW(), ': Denda diwaive oleh admin')
                    WHERE id = '$id'";
    mysqli_query($koneksi, $waive_query);
    $success = "Denda berhasil diwaive!";
}

// Get late loans
$late_query = "SELECT p.*, b.nama_barang, b.kode_barang, u.nama_lengkap as peminjam, u.email
               FROM peminjaman p
               JOIN barang b ON p.barang_id = b.id
               JOIN users u ON p.user_id = u.id
               WHERE p.status = 'terlambat' OR (p.status = 'dipinjam' AND p.tgl_rencana_kembali < CURDATE())
               ORDER BY p.tgl_rencana_kembali ASC";
$late_result = mysqli_query($koneksi, $late_query);

// Get denda statistics
$denda_query = "SELECT 
    SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as total_late,
    SUM(total_denda) as total_denda,
    SUM(CASE WHEN status_denda = 'lunas' THEN total_denda ELSE 0 END) as denda_lunas,
    SUM(CASE WHEN status_denda = 'sebagian' THEN total_denda ELSE 0 END) as denda_sebagian,
    SUM(CASE WHEN status_denda = 'belum' THEN total_denda ELSE 0 END) as denda_belum
    FROM peminjaman";
$denda_result = mysqli_query($koneksi, $denda_query);
$denda_stats = mysqli_fetch_assoc($denda_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Denda - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .late-badge { animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        .fine-card { border-left: 4px solid #dc3545; }
        .soon-card { border-left: 4px solid #ffc107; }
        .paid-card { border-left: 4px solid #198754; }
        .denda-amount { font-size: 1.2em; font-weight: bold; }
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
                    <div class="card-header bg-danger text-white">
                        <h6 class="mb-0"><i class="fas fa-bars"></i> Menu Admin</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li class="list-group-item"><a href="barang_list.php"><i class="fas fa-boxes"></i> Barang</a></li>
                            <li class="list-group-item"><a href="peminjaman.php"><i class="fas fa-handshake"></i> Peminjaman</a></li>
                            <li class="list-group-item active"><a href="denda.php" class="text-white"><i class="fas fa-money-bill-wave"></i> Denda</a></li>
                            <li class="list-group-item"><a href="users.php"><i class="fas fa-users"></i> Users</a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Denda Stats -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-bar"></i> Denda Stats</h6>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Denda:</span>
                                <strong class="text-danger">Rp<?php echo number_format($denda_stats['total_denda'], 0, ',', '.'); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Telat Aktif:</span>
                                <strong><?php echo $denda_stats['total_late']; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Lunas:</span>
                                <strong class="text-success">Rp<?php echo number_format($denda_stats['denda_lunas'], 0, ',', '.'); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Belum Bayar:</span>
                                <strong class="text-warning">Rp<?php echo number_format($denda_stats['denda_belum'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-bolt"></i> Quick Actions</h6>
                        <div class="d-grid gap-2 mt-2">
                            <a href="?update_late=1" class="btn btn-warning btn-sm">
                                <i class="fas fa-sync"></i> Update Late Loans
                            </a>
                            <a href="denda.php?status=terlambat" class="btn btn-danger btn-sm">
                                <i class="fas fa-exclamation-triangle"></i> View Late Only
                            </a>
                            <a href="export_denda.php" class="btn btn-success btn-sm">
                                <i class="fas fa-file-export"></i> Export Report
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Denda Rules -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-info-circle"></i> Aturan Denda</h6>
                        <small>
                            <ul class="ps-3 mb-0">
                                <li>Denda: Rp5.000/hari</li>
                                <li>Max 30 hari terlambat</li>
                                <li>Admin bisa waive denda</li>
                                <li>Auto-update setiap hari</li>
                            </ul>
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-md-9 col-lg-10">
                <!-- Success/Error Messages -->
                <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-0"><i class="fas fa-money-bill-wave"></i> Management Denda</h2>
                        <p class="text-muted mb-0">Kelola keterlambatan dan pembayaran denda</p>
                    </div>
                    <div>
                        <span class="badge bg-danger p-2">
                            <i class="fas fa-clock"></i> Sistem auto-update setiap hari
                        </span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-danger">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-exclamation-triangle"></i> Total Telat</h6>
                                <h3><?php echo $denda_stats['total_late']; ?></h3>
                                <small>Peminjaman terlambat</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-coins"></i> Total Denda</h6>
                                <h3>Rp<?php echo number_format($denda_stats['total_denda'], 0, ',', '.'); ?></h3>
                                <small>Akumulasi denda</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-check-circle"></i> Denda Lunas</h6>
                                <h3>Rp<?php echo number_format($denda_stats['denda_lunas'], 0, ',', '.'); ?></h3>
                                <small>Sudah dibayar</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-hourglass-half"></i> Belum Bayar</h6>
                                <h3>Rp<?php echo number_format($denda_stats['denda_belum'], 0, ',', '.'); ?></h3>
                                <small>Menunggu pembayaran</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Late Loans Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-exclamation-circle"></i> Daftar Peminjaman Terlambat</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-danger">
                                    <tr>
                                        <th>Kode</th>
                                        <th>Barang</th>
                                        <th>Peminjam</th>
                                        <th>Tanggal</th>
                                        <th>Keterlambatan</th>
                                        <th>Denda</th>
                                        <th>Status</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($late_result) > 0): ?>
                                        <?php while ($loan = mysqli_fetch_assoc($late_result)): 
                                            // Calculate days late
                                            $days_late = 0;
                                            $is_late = false;
                                            $card_class = '';
                                            
                                            if ($loan['status'] == 'terlambat') {
                                                $days_late = $loan['hari_terlambat'];
                                                $is_late = true;
                                                $card_class = 'fine-card';
                                            } elseif ($loan['tgl_rencana_kembali'] < date('Y-m-d') && $loan['status'] == 'dipinjam') {
                                                $days_late = date_diff(
                                                    date_create($loan['tgl_rencana_kembali']), 
                                                    date_create(date('Y-m-d'))
                                                )->days;
                                                $card_class = 'soon-card';
                                            }
                                            
                                            // Calculate fine
                                            $fine_per_day = 5000;
                                            $total_fine = $days_late * $fine_per_day;
                                            $actual_fine = $loan['total_denda'] > 0 ? $loan['total_denda'] : $total_fine;
                                            
                                            // Determine fine status
                                            $fine_status_badge = '';
                                            $fine_status_text = '';
                                            if ($loan['status_denda'] == 'lunas') {
                                                $fine_status_badge = 'bg-success';
                                                $fine_status_text = 'LUNAS';
                                                $card_class = 'paid-card';
                                            } elseif ($loan['status_denda'] == 'sebagian') {
                                                $fine_status_badge = 'bg-warning';
                                                $fine_status_text = 'SEBAGIAN';
                                            } else {
                                                $fine_status_badge = 'bg-danger';
                                                $fine_status_text = 'BELUM';
                                            }
                                        ?>
                                        <tr class="<?php echo $card_class; ?>">
                                            <td>
                                                <strong><?php echo htmlspecialchars($loan['kode_peminjaman']); ?></strong>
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
                                                <small>Harus: <?php echo date('d/m/Y', strtotime($loan['tgl_rencana_kembali'])); ?></small>
                                                <?php if ($loan['tgl_aktual_kembali']): ?>
                                                <br><small class="text-success">Kembali: <?php echo date('d/m/Y', strtotime($loan['tgl_aktual_kembali'])); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($is_late): ?>
                                                    <span class="badge bg-danger late-badge p-2">
                                                        <i class="fas fa-clock"></i> <?php echo $days_late; ?> hari
                                                    </span>
                                                <?php elseif ($days_late > 0): ?>
                                                    <span class="badge bg-warning p-2">
                                                        <i class="fas fa-exclamation-triangle"></i> <?php echo $days_late; ?> hari
                                                    </span>
                                                    <br><small class="text-muted">(akan terlambat)</small>
                                                <?php else: ?>
                                                    <span class="badge bg-success p-2">
                                                        <i class="fas fa-check"></i> Tepat waktu
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="denda-amount text-danger">
                                                    Rp<?php echo number_format($actual_fine, 0, ',', '.'); ?>
                                                </div>
                                                <small class="text-muted">
                                                    @Rp<?php echo number_format($fine_per_day, 0, ',', '.'); ?>/hari
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $fine_status_badge; ?> p-2">
                                                    <?php echo $fine_status_text; ?>
                                                </span>
                                                <?php if ($loan['status_denda'] == 'sebagian'): ?>
                                                <br><small class="text-muted">Sisa: Rp<?php echo number_format($actual_fine, 0, ',', '.'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <!-- Bayar Denda Button -->
                                                    <button type="button" class="btn btn-success" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#payModal<?php echo $loan['id']; ?>"
                                                            <?php echo $loan['status_denda'] == 'lunas' ? 'disabled' : ''; ?>>
                                                        <i class="fas fa-money-bill"></i> Bayar
                                                    </button>
                                                    
                                                    <!-- Waive Denda Button -->
                                                    <a href="?waive=<?php echo $loan['id']; ?>" 
                                                       class="btn btn-warning"
                                                       onclick="return confirm('Waive denda Rp<?php echo number_format($actual_fine, 0, ',', '.'); ?> untuk <?php echo htmlspecialchars($loan['peminjam']); ?>?')">
                                                        <i class="fas fa-hand-holding-usd"></i> Waive
                                                    </a>
                                                    
                                                    <!-- Mark Returned Button -->
                                                    <?php if ($loan['status'] != 'dikembalikan'): ?>
                                                    <a href="peminjaman.php?action=mark_returned&id=<?php echo $loan['id']; ?>" 
                                                       class="btn btn-info"
                                                       onclick="return confirm('Tandai sebagai dikembalikan? Denda akan tetap berlaku.')">
                                                        <i class="fas fa-undo"></i> Kembali
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        
                                        <!-- Payment Modal -->
                                        <div class="modal fade" id="payModal<?php echo $loan['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Bayar Denda</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id" value="<?php echo $loan['id']; ?>">
                                                            <input type="hidden" name="bayar_denda" value="1">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Peminjaman</label>
                                                                <input type="text" class="form-control" 
                                                                       value="<?php echo htmlspecialchars($loan['kode_peminjaman']); ?> - <?php echo htmlspecialchars($loan['nama_barang']); ?>" 
                                                                       readonly>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Total Denda</label>
                                                                <input type="text" class="form-control" 
                                                                       value="Rp<?php echo number_format($actual_fine, 0, ',', '.'); ?>" 
                                                                       readonly>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label for="jumlah_bayar<?php echo $loan['id']; ?>" class="form-label">Jumlah Bayar *</label>
                                                                <input type="number" class="form-control" 
                                                                       id="jumlah_bayar<?php echo $loan['id']; ?>" 
                                                                       name="jumlah_bayar" 
                                                                       min="1000" 
                                                                       max="<?php echo $actual_fine; ?>" 
                                                                       value="<?php echo $actual_fine; ?>" 
                                                                       required>
                                                                <div class="form-text">Min: Rp1.000, Max: Rp<?php echo number_format($actual_fine, 0, ',', '.'); ?></div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label for="metode_bayar<?php echo $loan['id']; ?>" class="form-label">Metode Pembayaran *</label>
                                                                <select class="form-select" id="metode_bayar<?php echo $loan['id']; ?>" name="metode_bayar" required>
                                                                    <option value="">Pilih Metode</option>
                                                                    <option value="Tunai">Tunai</option>
                                                                    <option value="Transfer Bank">Transfer Bank</option>
                                                                    <option value="E-Wallet">E-Wallet</option>
                                                                    <option value="Potong Gaji">Potong Gaji</option>
                                                                    <option value="Lainnya">Lainnya</option>
                                                                </select>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label for="keterangan<?php echo $loan['id']; ?>" class="form-label">Keterangan</label>
                                                                <textarea class="form-control" id="keterangan<?php echo $loan['id']; ?>" 
                                                                          name="keterangan" rows="2" 
                                                                          placeholder="Contoh: Pembayaran sebagian, bukti transfer TRF123..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-5">
                                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                                <h5>Tidak ada peminjaman terlambat</h5>
                                                <p class="text-muted mb-0">Semua peminjaman tepat waktu!</p>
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
                                <i class="fas fa-info-circle"></i> 
                                Denda dihitung otomatis setiap hari jam 00:01
                            </small>
                            <small>
                                <i class="fas fa-calculator"></i> 
                                Rate: Rp5.000/hari per barang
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
        // Auto-hide alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Update payment amount when modal opens
        document.addEventListener('DOMContentLoaded', function() {
            const payModals = document.querySelectorAll('[id^="payModal"]');
            payModals.forEach(modal => {
                modal.addEventListener('show.bs.modal', function() {
                    const loanId = this.id.replace('payModal', '');
                    const amountInput = document.getElementById('jumlah_bayar' + loanId);
                    if (amountInput) {
                        amountInput.focus();
                    }
                });
            });
        });
    </script>
</body>
</html>