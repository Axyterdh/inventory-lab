<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Function to generate unique loan code
function generateLoanCode($conn, $user_id, $barang_id) {
    $unique = false;
    $attempts = 0;
    $max_attempts = 5;
    
    while (!$unique && $attempts < $max_attempts) {
        // Generate with timestamp, random, and identifiers
        $timestamp = microtime(true);
        $random = bin2hex(random_bytes(3)); // 6 characters
        $code = 'LOAN-' . date('Ymd', time()) . '-' . strtoupper($random);
        
        // Check if code already exists
        $check_query = "SELECT COUNT(*) as count FROM peminjaman WHERE kode_peminjaman = '$code'";
        $check_result = mysqli_query($conn, $check_query);
        $check_data = mysqli_fetch_assoc($check_result);
        
        if ($check_data['count'] == 0) {
            $unique = true;
            return $code;
        }
        
        $attempts++;
    }
    
    // Fallback: use timestamp with microseconds
    $micro = explode(' ', microtime());
    return 'LOAN-' . date('Ymd') . '-' . strtoupper(substr(md5($micro[1] . $micro[0]), 0, 8));
}

// Get available barang
$barang_query = "SELECT b.*, k.nama_kategori FROM barang b 
                 LEFT JOIN kategori k ON b.kategori_id = k.id 
                 WHERE b.stok > 0 
                 ORDER BY b.nama_barang ASC";
