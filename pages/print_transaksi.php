<?php
include '../includes/db.php';

$id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($id)) {
    echo "ID Transaksi tidak ditemukan!";
    exit();
}

// Get transaction detail
$transaksi = $conn->query("SELECT t.*, p.nama_pelanggan, p.alamat, p.phone_number
    FROM transaksi t 
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE t.id_transaksi = $id")->fetch_assoc();

if (!$transaksi) {
    echo "Transaksi tidak ditemukan!";
    exit();
}

// Parse detail produk from JSON
$detail_produk = json_decode($transaksi['detail_produk'], true);
if (!is_array($detail_produk)) {
    $detail_produk = [];
}

// Build items HTML
$items_html = '';
foreach ($detail_produk as $item) {
    $subtotal = $item['harga'] * $item['jumlah'];
    $items_html .= '
            <div class="item-row">
                <span>' . $item['nama_produk'] . '</span>
                <span>' . $item['jumlah'] . ' x Rp ' . number_format($item['harga'], 0, ',', '.') . ' = Rp ' . number_format($subtotal, 0, ',', '.') . '</span>
            </div>
    ';
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 10px;
        }
        .container {
            max-width: 400px;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 15px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .header h2 {
            margin: 0;
            font-size: 18px;
        }
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        .detail {
            margin: 10px 0;
            font-size: 12px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
        }
        .items {
            border-top: 1px solid #ccc;
            border-bottom: 1px solid #ccc;
            padding: 10px 0;
            margin: 10px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
            font-size: 12px;
        }
        .total {
            text-align: right;
            font-weight: bold;
            font-size: 14px;
            margin-top: 10px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 11px;
            border-top: 1px solid #ccc;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>STRUK TRANSAKSI</h2>
            <p>Sistem Kasir</p>
        </div>

        <div class="detail">
            <div class="detail-row">
                <span>No. Transaksi:</span>
                <span><strong>' . $transaksi['id_transaksi'] . '</strong></span>
            </div>
            <div class="detail-row">
                <span>Tanggal:</span>
                <span>' . date('d/m/Y H:i', strtotime($transaksi['tanggal'])) . '</span>
            </div>
        </div>

        <div class="detail">
            <strong>DATA PELANGGAN</strong>
            <div class="detail-row">
                <span>Nama:</span>
                <span>' . $transaksi['nama_pelanggan'] . '</span>
            </div>
            <div class="detail-row">
                <span>Alamat:</span>
                <span>' . $transaksi['alamat'] . '</span>
            </div>
            <div class="detail-row">
                <span>No. HP:</span>
                <span>' . $transaksi['phone_number'] . '</span>
            </div>
        </div>

        <div class="items">
            <strong>DETAIL PEMBELIAN (' . count($detail_produk) . ' produk)</strong>
            ' . $items_html . '
        </div>

        <div class="total">
            <div class="item-row">
                <span>TOTAL:</span>
                <span>Rp ' . number_format($transaksi['total'], 0, ',', '.') . '</span>
            </div>
        </div>

        <div class="footer">
            <p>Terimakasih telah berbelanja!</p>
            <p>' . date('d/m/Y H:i:s') . '</p>
        </div>
    </div>
</body>
</html>
';

// Check if DomPDF is installed
if (file_exists('../vendor/autoload.php')) {
    require_once '../vendor/autoload.php';
    
    try {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('Struk_' . $transaksi['id_transaksi'] . '.pdf');
    } catch (Exception $e) {
        // If DomPDF fails, show print dialog
        echo $html;
        echo '<script>
            window.addEventListener("load", function() {
                window.print();
            });
        </script>';
    }
} else {
    // If DomPDF not installed, show print dialog
    echo $html;
    echo '<script>
        window.addEventListener("load", function() {
            window.print();
        });
    </script>';
}
?>
