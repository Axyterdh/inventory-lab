<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Fix missing foto in database
$fix_foto_query = "UPDATE barang SET foto = 'default.jpg' WHERE foto IS NULL OR foto = '' OR foto NOT LIKE '%.%'";
mysqli_query($koneksi, $fix_foto_query);

// Handle delete
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['delete']);
    $query = "DELETE FROM barang WHERE id = '$id'";
    mysqli_query($koneksi, $query);
    header("Location: barang_list.php?success=1");
    exit();
}

// Handle search
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$kategori_filter = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';

// Build query
$query = "SELECT b.*, k.nama_kategori FROM barang b LEFT JOIN kategori k ON b.kategori_id = k.id WHERE 1=1";

if ($search) {
    $query .= " AND (b.nama_barang LIKE '%$search%' OR b.kode_barang LIKE '%$search%' OR b.deskripsi LIKE '%$search%')";
}

if ($kategori_filter) {
    $query .= " AND b.kategori_id = '$kategori_filter'";
}

$query .= " ORDER BY b.nama_barang ASC";
$result = mysqli_query($koneksi, $query);

// Get categories for filter
$kategori_query = "SELECT * FROM kategori";
$kategori_result = mysqli_query($koneksi, $kategori_query);

// 🚨 Get low stock count for alert
$low_stock_query = "SELECT COUNT(*) as total FROM barang WHERE stok <= stok_minimum";
$low_stock_result = mysqli_query($koneksi, $low_stock_query);
$low_stock_count = mysqli_fetch_assoc($low_stock_result)['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .table-img { width: 50px; height: 50px; object-fit: cover; border-radius: 5px; border: 1px solid #dee2e6; }
        .stat-card { border-radius: 8px; margin-bottom: 15px; }
        .stat-card h3 { margin: 0; font-weight: bold; }
        .stock-alert { 
            animation: pulse 2s infinite;
            border-left: 5px solid #dc3545 !important;
        }
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.8; }
            100% { opacity: 1; }
        }
        .low-stock-row { background-color: #fff3cd !important; }
        .out-of-stock-row { background-color: #f8d7da !important; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><i class="fas fa-flask"></i> Inventory Lab</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3"><i class="fas fa-user"></i> <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2">
                <div class="card">
                    <div class="card-header bg-primary text-white"><h6 class="mb-0"><i class="fas fa-bars"></i> Menu Admin</h6></div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                            <a href="barang.php" class="list-group-item list-group-item-action"><i class="fas fa-plus-circle"></i> Tambah Barang</a>
                            <a href="barang_list.php" class="list-group-item list-group-item-action active"><i class="fas fa-boxes"></i> Daftar Barang</a>
                            <a href="peminjaman.php" class="list-group-item list-group-item-action"><i class="fas fa-handshake"></i> Peminjaman</a>
                            <a href="users.php" class="list-group-item list-group-item-action"><i class="fas fa-users"></i> Users</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-9 col-lg-10">
                <!-- Success Message -->
                <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-check-circle"></i> Barang berhasil dihapus!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- 🚨 STOCK ALERT NOTIFICATION - INI YANG DITAMBAHKAN 🚨 -->
                <?php if ($low_stock_count > 0): ?>
                <div class="alert alert-warning alert-dismissible fade show mt-3 stock-alert" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>
                            <h5 class="alert-heading mb-1"><i class="fas fa-bell"></i> Stok Alert!</h5>
                            <p class="mb-1">Ada <strong><?php echo $low_stock_count; ?> barang</strong> dengan stok rendah atau habis.</p>
                            <small class="d-block">
                                <i class="fas fa-lightbulb"></i> 
                                <a href="#low-stock-section" class="alert-link">Scroll ke bawah</a> untuk melihat detail barang yang perlu restock.
                            </small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-boxes"></i> Daftar Barang</h2>
                    <a href="barang.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Barang Baru</a>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-6"><div class="input-group"><span class="input-group-text"><i class="fas fa-search"></i></span><input type="text" class="form-control" name="search" placeholder="Cari barang..." value="<?php echo htmlspecialchars($search); ?>"></div></div>
                            <div class="col-md-4">
                                <select class="form-select" name="kategori">
                                    <option value="">Semua Kategori</option>
                                    <?php mysqli_data_seek($kategori_result, 0); while ($kategori = mysqli_fetch_assoc($kategori_result)): ?>
                                    <option value="<?php echo $kategori['id']; ?>" <?php echo ($kategori_filter == $kategori['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kategori['nama_kategori']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Filter</button></div>
                        </form>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4"><div class="card text-white bg-primary stat-card"><div class="card-body"><h6><i class="fas fa-box"></i> Total Barang</h6><?php $total_query = "SELECT COUNT(*) as total FROM barang"; $total_result = mysqli_query($koneksi, $total_query); $total = mysqli_fetch_assoc($total_result); ?><h3><?php echo $total['total']; ?></h3></div></div></div>
                    <div class="col-md-4"><div class="card text-white bg-warning stat-card"><div class="card-body"><h6><i class="fas fa-exclamation-triangle"></i> Stok Rendah</h6><?php $low_query = "SELECT COUNT(*) as total FROM barang WHERE stok <= stok_minimum"; $low_result = mysqli_query($koneksi, $low_query); $low = mysqli_fetch_assoc($low_result); ?><h3><?php echo $low['total']; ?></h3></div></div></div>
                    <div class="col-md-4"><div class="card text-white bg-success stat-card"><div class="card-body"><h6><i class="fas fa-check-circle"></i> Stok Aman</h6><?php $safe_query = "SELECT COUNT(*) as total FROM barang WHERE stok > stok_minimum"; $safe_result = mysqli_query($koneksi, $safe_query); $safe = mysqli_fetch_assoc($safe_result); ?><h3><?php echo $safe['total']; ?></h3></div></div></div>
                </div>

                <!-- 🚨 LOW STOCK SECTION - INI YANG DITAMBAHKAN 🚨 -->
                <?php if ($low_stock_count > 0): ?>
                <div class="card border-danger mb-4" id="low-stock-section">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-exclamation-circle"></i> Barang dengan Stok Rendah</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead class="table-danger">
                                    <tr>
                                        <th>#</th>
                                        <th>Barang</th>
                                        <th>Kategori</th>
                                        <th>Stok Tersisa</th>
                                        <th>Stok Minimum</th>
                                        <th>Kekurangan</th>
                                        <th>Prioritas</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Get low stock items
                                    $low_stock_items_query = "SELECT b.*, k.nama_kategori 
                                                             FROM barang b 
                                                             LEFT JOIN kategori k ON b.kategori_id = k.id 
                                                             WHERE b.stok <= b.stok_minimum 
                                                             ORDER BY (b.stok_minimum - b.stok) DESC";
                                    $low_stock_items_result = mysqli_query($koneksi, $low_stock_items_query);
                                    $priority = 1;
                                    
                                    while ($low_item = mysqli_fetch_assoc($low_stock_items_result)): 
                                        $shortage = $low_item['stok_minimum'] - $low_item['stok'];
                                        $priority_class = ($low_item['stok'] == 0) ? 'bg-dark' : 'bg-danger';
                                    ?>
                                    <tr class="<?php echo ($low_item['stok'] == 0) ? 'out-of-stock-row' : 'low-stock-row'; ?>">
                                        <td><?php echo $priority++; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($low_item['nama_barang']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($low_item['kode_barang']); ?></small>
                                        </td>
                                        <td><span class="badge bg-info"><?php echo htmlspecialchars($low_item['nama_kategori']); ?></span></td>
                                        <td>
                                            <span class="badge <?php echo $priority_class; ?>">
                                                <?php echo $low_item['stok']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $low_item['stok_minimum']; ?></td>
                                        <td>
                                            <span class="badge bg-warning">
                                                <?php echo ($shortage > 0) ? "+{$shortage}" : "0"; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($low_item['stok'] == 0): ?>
                                                <span class="badge bg-dark">URGENT</span>
                                            <?php elseif ($shortage >= $low_item['stok_minimum']): ?>
                                                <span class="badge bg-danger">HIGH</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">MEDIUM</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="barang_edit.php?id=<?php echo $low_item['id']; ?>" 
                                               class="btn btn-warning btn-sm" 
                                               title="Restock">
                                                <i class="fas fa-boxes"></i> Restock
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-info mt-3 mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Tips:</strong> Urutan prioritas berdasarkan jumlah kekurangan stok. Barang dengan stok 0 mendapat prioritas tertinggi.
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <!-- 🚨 END LOW STOCK SECTION 🚨 -->

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Semua Barang</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark"><tr><th width="80">Foto</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Stok</th><th>Lokasi</th><th width="120">Aksi</th></tr></thead>
                                <tbody>
                                    <?php 
                                    mysqli_data_seek($result, 0); // Reset result pointer
                                    if (mysqli_num_rows($result) > 0): ?>
                                        <?php while ($barang = mysqli_fetch_assoc($result)): 
                                            // Ensure foto path is valid
                                            $foto_path = '../uploads/barang/' . $barang['foto'];
                                            if (!file_exists($foto_path) || empty($barang['foto'])) {
                                                $barang['foto'] = 'default.jpg';
                                            }
                                            
                                            // Determine row class based on stock
                                            $row_class = '';
                                            if ($barang['stok'] == 0) {
                                                $row_class = 'out-of-stock-row';
                                            } elseif ($barang['stok'] <= $barang['stok_minimum']) {
                                                $row_class = 'low-stock-row';
                                            }
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td><img src="../uploads/barang/<?php echo htmlspecialchars($barang['foto']); ?>" alt="<?php echo htmlspecialchars($barang['nama_barang']); ?>" class="table-img" onerror="this.src='../uploads/barang/default.jpg'"></td>
                                            <td><strong><?php echo htmlspecialchars($barang['kode_barang']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($barang['nama_barang']); ?></td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($barang['nama_kategori']); ?></span></td>
                                            <td>
                                                <?php if ($barang['stok'] <= $barang['stok_minimum']): ?>
                                                    <span class="badge bg-danger"><?php echo $barang['stok']; ?> (Low!)</span>
                                                <?php elseif ($barang['stok'] <= $barang['stok_minimum'] * 2): ?>
                                                    <span class="badge bg-warning"><?php echo $barang['stok']; ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-success"><?php echo $barang['stok']; ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($barang['lokasi']); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm"><a href="barang_edit.php?id=<?php echo $barang['id']; ?>" class="btn btn-warning" title="Edit"><i class="fas fa-edit"></i></a><a href="?delete=<?php echo $barang['id']; ?>" class="btn btn-danger" title="Hapus" onclick="return confirm('Hapus barang <?php echo addslashes($barang['nama_barang']); ?>?')"><i class="fas fa-trash"></i></a><a href="barang_detail.php?id=<?php echo $barang['id']; ?>" class="btn btn-info" title="Detail"><i class="fas fa-eye"></i></a></div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center py-5"><div class="text-muted"><i class="fas fa-box-open fa-3x mb-3"></i><h5>Tidak ada barang ditemukan</h5><p class="mb-0">Mulai dengan menambahkan barang pertama</p><a href="barang.php" class="btn btn-primary mt-3"><i class="fas fa-plus"></i> Tambah Barang</a></div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        setTimeout(function(){
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                new bootstrap.Alert(alert).close();
            });
        }, 8000);
        
        // Scroll to low stock section if alert is clicked
        document.addEventListener('DOMContentLoaded', function() {
            var alertLink = document.querySelector('.alert-link');
            if (alertLink) {
                alertLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('low-stock-section').scrollIntoView({ 
                        behavior: 'smooth' 
                    });
                });
            }
        });
    </script>
</body>
</html>