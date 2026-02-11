<?php
include 'includes/db.php';

$error = '';
$success = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Handle DELETE
if ($action == 'delete' && $id) {
    if ($conn->query("DELETE FROM kategori WHERE id_kategori = $id")) {
        $success = 'Kategori berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus kategori!';
    }
}

// Handle ADD/EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kategori = trim($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        $error = 'Nama kategori tidak boleh kosong!';
    } else {
        if (isset($_POST['id_kategori']) && !empty($_POST['id_kategori'])) {
            // UPDATE
            $id_kategori = $_POST['id_kategori'];
            if ($conn->query("UPDATE kategori SET nama_kategori = '$nama_kategori' WHERE id_kategori = $id_kategori")) {
                header("Location: index.php?page=kategori");
                exit();
            } else {
                $error = 'Gagal mengupdate kategori!';
            }
        } else {
            // INSERT
            if ($conn->query("INSERT INTO kategori (nama_kategori) VALUES ('$nama_kategori')")) {
                header("Location: index.php?page=kategori");
                exit();
            } else {
                $error = 'Gagal menambahkan kategori!';
            }
        }
    }
}

// Get categories
$result = $conn->query("SELECT * FROM kategori ORDER BY id_kategori DESC");

// Get data for edit form
$edit_data = null;
if ($action == 'edit' && $id) {
    $edit_data = $conn->query("SELECT * FROM kategori WHERE id_kategori = $id")->fetch_assoc();
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Manajemen Kategori</h5>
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
                <input type="hidden" name="id_kategori" value="<?php echo $edit_data['id_kategori']; ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label">Nama Kategori</label>
                        <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" 
                            value="<?php echo $edit_data ? $edit_data['nama_kategori'] : ''; ?>" required>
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
                <a href="index.php?page=kategori" class="btn btn-secondary">Batal</a>
            <?php endif; ?>
        </form>

        <hr>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result->num_rows > 0):
                        while($row = $result->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $row['id_kategori']; ?></td>
                        <td><?php echo $row['nama_kategori']; ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="index.php?page=kategori&action=edit&id=<?php echo $row['id_kategori']; ?>" 
                                   class="btn btn-sm btn-warning text-white">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="index.php?page=kategori&action=delete&id=<?php echo $row['id_kategori']; ?>" 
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
                        <td colspan="3" class="text-center text-muted">Tidak ada data kategori</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
