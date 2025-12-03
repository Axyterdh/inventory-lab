<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Get barang data
$id = mysqli_real_escape_string($koneksi, $_GET['id']);
$query = "SELECT b.*, k.nama_kategori FROM barang b 
          LEFT JOIN kategori k ON b.kategori_id = k.id 
          WHERE b.id = '$id'";
$result = mysqli_query($koneksi, $query);
$barang = mysqli_fetch_assoc($result);

if (!$barang) {
    header("Location: barang_list.php");
    exit();
}

// Get categories for dropdown
$kategori_query = "SELECT * FROM kategori";
$kategori_result = mysqli_query($koneksi, $kategori_query);

// Handle form submission
if ($_POST) {
    $kode_barang = mysqli_real_escape_string($koneksi, $_POST['kode_barang']);
    $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $kategori_id = mysqli_real_escape_string($koneksi, $_POST['kategori_id']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);
    $stok_minimum = mysqli_real_escape_string($koneksi, $_POST['stok_minimum']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    
    $update_query = "UPDATE barang SET 
                    kode_barang = '$kode_barang',
                    nama_barang = '$nama_barang',
                    kategori_id = '$kategori_id',
                    stok = '$stok',
                    stok_minimum = '$stok_minimum',
                    deskripsi = '$deskripsi',
                    lokasi = '$lokasi',
                    updated_at = NOW()
                    WHERE id = '$id'";
    
    if (mysqli_query($koneksi, $update_query)) {
        header("Location: barang_list.php?updated=1");
        exit();
    } else {
        $error = "Error: " . mysqli_error($koneksi);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stock-progress { height: 25px; }
        .stock-critical { background-color: #dc3545; }
        .stock-warning { background-color: #ffc107; }
        .stock-good { background-color: #198754; }
        .stock-empty { background-color: #6c757d; }
        .info-card { border-left: 4px solid #0d6efd; }
        .warning-card { border-left: 4px solid #ffc107; }
        .danger-card { border-left: 4px solid #dc3545; }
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

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-bars"></i> Menu Admin</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li class="list-group-item"><a href="barang.php"><i class="fas fa-plus-circle"></i> Tambah Barang</a></li>
                            <li class="list-group-item"><a href="barang_list.php"><i class="fas fa-boxes"></i> Daftar Barang</a></li>
                            <li class="list-group-item active"><a href="#" class="text-white"><i class="fas fa-edit"></i> Edit Barang</a></li>
                            <li class="list-group-item"><a href="peminjaman.php"><i class="fas fa-handshake"></i> Peminjaman</a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- 🚨 Stock Status Card -->
                <div class="card mt-3 <?php 
                    if ($barang['stok'] == 0) echo 'danger-card';
                    elseif ($barang['stok'] <= $barang['stok_minimum']) echo 'warning-card';
                    else echo 'info-card';
                ?>">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-bar"></i> Status Stok</h6>
                        <?php 
                        $percentage = ($barang['stok_minimum'] > 0) ? ($barang['stok'] / $barang['stok_minimum']) * 100 : 0;
                        $status = '';
                        $status_class = '';
                        
                        if ($barang['stok'] == 0) {
                            $status = 'HABIS';
                            $status_class = 'bg-dark';
                        } elseif ($percentage <= 100) {
                            $status = 'KRITIS';
                            $status_class = 'bg-danger';
                        } elseif ($percentage <= 150) {
                            $status = 'WASPADA';
                            $status_class = 'bg-warning';
                        } else {
                            $status = 'AMAN';
                            $status_class = 'bg-success';
                        }
                        ?>
                        <div class="text-center mt-2">
                            <span class="badge <?php echo $status_class; ?> p-2 fs-6">
                                <?php echo $status; ?>
                            </span>
                            <p class="mb-0 mt-2"><small>Stok: <?php echo $barang['stok']; ?>/<?php echo $barang['stok_minimum']; ?></small></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Success/Error Messages -->
                <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Barang berhasil diperbarui!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Main Edit Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Barang: <?php echo htmlspecialchars($barang['nama_barang']); ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="kode_barang" class="form-label"><i class="fas fa-barcode"></i> Kode Barang *</label>
                                        <input type="text" class="form-control" id="kode_barang" name="kode_barang" 
                                               value="<?php echo htmlspecialchars($barang['kode_barang']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="nama_barang" class="form-label"><i class="fas fa-box"></i> Nama Barang *</label>
                                        <input type="text" class="form-control" id="nama_barang" name="nama_barang" 
                                               value="<?php echo htmlspecialchars($barang['nama_barang']); ?>" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="kategori_id" class="form-label"><i class="fas fa-tags"></i> Kategori *</label>
                                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php while ($kategori = mysqli_fetch_assoc($kategori_result)): ?>
                                                <option value="<?php echo $kategori['id']; ?>" 
                                                    <?php echo ($barang['kategori_id'] == $kategori['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <!-- 🚨 Stock Management Section -->
                                    <div class="card mb-3 <?php 
                                        if ($barang['stok'] <= $barang['stok_minimum']) echo 'border-warning';
                                    ?>">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-chart-line"></i> Management Stok</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="stok" class="form-label">Stok Saat Ini *</label>
                                                <input type="number" class="form-control <?php 
                                                    if ($barang['stok'] == 0) echo 'is-invalid';
                                                    elseif ($barang['stok'] <= $barang['stok_minimum']) echo 'is-warning';
                                                ?>" id="stok" name="stok" 
                                                       value="<?php echo $barang['stok']; ?>" min="0" required>
                                                <?php if ($barang['stok'] == 0): ?>
                                                    <div class="invalid-feedback">Stok habis! Segera restock.</div>
                                                <?php elseif ($barang['stok'] <= $barang['stok_minimum']): ?>
                                                    <div class="text-warning"><small><i class="fas fa-exclamation-triangle"></i> Stok rendah!</small></div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="stok_minimum" class="form-label">Stok Minimum *</label>
                                                <input type="number" class="form-control" id="stok_minimum" name="stok_minimum" 
                                                       value="<?php echo $barang['stok_minimum']; ?>" min="1" required>
                                                <small class="text-muted">Sistem akan memberi peringatan jika stok ≤ <?php echo $barang['stok_minimum']; ?></small>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label for="lokasi" class="form-label"><i class="fas fa-map-marker-alt"></i> Lokasi Penyimpanan</label>
                                                <input type="text" class="form-control" id="lokasi" name="lokasi" 
                                                       value="<?php echo htmlspecialchars($barang['lokasi']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label"><i class="fas fa-align-left"></i> Deskripsi Barang</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo htmlspecialchars($barang['deskripsi']); ?></textarea>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="barang_list.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Barang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 🚨 Stock Information & Progress -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Barang</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong><i class="fas fa-calendar-plus"></i> Dibuat:</strong><br>
                                           <?php echo date('d M Y H:i', strtotime($barang['created_at'])); ?></p>
                                        <p><strong><i class="fas fa-calendar-check"></i> Update Terakhir:</strong><br>
                                           <?php echo date('d M Y H:i', strtotime($barang['updated_at'])); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong><i class="fas fa-tag"></i> Kategori:</strong><br>
                                           <span class="badge bg-info"><?php echo htmlspecialchars($barang['nama_kategori']); ?></span></p>
                                        <p><strong><i class="fas fa-map-pin"></i> Lokasi:</strong><br>
                                           <?php echo htmlspecialchars($barang['lokasi']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-chart-pie"></i> Analisis Stok</h6>
                            </div>
                            <div class="card-body">
                                <!-- Stock Progress Bar -->
                                <div class="mb-3">
                                    <label class="form-label">Progress Stok vs Minimum</label>
                                    <?php 
                                    $progress = ($barang['stok_minimum'] > 0) ? min(100, ($barang['stok'] / $barang['stok_minimum']) * 100) : 0;
                                    $progress_class = 'stock-good';
                                    if ($barang['stok'] == 0) $progress_class = 'stock-empty';
                                    elseif ($progress <= 100) $progress_class = 'stock-critical';
                                    elseif ($progress <= 150) $progress_class = 'stock-warning';
                                    ?>
                                    <div class="progress stock-progress">
                                        <div class="progress-bar <?php echo $progress_class; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $progress; ?>%"
                                             aria-valuenow="<?php echo $progress; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                            <?php echo round($progress); ?>%
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between mt-1">
                                        <small>0</small>
                                        <small>Minimum: <?php echo $barang['stok_minimum']; ?></small>
                                        <small>Current: <?php echo $barang['stok']; ?></small>
                                    </div>
                                </div>
                                
                                <!-- Stock Stats -->
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="p-2 border rounded">
                                            <small class="text-muted d-block">Safety Buffer</small>
                                            <strong>
                                                <?php 
                                                $buffer = $barang['stok'] - $barang['stok_minimum'];
                                                echo ($buffer > 0) ? "+{$buffer}" : $buffer;
                                                ?>
                                            </strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 border rounded">
                                            <small class="text-muted d-block">Stock Ratio</small>
                                            <strong><?php echo ($barang['stok_minimum'] > 0) ? round($barang['stok'] / $barang['stok_minimum'], 1) : 'N/A'; ?>x</strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 border rounded">
                                            <small class="text-muted d-block">Status</small>
                                            <strong>
                                                <span class="badge <?php echo $status_class; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </strong>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Recommendations -->
                                <?php if ($barang['stok'] <= $barang['stok_minimum']): ?>
                                <div class="alert alert-warning mt-3 mb-0">
                                    <h6><i class="fas fa-lightbulb"></i> Rekomendasi:</h6>
                                    <small>
                                        <?php if ($barang['stok'] == 0): ?>
                                            • <strong>Segera restock!</strong> Barang ini sudah habis.<br>
                                            • Minimal restock: <?php echo $barang['stok_minimum'] * 2; ?> unit
                                        <?php else: ?>
                                            • Restock segera untuk menghindari kehabisan.<br>
                                            • Rekomendasi restock: <?php echo $barang['stok_minimum'] * 2; ?> unit
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // Real-time stock calculation
        document.getElementById('stok').addEventListener('input', updateStockStatus);
        document.getElementById('stok_minimum').addEventListener('input', updateStockStatus);
        
        function updateStockStatus() {
            var stok = parseInt(document.getElementById('stok').value) || 0;
            var stok_minimum = parseInt(document.getElementById('stok_minimum').value) || 1;
            
            // Update the warning text
            var warningText = document.querySelector('.text-muted small');
            if (warningText) {
                warningText.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Sistem akan memberi peringatan jika stok ≤ ' + stok_minimum;
            }
            
            // Update input styling based on stock level
            var stokInput = document.getElementById('stok');
            stokInput.classList.remove('is-invalid', 'is-warning');
            
            if (stok === 0) {
                stokInput.classList.add('is-invalid');
            } else if (stok <= stok_minimum) {
                stokInput.classList.add('is-warning');
            }
        }
    </script>
</body>
</html>