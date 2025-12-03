<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

$id = mysqli_real_escape_string($koneksi, $_GET['id']);
$query = "SELECT b.*, k.nama_kategori FROM barang b 
          LEFT JOIN kategori k ON b.kategori_id = k.id 
          WHERE b.id = '$id'";
$result = mysqli_query($koneksi, $query);
$barang = mysqli_fetch_assoc($result);

if (!$barang) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? "barang_list.php" : "../pages/dashboard.php"));
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Barang - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Inventory Lab</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Halo, <?php echo $_SESSION['nama_lengkap']; ?>
                </span>
                <a class="nav-link" href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Detail Barang</h5>
                <a href="<?php echo ($_SESSION['role'] == 'admin') ? 'barang_list.php' : '../pages/dashboard.php'; ?>" 
                   class="btn btn-secondary btn-sm">
                    Kembali
                </a>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h3><?php echo $barang['nama_barang']; ?></h3>
                        <p class="text-muted">Kode: <?php echo $barang['kode_barang']; ?></p>
                        
                        <div class="mb-3">
                            <span class="badge bg-info"><?php echo $barang['nama_kategori']; ?></span>
                            <span class="badge <?php echo ($barang['stok'] <= $barang['stok_minimum']) ? 'bg-danger' : 'bg-success'; ?>">
                                Stok: <?php echo $barang['stok']; ?>
                            </span>
                        </div>
                        
                        <p><strong>Deskripsi:</strong></p>
                        <p><?php echo nl2br($barang['deskripsi']); ?></p>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <p><strong>Lokasi:</strong> <?php echo $barang['lokasi']; ?></p>
                                <p><strong>Stok Minimum:</strong> <?php echo $barang['stok_minimum']; ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Dibuat:</strong> <?php echo $barang['created_at']; ?></p>
                                <p><strong>Update Terakhir:</strong> <?php echo $barang['updated_at']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6>Status</h6>
                            </div>
                            <div class="card-body">
                                <?php if ($barang['stok'] <= 0): ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-triangle"></i> Stok Habis!
                                    </div>
                                <?php elseif ($barang['stok'] <= $barang['stok_minimum']): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-circle"></i> Stok Rendah!
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-check-circle"></i> Stok Aman
                                    </div>
                                <?php endif; ?>
                                
                                <p>Tersedia: <strong><?php echo $barang['stok']; ?> unit</strong></p>
                                
                                <?php if ($_SESSION['role'] != 'admin' && $barang['stok'] > 0): ?>
                                    <a href="../pages/pinjam.php?barang_id=<?php echo $barang['id']; ?>" 
                                       class="btn btn-primary w-100">
                                        <i class="fas fa-hand-paper"></i> Ajukan Peminjaman
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>