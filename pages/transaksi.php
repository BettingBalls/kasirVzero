<?php
include 'includes/db.php';

$error = '';
$success = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';

// Handle DELETE
if ($action == 'delete' && $id) {
    if ($conn->query("DELETE FROM transaksi WHERE id_transaksi = $id")) {
        $success = 'Transaksi berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus transaksi!';
    }
}

// Handle ADD MULTIPLE PRODUCTS (ONE TRANSACTION)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_pelanggan = trim($_POST['id_pelanggan']);
    $items_json = isset($_POST['items']) ? $_POST['items'] : '';
    
    if (empty($id_pelanggan)) {
        $error = 'Pilih pelanggan terlebih dahulu!';
    } elseif (empty($items_json)) {
        $error = 'Tambahkan minimal 1 produk!';
    } else {
        $items = json_decode($items_json, true);
        
        if (!$items || count($items) == 0) {
            $error = 'Data produk tidak valid!';
        } else {
            $tanggal = date('Y-m-d H:i:s');
            $all_valid = true;
            $validation_errors = [];
            $total_amount = 0;
            
            // Validate all items first
            foreach ($items as $item) {
                $item_id_produk = $item['id_produk'];
                $item_jumlah = $item['jumlah'];
                
                $produk = $conn->query("SELECT harga, stok, nama_produk FROM produk WHERE id_produk = $item_id_produk")->fetch_assoc();
                
                if (!$produk) {
                    $all_valid = false;
                    $validation_errors[] = "Produk ID $item_id_produk tidak ditemukan!";
                } elseif ($produk['stok'] < $item_jumlah) {
                    $all_valid = false;
                    $validation_errors[] = "{$produk['nama_produk']}: stok hanya {$produk['stok']}, diminta {$item_jumlah}";
                } else {
                    // Calculate total
                    $total_amount += ($item['harga'] * $item_jumlah);
                }
            }
            
            if (!$all_valid) {
                $error = 'Validasi gagal: ' . implode(' | ', $validation_errors);
            } else {
                // Insert ONE transaction with all items in JSON
                $detail_produk_json = json_encode($items);
                
                if ($conn->query("INSERT INTO transaksi (tanggal, id_pelanggan, detail_produk, total) VALUES ('$tanggal', $id_pelanggan, '$detail_produk_json', $total_amount)")) {
                    // Reduce stock for all items
                    foreach ($items as $item) {
                        $item_id_produk = $item['id_produk'];
                        $item_jumlah = $item['jumlah'];
                        $conn->query("UPDATE produk SET stok = stok - $item_jumlah WHERE id_produk = $item_id_produk");
                    }
                    
                    $success = 'Transaksi berhasil disimpan! (' . count($items) . ' produk)';
                    header("Location: index.php?page=transaksi");
                    exit();
                } else {
                    $error = 'Gagal menyimpan transaksi! Error: ' . $conn->error;
                }
            }
        }
    }
}

// Get transaksi
$result = $conn->query("SELECT t.*, p.nama_pelanggan FROM transaksi t JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan ORDER BY t.tanggal DESC");

// Get pelanggan
$pelanggan_result = $conn->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan");

// Get produk
$produk_result = $conn->query("SELECT * FROM produk WHERE stok > 0 ORDER BY nama_produk");

