<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        <h2><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h2>
        
        <!-- Statistics Cards -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-box"></i> Total Barang</h5>
                        <?php
                        $query = "SELECT COUNT(*) as total FROM barang";
                        $result = mysqli_query($koneksi, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo "<h3>" . $row['total'] . "</h3>";
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-handshake"></i> Barang Dipinjam</h5>
                        <?php
                        $query = "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'dipinjam'";
                        $result = mysqli_query($koneksi, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo "<h3>" . $row['total'] . "</h3>";
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-clock"></i> Menunggu Approval</h5>
                        <?php
                        $query = "SELECT COUNT(*) as total FROM peminjaman WHERE status = 'menunggu'";
                        $result = mysqli_query($koneksi, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo "<h3>" . $row['total'] . "</h3>";
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-users"></i> Total Users</h5>
                        <?php
                        $query = "SELECT COUNT(*) as total FROM users";
                        $result = mysqli_query($koneksi, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo "<h3>" . $row['total'] . "</h3>";
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <a href="barang.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Barang</a>
                            <a href="barang_list.php" class="btn btn-info"><i class="fas fa-list"></i> Lihat Barang</a>
                            <a href="peminjaman.php" class="btn btn-success"><i class="fas fa-handshake"></i> Peminjaman</a>
                            <a href="users.php" class="btn btn-warning"><i class="fas fa-users"></i> Users</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 🚨 STOK ALERT SECTION - INI YANG DITAMBAHKAN 🚨 -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5><i class="fas fa-exclamation-triangle"></i> Stok Alert System</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Query untuk barang dengan stok rendah
                        $alert_query = "SELECT b.*, k.nama_kategori 
                                       FROM barang b 
                                       LEFT JOIN kategori k ON b.kategori_id = k.id 
                                       WHERE b.stok <= b.stok_minimum 
                                       ORDER BY b.stok ASC";
                        $alert_result = mysqli_query($koneksi, $alert_query);
                        $alert_count = mysqli_num_rows($alert_result);
                        
                        if ($alert_count > 0): ?>
                            <!-- Warning Alert -->
                            <div class="alert alert-warning alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                <strong>PERHATIAN!</strong> Ada <strong><?php echo $alert_count; ?> barang</strong> dengan stok rendah atau habis!
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            
                            <!-- Low Stock Table -->
                            <div class="table-responsive">
                                <table class="table table-hover table-sm">
                                    <thead class="table-danger">
                                        <tr>
                                            <th>#</th>
                                            <th>Barang</th>
                                            <th>Kategori</th>
                                            <th>Stok Tersisa</th>
                                            <th>Stok Minimum</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $counter = 1;
                                        while ($alert = mysqli_fetch_assoc($alert_result)): 
                                            $status = '';
                                            $badge_class = '';
                                            
                                            if ($alert['stok'] == 0) {
                                                $status = 'HABIS';
                                                $badge_class = 'bg-dark';
                                            } elseif ($alert['stok'] <= $alert['stok_minimum']) {
                                                $status = 'KRITIS';
                                                $badge_class = 'bg-danger';
                                            } else {
                                                $status = 'RENDAH';
                                                $badge_class = 'bg-warning';
                                            }
                                        ?>
                                        <tr>
                                            <td><?php echo $counter++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($alert['nama_barang']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($alert['kode_barang']); ?></small>
                                            </td>
                                            <td><span class="badge bg-info"><?php echo htmlspecialchars($alert['nama_kategori']); ?></span></td>
                                            <td>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo $alert['stok']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $alert['stok_minimum']; ?></td>
                                            <td>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo $status; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="barang_edit.php?id=<?php echo $alert['id']; ?>" 
                                                   class="btn btn-warning btn-sm" 
                                                   title="Restock Barang">
                                                    <i class="fas fa-boxes"></i> Restock
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Summary -->
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Rekomendasi:</strong> Segera lakukan restock untuk barang-barang di atas.
                            </div>
                            
                        <?php else: ?>
                            <!-- All Good Message -->
                            <div class="alert alert-success">
                                <div class="text-center py-3">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                    <h5>Stok Semua Barang Aman!</h5>
                                    <p class="mb-0">Tidak ada barang dengan stok rendah saat ini.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Stock Statistics -->
                        <div class="row mt-4">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h6><i class="fas fa-chart-line"></i> Stok Overview</h6>
                                        <?php
                                        $total_items = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang"))['total'];
                                        $low_stock = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang WHERE stok <= stok_minimum AND stok > 0"))['total'];
                                        $out_of_stock = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM barang WHERE stok = 0"))['total'];
                                        $good_stock = $total_items - $low_stock - $out_of_stock;
                                        ?>
                                        <div class="mt-3">
                                            <span class="badge bg-success p-2 m-1">Aman: <?php echo $good_stock; ?></span>
                                            <span class="badge bg-warning p-2 m-1">Rendah: <?php echo $low_stock; ?></span>
                                            <span class="badge bg-danger p-2 m-1">Habis: <?php echo $out_of_stock; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-body">
                                        <h6><i class="fas fa-lightbulb"></i> Tips Management Stok</h6>
                                        <ul class="list-group list-group-flush">
                                            <li class="list-group-item">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                Setel stok minimum yang realistis berdasarkan penggunaan
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                Lakukan restock sebelum stok mencapai level minimum
                                            </li>
                                            <li class="list-group-item">
                                                <i class="fas fa-check-circle text-success me-2"></i>
                                                Pantau laporan stok secara berkala
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- 🚨 END OF STOK ALERT SECTION 🚨 -->
        
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alert after 10 seconds
        setTimeout(function() {
            var alert = document.querySelector('.alert-dismissible');
            if (alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 10000);
    </script>
</body>
</html>