$barang_result = mysqli_query($koneksi, $barang_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barang_id = mysqli_real_escape_string($koneksi, $_POST['barang_id']);
    $jumlah = mysqli_real_escape_string($koneksi, $_POST['jumlah']);
    $tgl_pinjam = mysqli_real_escape_string($koneksi, $_POST['tgl_pinjam']);
    $tgl_rencana_kembali = mysqli_real_escape_string($koneksi, $_POST['tgl_rencana_kembali']);
    $keperluan = mysqli_real_escape_string($koneksi, $_POST['keperluan']);
    $user_id = $_SESSION['user_id'];
    
    // Validate stock
    $stock_check = "SELECT stok FROM barang WHERE id = '$barang_id'";
    $stock_result = mysqli_query($koneksi, $stock_check);
    $stock_data = mysqli_fetch_assoc($stock_result);
    
    if ($stock_data['stok'] >= $jumlah) {
        // Generate unique loan code
        $kode_peminjaman = generateLoanCode($koneksi, $user_id, $barang_id);
        
        $insert_query = "INSERT INTO peminjaman 
                        (kode_peminjaman, user_id, barang_id, jumlah, tgl_pinjam, tgl_rencana_kembali, keterangan, status) 
                        VALUES 
                        ('$kode_peminjaman', '$user_id', '$barang_id', '$jumlah', '$tgl_pinjam', '$tgl_rencana_kembali', '$keperluan', 'menunggu')";
        
        if (mysqli_query($koneksi, $insert_query)) {
            // Update stock (reserved)
            $update_stock = "UPDATE barang SET stok = stok - $jumlah WHERE id = '$barang_id'";
            mysqli_query($koneksi, $update_stock);
            
            $success = "Pengajuan peminjaman berhasil! Kode Peminjaman: <strong>$kode_peminjaman</strong>";
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    } else {
        $error = "Stok tidak mencukupi! Stok tersedia: " . $stock_data['stok'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Peminjaman - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .loan-card { border-left: 4px solid #0d6efd; }
        .available-badge { background-color: #198754; }
        .low-stock-badge { background-color: #ffc107; }
        .date-input { cursor: pointer; }
        .selected-item { background-color: #e7f1ff !important; border-color: #0d6efd !important; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-flask"></i> Inventory Lab</a>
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
                <!-- User Sidebar -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-user-circle"></i> User Menu</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li class="list-group-item active"><a href="pinjam.php" class="text-white"><i class="fas fa-hand-paper"></i> Ajukan Pinjam</a></li>
                            <li class="list-group-item"><a href="history.php"><i class="fas fa-history"></i> History</a></li>
                            <?php if ($_SESSION['role'] == 'asisten'): ?>
                            <li class="list-group-item"><a href="../admin/peminjaman.php"><i class="fas fa-tasks"></i> Manage Peminjaman</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-pie"></i> Stats Peminjaman</h6>
                        <?php
                        $user_id = $_SESSION['user_id'];
                        $stats_query = "SELECT 
                            SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as waiting,
                            SUM(CASE WHEN status IN ('disetujui', 'dipinjam', 'terlambat') THEN 1 ELSE 0 END) as active,
                            SUM(CASE WHEN status = 'dikembalikan' THEN 1 ELSE 0 END) as returned,
                            SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as rejected
                            FROM peminjaman WHERE user_id = '$user_id'";
                        $stats_result = mysqli_query($koneksi, $stats_query);
                        $stats = mysqli_fetch_assoc($stats_result);
                        ?>
                        <div class="mt-2">
                            <span class="badge bg-warning p-2 m-1 d-block mb-2">⏳ Menunggu: <?php echo $stats['waiting']; ?></span>
                            <span class="badge bg-primary p-2 m-1 d-block mb-2">📦 Aktif: <?php echo $stats['active']; ?></span>
                            <span class="badge bg-success p-2 m-1 d-block mb-2">✅ Selesai: <?php echo $stats['returned']; ?></span>
                            <span class="badge bg-danger p-2 m-1 d-block">❌ Ditolak: <?php echo $stats['rejected']; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Tips -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6><i class="fas fa-lightbulb"></i> Tips</h6>
                        <ul class="list-unstyled mb-0">
                            <li><small><i class="fas fa-check text-success"></i> Cek stok sebelum pinjam</small></li>
                            <li><small><i class="fas fa-check text-success"></i> Isi keperluan dengan jelas</small></li>
                            <li><small><i class="fas fa-check text-success"></i> Perhatikan tanggal kembali</small></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Success/Error Messages -->
                <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Pengajuan Berhasil!</h5>
                            <p class="mb-1"><?php echo $success; ?></p>
                            <small>
                                <i class="fas fa-info-circle"></i> 
                                Status: <span class="badge bg-warning">Menunggu Approval</span>
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1">Pengajuan Gagal!</h5>
                            <p class="mb-0"><?php echo $error; ?></p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Main Loan Form -->
                <div class="card loan-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-hand-paper"></i> Form Pengajuan Peminjaman Barang</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="loanForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="barang_id" class="form-label"><i class="fas fa-box"></i> Pilih Barang *</label>
                                        <select class="form-select" id="barang_id" name="barang_id" required onchange="updateStockInfo()">
                                            <option value="">-- Pilih Barang --</option>
                                            <?php while ($barang = mysqli_fetch_assoc($barang_result)): 
                                                $stock_class = ($barang['stok'] <= $barang['stok_minimum']) ? 'low-stock-badge' : 'available-badge';
                                            ?>
                                            <option value="<?php echo $barang['id']; ?>" 
                                                    data-stock="<?php echo $barang['stok']; ?>"
                                                    data-minimum="<?php echo $barang['stok_minimum']; ?>"
                                                    data-kode="<?php echo htmlspecialchars($barang['kode_barang']); ?>"
                                                    data-kategori="<?php echo htmlspecialchars($barang['nama_kategori']); ?>">
                                                <?php echo htmlspecialchars($barang['nama_barang']); ?> 
                                                <span class="badge <?php echo $stock_class; ?> float-end">
                                                    Stok: <?php echo $barang['stok']; ?>
                                                </span>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <div id="stockInfo" class="form-text mt-1"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="jumlah" class="form-label"><i class="fas fa-layer-group"></i> Jumlah *</label>
                                        <input type="number" class="form-control" id="jumlah" name="jumlah" 
                                               min="1" max="20" value="1" required oninput="validateQuantity()">
                                        <div class="form-text">Maksimal 20 item per peminjaman</div>
                                        <div id="quantityError" class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="keperluan" class="form-label"><i class="fas fa-file-alt"></i> Keperluan *</label>
                                        <textarea class="form-control" id="keperluan" name="keperluan" 
                                                  rows="3" placeholder="Contoh: Untuk praktikum fisika dasar, penelitian skripsi, dll..." 
                                                  required></textarea>
                                        <div class="form-text">Jelaskan secara detail kebutuhan peminjaman</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tgl_pinjam" class="form-label"><i class="fas fa-calendar-plus"></i> Tanggal Pinjam *</label>
                                        <input type="text" class="form-control date-input" id="tgl_pinjam" 
                                               name="tgl_pinjam" required readonly>
                                        <div class="form-text">Hari ini otomatis terpilih</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="tgl_rencana_kembali" class="form-label"><i class="fas fa-calendar-check"></i> Rencana Kembali *</label>
                                        <input type="text" class="form-control date-input" id="tgl_rencana_kembali" 
                                               name="tgl_rencana_kembali" required readonly>
                                        <div class="form-text">Maksimal 14 hari dari tanggal pinjam</div>
                                    </div>
                                    
                                    <!-- Loan Summary -->
                                    <div class="card mt-3">
                                        <div class="card-header bg-light">
                                            <h6 class="mb-0"><i class="fas fa-receipt"></i> Ringkasan Peminjaman</h6>
                                        </div>
                                        <div class="card-body">
                                            <div id="loanSummary">
                                                <div class="text-center text-muted py-3">
                                                    <i class="fas fa-box-open fa-2x mb-2"></i>
                                                    <p class="mb-0">Pilih barang terlebih dahulu</p>
                                                </div>
                                            </div>
                                            <hr>
                                            <div class="alert alert-info mb-0">
                                                <small>
                                                    <i class="fas fa-info-circle"></i> 
                                                    <strong>Syarat & Ketentuan:</strong>
                                                    <ul class="mb-0 mt-1 ps-3">
                                                        <li>Barang harus digunakan sesuai keperluan</li>
                                                        <li>Dikembalikan dalam kondisi baik</li>
                                                        <li>Keterlambatan dikenakan denda</li>
                                                    </ul>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <a href="dashboard.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <i class="fas fa-paper-plane"></i> Ajukan Peminjaman
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Available Items -->
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-box-open"></i> Barang Tersedia untuk Dipinjam</h5>
                        <span class="badge bg-primary">
                            <i class="fas fa-filter"></i> Menampilkan barang dengan stok > 0
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row" id="availableItems">
                            <?php 
                            mysqli_data_seek($barang_result, 0);
                            $counter = 0;
                            while ($barang = mysqli_fetch_assoc($barang_result)): 
                                $stock_class = ($barang['stok'] <= $barang['stok_minimum']) ? 'bg-warning' : 'bg-success';
                                $stock_text = ($barang['stok'] <= $barang['stok_minimum']) ? 'Stok Rendah' : 'Tersedia';
                            ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100 item-card" data-id="<?php echo $barang['id']; ?>">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <h6 class="card-title mb-1"><?php echo htmlspecialchars($barang['nama_barang']); ?></h6>
                                            <span class="badge <?php echo $stock_class; ?>">
                                                <?php echo $barang['stok']; ?>
                                            </span>
                                        </div>
                                        <p class="card-text mb-2">
                                            <small class="text-muted"><?php echo htmlspecialchars($barang['kode_barang']); ?></small><br>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($barang['nama_kategori']); ?></span>
                                        </p>
                                        <div class="d-grid">
                                            <button class="btn btn-outline-primary btn-sm select-item-btn">
                                                <i class="fas fa-hand-point-right"></i> Pilih Barang Ini
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent border-top-0 pt-0">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Min. stok: <?php echo $barang['stok_minimum']; ?> | 
                                            Status: <span class="text-<?php echo ($barang['stok'] <= $barang['stok_minimum']) ? 'warning' : 'success'; ?>">
                                                <?php echo $stock_text; ?>
                                            </span>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <?php 
                            $counter++;
                            if ($counter >= 9) break; // Limit to 9 items for better UI
                            endwhile; 
                            
                            if ($counter == 0): ?>
                            <div class="col-12 text-center py-5">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <h5>Tidak ada barang tersedia</h5>
                                <p class="text-muted">Semua barang sedang tidak tersedia untuk dipinjam</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
    <script>
        // Initialize date pickers
        const today = new Date();
        const maxReturnDate = new Date();
        maxReturnDate.setDate(today.getDate() + 14); // 14 days max
        
        flatpickr("#tgl_pinjam", {
            dateFormat: "Y-m-d",
            minDate: "today",
            defaultDate: "today",
            locale: "id",
            onChange: function(selectedDates, dateStr) {
                // Update min date for return date
                returnPicker.set('minDate', dateStr);
                
                // Auto-set return date 3 days after if not set
                if (!document.getElementById('tgl_rencana_kembali').value) {
                    const returnDate = new Date(selectedDates[0]);
                    returnDate.setDate(returnDate.getDate() + 3);
                    returnPicker.setDate(returnDate);
                }
            }
        });
        
        const returnPicker = flatpickr("#tgl_rencana_kembali", {
            dateFormat: "Y-m-d",
            minDate: "today",
            defaultDate: new Date().fp_incr(3), // 3 days from today
            maxDate: maxReturnDate, // Max 14 days
            locale: "id"
        });
        
        // Update stock info when barang is selected
        function updateStockInfo() {
            const select = document.getElementById('barang_id');
            const selectedOption = select.options[select.selectedIndex];
            const stockInfo = document.getElementById('stockInfo');
            const loanSummary = document.getElementById('loanSummary');
            
            if (selectedOption.value) {
                const stock = parseInt(selectedOption.getAttribute('data-stock'));
                const minimum = parseInt(selectedOption.getAttribute('data-minimum'));
                const kode = selectedOption.getAttribute('data-kode');
                const kategori = selectedOption.getAttribute('data-kategori');
                const name = selectedOption.text.split('Stok:')[0].trim();
                
                // Update stock info
                let stockMessage = `<i class="fas fa-boxes"></i> Stok tersedia: <strong>${stock} unit</strong>`;
                if (stock <= minimum) {
                    stockMessage += ` <span class="badge bg-warning"><i class="fas fa-exclamation-triangle"></i> Stok Rendah!</span>`;
                }
                if (stock <= 0) {
                    stockMessage = `<span class="text-danger"><i class="fas fa-times-circle"></i> Stok habis!</span>`;
                }
                stockInfo.innerHTML = stockMessage;
                
                // Update loan summary
                const quantity = document.getElementById('jumlah').value || 1;
                const pinjamDate = document.getElementById('tgl_pinjam').value;
                const kembaliDate = document.getElementById('tgl_rencana_kembali').value;
                
                let statusBadge = 'bg-success';
                let statusText = 'Tersedia';
                if (stock <= 0) {
                    statusBadge = 'bg-danger';
                    statusText = 'Habis';
                } else if (stock <= minimum) {
                    statusBadge = 'bg-warning';
                    statusText = 'Terbatas';
                }
                
                loanSummary.innerHTML = `
                    <div class="loan-summary-details">
                        <p><strong><i class="fas fa-box"></i> Barang:</strong> ${name}</p>
                        <p><strong><i class="fas fa-barcode"></i> Kode:</strong> ${kode}</p>
                        <p><strong><i class="fas fa-tag"></i> Kategori:</strong> ${kategori}</p>
                        <hr>
                        <div class="row">
                            <div class="col-6">
                                <p><strong><i class="fas fa-layer-group"></i> Jumlah:</strong><br>
                                <span class="badge bg-primary fs-6">${quantity}</span></p>
                            </div>
                            <div class="col-6">
                                <p><strong><i class="fas fa-warehouse"></i> Stok:</strong><br>
                                <span class="badge ${statusBadge} fs-6">${stock}</span></p>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-6">
                                <p><strong><i class="fas fa-calendar-plus"></i> Pinjam:</strong><br>
                                <small>${pinjamDate || 'Belum dipilih'}</small></p>
                            </div>
                            <div class="col-6">
                                <p><strong><i class="fas fa-calendar-check"></i> Kembali:</strong><br>
                                <small>${kembaliDate || 'Belum dipilih'}</small></p>
                            </div>
                        </div>
                        <div class="alert ${stock <= minimum ? 'alert-warning' : 'alert-success'} mt-2 mb-0">
                            <small>
                                <i class="fas ${stock <= minimum ? 'fa-exclamation-triangle' : 'fa-check-circle'}"></i>
                                Status: <strong>${statusText}</strong>
                            </small>
                        </div>
                    </div>
                `;
            } else {
                stockInfo.innerHTML = '';
                loanSummary.innerHTML = `
                    <div class="text-center text-muted py-3">
                        <i class="fas fa-box-open fa-2x mb-2"></i>
                        <p class="mb-0">Pilih barang terlebih dahulu</p>
                    </div>
                `;
            }
            validateQuantity();
        }
        
        // Validate quantity input
        function validateQuantity() {
            const select = document.getElementById('barang_id');
            const quantityInput = document.getElementById('jumlah');
            const submitBtn = document.getElementById('submitBtn');
            const quantityError = document.getElementById('quantityError');
            
            if (select.value) {
                const stock = parseInt(select.options[select.selectedIndex].getAttribute('data-stock'));
                const quantity = parseInt(quantityInput.value) || 0;
                const maxQuantity = 20;
                
                quantityInput.classList.remove('is-invalid');
                quantityError.textContent = '';
                
                if (quantity < 1) {
                    quantityInput.classList.add('is-invalid');
                    quantityError.textContent = 'Jumlah minimal 1';
                    submitBtn.disabled = true;
                } else if (quantity > maxQuantity) {
                    quantityInput.classList.add('is-invalid');
                    quantityError.textContent = `Maksimal ${maxQuantity} item per peminjaman`;
                    submitBtn.disabled = true;
                } else if (quantity > stock) {
                    quantityInput.classList.add('is-invalid');
                    quantityError.textContent = `Jumlah melebihi stok! Maksimal: ${stock}`;
                    submitBtn.disabled = true;
                } else {
                    submitBtn.disabled = false;
                }
            } else {
                submitBtn.disabled = true;
            }
        }
        
        // Quick select from available items
        document.addEventListener('DOMContentLoaded', function() {
            // Item card selection
            document.querySelectorAll('.item-card').forEach(card => {
                const selectBtn = card.querySelector('.select-item-btn');
                const itemId = card.getAttribute('data-id');
                
                selectBtn.addEventListener('click', function() {
                    // Update dropdown selection
                    document.getElementById('barang_id').value = itemId;
                    updateStockInfo();
                    
                    // Highlight selected card
                    document.querySelectorAll('.item-card').forEach(c => {
                        c.classList.remove('selected-item');
                        c.querySelector('.select-item-btn').classList.remove('btn-primary');
                        c.querySelector('.select-item-btn').classList.add('btn-outline-primary');
                    });
                    
                    card.classList.add('selected-item');
                    selectBtn.classList.remove('btn-outline-primary');
                    selectBtn.classList.add('btn-primary');
                    selectBtn.innerHTML = '<i class="fas fa-check"></i> Terpilih';
                    
                    // Scroll to form smoothly
                    document.getElementById('barang_id').scrollIntoView({ 
                        behavior: 'smooth',
                        block: 'center'
                    });
                });
            });
            
            // Initialize
            updateStockInfo();
            
            // Auto-hide alerts after 8 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 8000);
        });
        
        // Form submission validation
        document.getElementById('loanForm').addEventListener('submit', function(e) {
            const keperluan = document.getElementById('keperluan').value.trim();
            if (keperluan.length < 10) {
                e.preventDefault();
                alert('Mohon isi keperluan dengan lebih detail (minimal 10 karakter)');
                document.getElementById('keperluan').focus();
            }
        });
    </script>
</body>
</html>