// Get data for edit form
$edit_data = null;
if ($action == 'edit' && $id) {
    $edit_data = $conn->query("SELECT * FROM transaksi WHERE id_transaksi = $id")->fetch_assoc();
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Manajemen Transaksi</h5>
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
        <form method="POST" class="mb-4" id="transactionForm">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="id_pelanggan" class="form-label">Pelanggan <span class="text-danger">*</span></label>
                        <select class="form-select" id="id_pelanggan" name="id_pelanggan" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php 
                            $pelanggan_result->data_seek(0);
                            while($row = $pelanggan_result->fetch_assoc()):
                            ?>
                            <option value="<?php echo $row['id_pelanggan']; ?>">
                                <?php echo $row['nama_pelanggan']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Product Selection Row -->
            <div class="card mb-4 bg-light">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0">Tambah Produk</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5">
                            <label for="id_produk" class="form-label">Produk</label>
                            <select class="form-select" id="id_produk">
                                <option value="">-- Pilih Produk --</option>
                                <?php 
                                $produk_result->data_seek(0);
                                while($row = $produk_result->fetch_assoc()):
                                ?>
                                <option value="<?php echo $row['id_produk']; ?>" 
                                        data-nama="<?php echo htmlspecialchars($row['nama_produk']); ?>"
                                        data-harga="<?php echo $row['harga']; ?>" 
                                        data-stok="<?php echo $row['stok']; ?>">
                                    <?php echo $row['nama_produk']; ?> (Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?> | Stok: <?php echo $row['stok']; ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="jumlah" class="form-label">Jumlah</label>
                            <input type="number" class="form-control" id="jumlah" min="1" value="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <button type="button" class="btn btn-primary w-100" id="btnAddProduct">
                                <i class="fas fa-plus"></i> Tambah ke Keranjang
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cart Table -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Keranjang Belanja</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm" id="cartTable">
                            <thead class="table-light">
                                <tr>
                                    <th width="40%">Produk</th>
                                    <th width="15%" class="text-end">Harga</th>
                                    <th width="15%" class="text-center">Jumlah</th>
                                    <th width="20%" class="text-end">Subtotal</th>
                                    <th width="10%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="cartItems">
                                <!-- Items added here by JS -->
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-end">TOTAL:</td>
                                    <td class="text-end"><span id="totalAmount">Rp 0</span></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Hidden field to store cart items as JSON -->
            <input type="hidden" id="items" name="items" value="">

            <!-- Submit Button -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success btn-lg" id="btnSubmit" disabled>
                    <i class="fas fa-save"></i> Simpan Transaksi
                </button>
                <a href="index.php?page=transaksi" class="btn btn-secondary btn-lg">Batal</a>
            </div>
        </form>

        <hr>

        <!-- Table -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Detail Produk</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if ($result->num_rows > 0):
                        while($row = $result->fetch_assoc()):
                            $detail_produk = json_decode($row['detail_produk'], true);
                            $detail_text = '';
                            if ($detail_produk && is_array($detail_produk)) {
                                foreach ($detail_produk as $item) {
                                    $detail_text .= $item['nama_produk'] . ' (' . $item['jumlah'] . ') | ';
                                }
                                $detail_text = rtrim($detail_text, ' | ');
                            }
                    ?>
                    <tr>
                        <td><?php echo $row['id_transaksi']; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                        <td><?php echo $row['nama_pelanggan']; ?></td>
                        <td><?php echo $detail_text; ?></td>
                        <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="pages/print_transaksi.php?id=<?php echo $row['id_transaksi']; ?>" 
                                   target="_blank" class="btn btn-sm btn-info text-white">
                                    <i class="fas fa-print"></i> Print
                                </a>
                                <a href="index.php?page=transaksi&action=delete&id=<?php echo $row['id_transaksi']; ?>" 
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
                        <td colspan="7" class="text-center text-muted">Tidak ada data transaksi</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
let cart = [];

// Add product to cart
document.getElementById('btnAddProduct').addEventListener('click', function() {
    const idProduk = document.getElementById('id_produk').value;
    const jumlah = parseInt(document.getElementById('jumlah').value);
    
    if (!idProduk) {
        alert('Pilih produk terlebih dahulu!');
        return;
    }
    
    if (jumlah < 1) {
        alert('Jumlah harus minimal 1!');
        return;
    }
    
    const selectOption = document.getElementById('id_produk').options[document.getElementById('id_produk').selectedIndex];
    const namaProduk = selectOption.getAttribute('data-nama');
    const harga = parseInt(selectOption.getAttribute('data-harga'));
    const stok = parseInt(selectOption.getAttribute('data-stok'));
    
    if (jumlah > stok) {
        alert('Stok tidak cukup! Stok tersedia: ' + stok);
        return;
    }
    
    // Check if product already in cart
    const existingItem = cart.find(item => item.id_produk == idProduk);
    
    if (existingItem) {
        if (existingItem.jumlah + jumlah > stok) {
            alert('Total stok tidak cukup! Stok tersedia: ' + stok + ', sudah di keranjang: ' + existingItem.jumlah);
            return;
        }
        existingItem.jumlah += jumlah;
    } else {
        cart.push({
            id_produk: parseInt(idProduk),
            nama_produk: namaProduk,
            harga: harga,
            jumlah: jumlah
        });
    }
    
    updateCart();
    document.getElementById('id_produk').value = '';
    document.getElementById('jumlah').value = '1';
});

// Remove item from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCart();
}

// Update cart display
function updateCart() {
    const cartItems = document.getElementById('cartItems');
    const totalAmount = document.getElementById('totalAmount');
    const itemsInput = document.getElementById('items');
    const btnSubmit = document.getElementById('btnSubmit');
    
    cartItems.innerHTML = '';
    let total = 0;
    
    cart.forEach((item, index) => {
        const subtotal = item.harga * item.jumlah;
        total += subtotal;
        
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${item.nama_produk}</td>
            <td class="text-end">Rp ${item.harga.toLocaleString('id-ID')}</td>
            <td class="text-center">${item.jumlah}</td>
            <td class="text-end">Rp ${subtotal.toLocaleString('id-ID')}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        `;
        cartItems.appendChild(row);
    });
    
    totalAmount.textContent = 'Rp ' + total.toLocaleString('id-ID');
    itemsInput.value = JSON.stringify(cart);
    btnSubmit.disabled = cart.length === 0;
}

// Form submission
document.getElementById('transactionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const idPelanggan = document.getElementById('id_pelanggan').value;
    
    if (!idPelanggan) {
        alert('Pilih pelanggan terlebih dahulu!');
        return;
    }
    
    if (cart.length === 0) {
        alert('Keranjang kosong! Tambahkan minimal 1 produk!');
        return;
    }
    
    this.submit();
});

// Allow Enter key to add product
document.getElementById('jumlah').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        document.getElementById('btnAddProduct').click();
    }
});
</script>
