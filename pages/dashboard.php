<?php
session_start();
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../login.php");
    exit;
}

include(__DIR__ . '/../config/koneksi.php');

// Ambil data aset dari tabel aset
$total_aset = mysqli_fetch_array(mysqli_query($koneksi, "SELECT COUNT(*) AS t FROM aset"))['t'];

// Ambil status kerusakan terbaru per aset dari tabel kerusakan
$aset_kerusakan = mysqli_query($koneksi, "
    SELECT k.nama_aset, k.status
    FROM kerusakan k
    INNER JOIN (
        SELECT nama_aset, MAX(tanggal) AS tgl_terakhir
        FROM kerusakan
        GROUP BY nama_aset
    ) last_k
    ON k.nama_aset = last_k.nama_aset AND k.tanggal = last_k.tgl_terakhir
");

// Inisialisasi
$aset_baik = $aset_perawatan = $aset_rusak = 0;

// Hitung jumlah aset berdasarkan status kerusakan terbaru
while ($row = mysqli_fetch_assoc($aset_kerusakan)) {
    $status = strtolower(trim($row['status'])); // ubah jadi huruf kecil semua untuk aman

    if (strpos($status, 'rusak') !== false) {
        $aset_rusak++;
    } elseif (strpos($status, 'perawatan') !== false || strpos($status, 'perbaikan') !== false) {
        $aset_perawatan++;
    } elseif (strpos($status, 'selesai') !== false || strpos($status, 'baik') !== false) {
        $aset_baik++;
    }
}

// Ambil 5 aset terbaru
$aset_terbaru = mysqli_query($koneksi, "SELECT * FROM aset ORDER BY id_aset DESC LIMIT 5");

// Statistik perawatan
$perawatan_total = mysqli_fetch_array(mysqli_query($koneksi, "SELECT COUNT(*) AS t FROM perawatan"))['t'];
$perawatan_dalam_proses = mysqli_fetch_array(mysqli_query($koneksi, "
    SELECT COUNT(*) AS t FROM perawatan 
    WHERE status IN ('Sedang Proses','Belum Dimulai')
"))['t'];
$perawatan_selesai = mysqli_fetch_array(mysqli_query($koneksi, "
    SELECT COUNT(*) AS t FROM perawatan 
    WHERE status='Selesai'
"))['t'];

$perawatan_terbaru = mysqli_query($koneksi, "SELECT * FROM perawatan ORDER BY tanggal DESC LIMIT 5");
$no = 1;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dashboard | SIMARIS RS Bhayangkara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8fafc;
            margin: 0;
        }

        #wrapper {
            display: flex;
            min-height: 100vh;
        }

        #sidebar-wrapper {
            width: 220px;
            background: linear-gradient(180deg, #2c7a7b, #1cc88a);
            color: #fff;
            display: flex;
            flex-direction: column;
        }

        .sidebar-heading {
            padding: 1.5rem 1rem;
            font-size: 1.2rem;
            font-weight: 700;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, .3);
        }

        .list-group-item {
            background: transparent;
            color: #fff;
            border: none;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
        }

        .list-group-item:hover {
            background-color: rgba(255, 255, 255, .15);
        }

        .list-group-item.active {
            background-color: rgba(255, 255, 255, .25);
            font-weight: bold;
        }

        #page-content-wrapper {
            flex: 1;
            padding: 0;
        }

        .dashboard-header {
            background: linear-gradient(90deg, #2c7a7b, #1cc88a);
            color: #fff;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #fff;
        }

        .dashboard-header h3 {
            margin: 0;
            font-weight: 700;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 1rem;
        }

        .content {
            padding: 40px 30px 50px 30px;
        }

        .welcome-card {
            background: #ffffff;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            text-align: center;
            margin-bottom: 30px;
        }

        .welcome-card h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #2c7a7b;
        }

        /* STAT CARD RAPIH */
        .stat-row {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            flex: 1 1 calc(25% - 15px);
            min-width: 180px;
            background-color: #58d8c5;
            color: #fff;
            border-radius: 0.75rem;
            text-align: center;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: transform .2s;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 120px;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .card-header {
            font-weight: 600;
            background: linear-gradient(90deg, #2c7a7b, #1cc88a);
            color: #fff;
        }

        table.table-bordered {
            border: 1px solid #d1f0eb;
        }

        table.table-hover tbody tr:hover {
            background-color: #d1f0eb;
        }
    </style>
</head>

<body>
    <div id="wrapper">
        <?php include(__DIR__ . '/../sidebar.php'); ?>

        <div id="page-content-wrapper">
            <div class="dashboard-header">
                <h3>DASHBOARD</h3>
                <div class="admin-info">
                    <i class="bi bi-person-circle"></i>
                    <span><?= $_SESSION['nama_pengguna']; ?> (<?= $_SESSION['level']; ?>)</span>
                </div>
            </div>

            <div class="content">
                <div class="welcome-card">
                    <h2>Selamat Datang di SIMARIS RS Bhayangkara</h2>
                    <p>Kelola aset dan infrastruktur rumah sakit secara efisien melalui sistem ini.</p>
                </div>

                <div class="stat-row">
                    <div class="stat-card">
                        <h6>Total Aset & Infrastruktur</h6>
                        <p><?= $total_aset ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Aset Baik</h6>
                        <p><?= $aset_baik ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Perlu Perawatan</h6>
                        <p><?= $aset_perawatan ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Aset Rusak</h6>
                        <p><?= $aset_rusak ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Total Perawatan</h6>
                        <p><?= $perawatan_total ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Perawatan Dalam Proses</h6>
                        <p><?= $perawatan_dalam_proses ?></p>
                    </div>
                    <div class="stat-card">
                        <h6>Perawatan Selesai</h6>
                        <p><?= $perawatan_selesai ?></p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-7">
                        <div class="card h-100">
                            <div class="card-header">Data Aset & Infrastruktur Terbaru</div>
                            <div class="card-body">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Nama Aset</th>
                                            <th>Tipe</th>
                                            <th>Lokasi</th>
                                            <th>Kondisi</th>
                                            <th>Tanggal Pembelian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; ?>
                                        <?php while ($row = mysqli_fetch_assoc($aset_terbaru)) : ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= $row['nama_aset']; ?></td>
                                                <td><?= $row['jenis']; ?></td>
                                                <td><?= $row['lokasi']; ?></td>
                                                <td><?= $row['kondisi']; ?></td>
                                                <td><?= $row['tanggal_masuk']; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="card h-100">
                            <div class="card-header">Persentase Kondisi Aset</div>
                            <div class="card-body d-flex justify-content-center align-items-center">
                                <canvas id="asetChart" width="200" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    const ctx = document.getElementById('asetChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels: ['Baik', 'Perlu Perawatan', 'Rusak'],
                            datasets: [{
                                data: [<?= $aset_baik ?>, <?= $aset_perawatan ?>, <?= $aset_rusak ?>],
                                backgroundColor: ['#2c7a7b', '#58d8c5', '#e74c3c'],
                                borderColor: '#fff',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            }
                        }
                    });
                </script>

            </div>
        </div>
    </div>
</body>

</html>