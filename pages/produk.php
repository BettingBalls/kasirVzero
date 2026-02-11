<?php
include 'includes/db.php';

$error = '';
$success = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Handle DELETE
if ($action == 'delete' && $id) {
    if ($conn->query("DELETE FROM produk WHERE id_produk = $id")) {
        $success = 'Produk berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus produk!';
    }
}

// Handle ADD/EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_produk = trim($_POST['nama_produk']);
    $id_kategori = trim($_POST['id_kategori']);
    $harga = trim($_POST['harga']);
    $stok = trim($_POST['stok']);

    if (empty($nama_produk) || empty($id_kategori) || empty($harga) || empty($stok)) {
        $error = 'Semua field harus diisi!';
    } else {
        if (isset($_POST['id_produk']) && !empty($_POST['id_produk'])) {
            // UPDATE
            $id_produk = $_POST['id_produk'];
            if ($conn->query("UPDATE produk SET nama_produk = '$nama_produk', id_kategori = $id_kategori, harga = $harga, stok = $stok WHERE id_produk = $id_produk")) {
                header("Location: index.php?page=produk");
                exit();
            } else {
                $error = 'Gagal mengupdate produk!';
            }
        } else {
            // INSERT
            if ($conn->query("INSERT INTO produk (nama_produk, id_kategori, harga, stok) VALUES ('$nama_produk', $id_kategori, $harga, $stok)")) {
                header("Location: index.php?page=produk");
                exit();
            } else {
                $error = 'Gagal menambahkan produk!';
            }
        }
    }
}

// Get products
$result = $conn->query("SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON p.id_kategori = k.id_kategori ORDER BY p.id_produk DESC");

// Get categories
$kategori_result = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Get data for edit form
$edit_data = null;
if ($action == 'edit' && $id) {
    $edit_data = $conn->query("SELECT * FROM produk WHERE id_produk = $id")->fetch_assoc();
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Manajemen Produk</h5>
    </div>
    <div class="card-body">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" class="mb-4">
            <?php if ($edit_data): ?>
                <input type="hidden" name="id_produk" value="<?php echo $edit_data['id_produk']; ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="nama_produk" class="form-label">Nama Produk</label>
                        <input type="text" class="form-control" id="nama_produk" name="nama_produk" 
                            value="<?php echo $edit_data ? $edit_data['nama_produk'] : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="id_kategori" class="form-label">Kategori</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            while($row = $kategori_result->fetch_assoc()):
                            ?>
                            <option value="<?php echo $row['id_kategori']; ?>" 
                                <?php echo $edit_data && $edit_data['id_kategori'] == $row['id_kategori'] ? 'selected' : ''; ?>>
                                <?php echo $row['nama_kategori']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="harga" class="form-label">Harga</label>
                        <input type="number" class="form-control" id="harga" name="harga" 
                            value="<?php echo $edit_data ? $edit_data['harga'] : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label for="stok" class="form-label">Stok</label>
                        <input type="number" class="form-control" id="stok" name="stok" 
                            value="<?php echo $edit_data ? $edit_data['stok'] : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-save"></i> <?php echo $edit_data ? 'Update' : 'Tambah'; ?>
                        </button>
                    </div>
                </div>
            </div>

            <?php if ($edit_data): ?>
                <a href="index.php?page=produk" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </form>

        <hr>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result->num_rows > 0):
                        while($row = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $row['id_produk']; ?></td>
                        <td><?php echo $row['nama_produk']; ?></td>
                        <td><?php echo $row['nama_kategori']; ?></td>
                        <td>Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></td>
                        <td>
                            <?php 
                            if ($row['stok'] > 0) {
                                echo '<span class="badge badge-success">' . $row['stok'] . '</span>';
                            } else {
                                echo '<span class="badge badge-danger">Habis</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <a href="index.php?page=produk&action=edit&id=<?php echo $row['id_produk']; ?>" 
                                   class="btn btn-sm btn-warning text-white">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="index.php?page=produk&action=delete&id=<?php echo $row['id_produk']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   onclick="return confirm('Yakin ingin menghapus?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">Tidak ada data produk</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
