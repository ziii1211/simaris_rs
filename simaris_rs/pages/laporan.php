<?php
session_start();
if (!isset($_SESSION['id_pengguna'])) {
    header("Location: ../login.php");
    exit;
}
include(__DIR__ . '/../config/koneksi.php');

// =======================
// FUNGSI HITUNG DATA
// =======================
function getCount($koneksi, $table, $tahun = null)
{
    $whereExtra = '';
    $sql = '';

    switch ($table) {
        case 'aset':
            $tanggalKolom = 'tanggal_masuk';
            break;
        case 'kerusakan':
        case 'perawatan':
        case 'perbaikan':
            $tanggalKolom = 'tanggal';
            break;
        case 'perawatan_berjalan':
            $table = 'perawatan';
            $tanggalKolom = 'tanggal';
            $whereExtra = " AND status IN ('Belum Dimulai', 'Sedang Proses')";
            break;
        default:
            $tanggalKolom = 'tanggal';
    }

    // 🧠 Tambahan khusus untuk laporan perbaikan
    if ($table === 'perbaikan') {
        $table = 'kerusakan';
        $whereExtra .= " AND (status LIKE '%Perbaiki%' OR status LIKE '%Perbaikan%' OR status LIKE '%Selesai%')";
    }

    // Query sesuai tahun (kalau diisi)
    if ($tahun) {
        $sql = "SELECT COUNT(*) AS total 
                FROM $table 
                WHERE YEAR($tanggalKolom) = '$tahun' $whereExtra";
    } else {
        $sql = "SELECT COUNT(*) AS total 
                FROM $table 
                WHERE 1=1 $whereExtra";
    }

    $res = mysqli_query($koneksi, $sql);
    if (!$res) {
        echo "<pre style='color:red;'><b>❌ QUERY ERROR ($table):</b> " . mysqli_error($koneksi) . "</pre>";
        echo "<pre><b>SQL:</b> $sql</pre>";
        return 0;
    }

    $data = mysqli_fetch_assoc($res);
    return (int)($data['total'] ?? 0);
}

// =======================
// AMBIL DATA LAPORAN
// =======================
$tahunSekarang = date('Y');
$laporan_list = [
    ['Laporan Aset', getCount($koneksi, 'aset', $tahunSekarang), $tahunSekarang],
    ['Laporan Kerusakan', getCount($koneksi, 'kerusakan', $tahunSekarang), $tahunSekarang],
    ['Laporan Perawatan', getCount($koneksi, 'perawatan', $tahunSekarang), $tahunSekarang],
    ['Laporan Perbaikan', getCount($koneksi, 'perbaikan', $tahunSekarang), $tahunSekarang],
    ['Laporan Perawatan Berjalan', getCount($koneksi, 'perawatan_berjalan', $tahunSekarang), $tahunSekarang],
];

// =======================
// LINK LAPORAN
// =======================
function getReportLink($jenis)
{
    switch ($jenis) {
        case 'Laporan Aset':
            return 'laporan_aset.php';
        case 'Laporan Kerusakan':
            return 'laporan_kerusakan.php';
        case 'Laporan Perawatan':
            return 'laporan_perawatan.php';
        case 'Laporan Perbaikan':
            return 'laporan_perbaikan.php';
        case 'Laporan Perawatan Berjalan':
            return 'laporan_perawatan_berjalan.php';
        default:
            return '#';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan | SIMARIS RS Bhayangkara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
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
        }

        .content {
            padding: 40px 30px 50px 30px;
        }

        .card-header {
            font-weight: 600;
            background: linear-gradient(90deg, #2c7a7b, #1cc88a);
            color: #fff;
        }
    </style>
</head>

<body>
    <div id="wrapper">
        <?php include(__DIR__ . '/../sidebar.php'); ?>

        <div id="page-content-wrapper">
            <div class="dashboard-header">
                <h3>LAPORAN</h3>
                <div class="admin-info">
                    <i class="bi bi-person-circle"></i>
                    <span>AdminFictory</span>
                </div>
            </div>

            <div class="content">
                <div class="card">
                    <div class="card-header">Data Laporan</div>
                    <div class="card-body">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Jenis Laporan</th>
                                    <th>Jumlah</th>
                                    <th>Periode</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($laporan_list as $i => $l): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td><?= $l[0] ?></td>
                                        <td><?= $l[1] ?></td>
                                        <td><?= $l[2] ?></td>
                                        <td>
                                            <a href="<?= getReportLink($l[0]) ?>" class="btn btn-success btn-sm">
                                                <i class="bi bi-eye"></i> Lihat
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>