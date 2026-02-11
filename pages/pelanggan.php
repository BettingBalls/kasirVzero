<?php
include 'includes/db.php';

$error = '';
$success = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Handle DELETE
if ($action == 'delete' && $id) {
    // Cek apakah pelanggan memiliki transaksi
    $check_transaksi = $conn->query("SELECT COUNT(*) as count FROM transaksi WHERE id_pelanggan = $id")->fetch_assoc();
    
    if ($check_transaksi['count'] > 0) {
        $error = 'Tidak dapat menghapus pelanggan! Pelanggan ini masih memiliki ' . $check_transaksi['count'] . ' transaksi.';
    } else {
        if ($conn->query("DELETE FROM pelanggan WHERE id_pelanggan = $id")) {
            $success = 'Pelanggan berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus pelanggan!';
        }
    }
}

// Handle ADD/EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $alamat = trim($_POST['alamat']);
    $phone_number = trim($_POST['phone_number']);

    if (empty($nama_pelanggan) || empty($alamat) || empty($phone_number)) {
        $error = 'Semua field harus diisi!';
    } else {
        if (isset($_POST['id_pelanggan']) && !empty($_POST['id_pelanggan'])) {
            // UPDATE
            $id_pelanggan = $_POST['id_pelanggan'];
            if ($conn->query("UPDATE pelanggan SET nama_pelanggan = '$nama_pelanggan', alamat = '$alamat', phone_number = '$phone_number' WHERE id_pelanggan = $id_pelanggan")) {
                header("Location: index.php?page=pelanggan");
                exit();
            } else {
                $error = 'Gagal mengupdate pelanggan!';
            }
        } else {
            // INSERT
            if ($conn->query("INSERT INTO pelanggan (nama_pelanggan, alamat, phone_number) VALUES ('$nama_pelanggan', '$alamat', '$phone_number')")) {
                header("Location: index.php?page=pelanggan");
                exit();
            } else {
                $error = 'Gagal menambahkan pelanggan!';
            }
        }
    }
}

// Get pelanggan
$result = $conn->query("SELECT * FROM pelanggan ORDER BY id_pelanggan DESC");

// Get data for edit form
$edit_data = null;
if ($action == 'edit' && $id) {
    $edit_data = $conn->query("SELECT * FROM pelanggan WHERE id_pelanggan = $id")->fetch_assoc();
}

// Reset result pointer if needed
if ($result) {
    $result->data_seek(0);
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Manajemen Pelanggan</h5>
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
                <input type="hidden" name="id_pelanggan" value="<?php echo $edit_data['id_pelanggan']; ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label">Nama Pelanggan</label>
                        <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" 
                            value="<?php echo $edit_data ? $edit_data['nama_pelanggan'] : ''; ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="phone_number" class="form-label">No. Telepon</label>
                        <input type="text" class="form-control" id="phone_number" name="phone_number" 
                            value="<?php echo $edit_data && isset($edit_data['phone_number']) ? $edit_data['phone_number'] : ''; ?>" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo $edit_data && isset($edit_data['alamat']) ? $edit_data['alamat'] : ''; ?></textarea>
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
                <a href="index.php?page=pelanggan" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </form>

        <hr>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Pelanggan</th>
                        <th>Alamat</th>
                        <th>No. Telepon</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result->num_rows > 0):
                        while($row = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $row['id_pelanggan']; ?></td>
                        <td><?php echo $row['nama_pelanggan']; ?></td>
                        <td><?php echo $row['alamat']; ?></td>
                        <td><?php echo isset($row['phone_number']) ? $row['phone_number'] : '-'; ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="index.php?page=pelanggan&action=edit&id=<?php echo $row['id_pelanggan']; ?>" 
                                   class="btn btn-sm btn-warning text-white">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="index.php?page=pelanggan&action=delete&id=<?php echo $row['id_pelanggan']; ?>" 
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
                        <td colspan="5" class="text-center text-muted">Tidak ada data pelanggan</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
