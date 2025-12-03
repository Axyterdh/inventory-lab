<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

require_once '../config/database.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode_barang = mysqli_real_escape_string($koneksi, $_POST['kode_barang']);
    $nama_barang = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $kategori_id = mysqli_real_escape_string($koneksi, $_POST['kategori_id']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);
    $stok_minimum = mysqli_real_escape_string($koneksi, $_POST['stok_minimum']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    
    // Handle file upload
    $foto_name = 'default.jpg';
    
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['foto']['type'], $allowed_types) && 
            $_FILES['foto']['size'] <= $max_size) {
            
            $file_ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $foto_name = 'barang_' . time() . '_' . uniqid() . '.' . $file_ext;
            $upload_path = '../uploads/barang/' . $foto_name;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                // File uploaded successfully
            } else {
                $error = "Gagal mengupload foto!";
                $foto_name = 'default.jpg';
            }
        } else {
            $error = "Format file tidak didukung atau ukuran terlalu besar!";
            $foto_name = 'default.jpg';
        }
    }
    
    if (!isset($error)) {
        $query = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, stok, stok_minimum, deskripsi, lokasi, foto) 
                  VALUES ('$kode_barang', '$nama_barang', '$kategori_id', '$stok', '$stok_minimum', '$deskripsi', '$lokasi', '$foto_name')";
        
        if (mysqli_query($koneksi, $query)) {
            $success = "Barang berhasil ditambahkan!";
        } else {
            $error = "Error: " . mysqli_error($koneksi);
        }
    }
}

// Get categories for dropdown
$kategori_query = "SELECT * FROM kategori";
$kategori_result = mysqli_query($koneksi, $kategori_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Inventory Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">Inventory Lab</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Halo, <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)
                </span>
                <a class="nav-link" href="../logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <!-- Sidebar Menu -->
                <div class="card">
                    <div class="card-header">
                        <h6>Admin Menu</h6>
                    </div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item"><a href="dashboard.php">Dashboard</a></li>
                            <li class="list-group-item active"><a href="barang.php" class="text-white">Tambah Barang</a></li>
                            <li class="list-group-item"><a href="barang_list.php">Daftar Barang</a></li>
                            <li class="list-group-item"><a href="peminjaman.php">Peminjaman</a></li>
                            <li class="list-group-item"><a href="users.php">Users</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Main Content -->
                <div class="card">
                    <div class="card-header">
                        <h5>Tambah Barang Baru</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="kode_barang" class="form-label">Kode Barang *</label>
                                        <input type="text" class="form-control" id="kode_barang" name="kode_barang" required>
                                        <small class="text-muted">Contoh: ELEC-001, GLAS-001</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="nama_barang" class="form-label">Nama Barang *</label>
                                        <input type="text" class="form-control" id="nama_barang" name="nama_barang" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="kategori_id" class="form-label">Kategori *</label>
                                        <select class="form-select" id="kategori_id" name="kategori_id" required>
                                            <option value="">Pilih Kategori</option>
                                            <?php while ($kategori = mysqli_fetch_assoc($kategori_result)): ?>
                                                <option value="<?php echo $kategori['id']; ?>">
                                                    <?php echo $kategori['nama_kategori']; ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="foto" class="form-label">Foto Barang</label>
                                        <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                                        <small class="text-muted">Ukuran maksimal 2MB. Format: JPG, PNG, JPEG</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="stok" class="form-label">Stok Awal *</label>
                                        <input type="number" class="form-control" id="stok" name="stok" min="0" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="stok_minimum" class="form-label">Stok Minimum *</label>
                                        <input type="number" class="form-control" id="stok_minimum" name="stok_minimum" min="1" required>
                                        <small class="text-muted">System akan alert jika stok mencapai ini</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="lokasi" class="form-label">Lokasi Penyimpanan</label>
                                        <input type="text" class="form-control" id="lokasi" name="lokasi" placeholder="Contoh: Rak A1, Lemari Kimia">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label">Deskripsi Barang</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" placeholder="Deskripsi detail barang..."></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Tambah Barang</button>
                                <a href="barang_list.php" class="btn btn-secondary">Lihat Daftar Barang</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>