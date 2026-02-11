<?php
include 'includes/db.php';

// Get statistics
$total_produk = $conn->query("SELECT COUNT(*) as count FROM produk")->fetch_assoc()['count'];
$total_pelanggan = $conn->query("SELECT COUNT(*) as count FROM pelanggan")->fetch_assoc()['count'];
$total_transaksi = $conn->query("SELECT COUNT(*) as count FROM transaksi")->fetch_assoc()['count'];
$total_kategori = $conn->query("SELECT COUNT(*) as count FROM kategori")->fetch_assoc()['count'];

$total_pendapatan = $conn->query("SELECT SUM(total) as total FROM transaksi")->fetch_assoc()['total'];
$total_pendapatan = $total_pendapatan ? $total_pendapatan : 0;

// Get recent transactions
$recent_transaksi = $conn->query("SELECT t.*, p.nama_pelanggan
    FROM transaksi t 
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    ORDER BY t.tanggal DESC LIMIT 10");
?>

<div class="dashboard-stats">
    <div class="stat-card">
        <div>
            <h5>Total Produk</h5>
            <div class="number"><?php echo $total_produk; ?></div>
        </div>
        <div class="icon text-primary">
            <i class="fas fa-box"></i>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <h5>Total Pelanggan</h5>
            <div class="number"><?php echo $total_pelanggan; ?></div>
        </div>
        <div class="icon text-success">
            <i class="fas fa-users"></i>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <h5>Total Transaksi</h5>
            <div class="number"><?php echo $total_transaksi; ?></div>
        </div>
        <div class="icon text-warning">
            <i class="fas fa-receipt"></i>
        </div>
    </div>

    <div class="stat-card">
        <div>
            <h5>Total Kategori</h5>
            <div class="number"><?php echo $total_kategori; ?></div>
        </div>
        <div class="icon text-info">
            <i class="fas fa-tags"></i>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Total Pendapatan</h5>
            </div>
            <div class="card-body">
                <h2 class="text-success">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Transaksi Terbaru</h5>
                <a href="index.php?page=transaksi" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Detail Produk</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($recent_transaksi->num_rows > 0):
                            while($row = $recent_transaksi->fetch_assoc()):
                                $detail_produk = json_decode($row['detail_produk'], true);
                                $produk_text = '';
                                if ($detail_produk && is_array($detail_produk)) {
                                    foreach ($detail_produk as $item) {
                                        $produk_text .= $item['nama_produk'] . ' (' . $item['jumlah'] . ') ';
                                    }
                                }
                        ?>
                        <tr>
                            <td><?php echo $row['id_transaksi']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
                            <td><?php echo $row['nama_pelanggan']; ?></td>
                            <td><?php echo trim($produk_text); ?></td>
                            <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">Tidak ada transaksi</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
