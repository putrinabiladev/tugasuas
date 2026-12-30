<?php
require_once "koneksi.php";

$total_item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM komoditas"))['jml'] ?? 0;
$total_stok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(stok_kg), 0) AS total FROM komoditas"))['total'] ?? 0;
$siap_panen = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM komoditas WHERE status_panen = 'Siap Panen'"))['jml'] ?? 0;
$masa_tanam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM komoditas WHERE status_panen = 'Masa Tanam'"))['jml'] ?? 0;

$terbaru = mysqli_query($conn, "SELECT * FROM komoditas ORDER BY id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Sistem CRUD Data Komuditas Pertanian</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            margin: 0;
            display: flex;
            background: linear-gradient(135deg, #fff0f6 0%, #e8fbf4 52%, #fff5f8 100%);
            color: #1f3b33;
            min-height: 100vh;
        }
        .sidebar {
            width: 255px;
            min-height: 100vh;
            background: linear-gradient(180deg, #ff4d8d 0%, #e61e6b 58%, #10b981 100%);
            color: #fff;
            padding: 26px 18px;
            box-shadow: 4px 0 20px rgba(16, 185, 129, 0.16);
        }
        .brand {
            background: rgba(255,255,255,0.22);
            padding: 14px;
            border-radius: 14px;
            margin-bottom: 24px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.35);
        }
        .brand h2 { margin: 0; font-size: 16.5px; line-height: 1.3; }
        .brand small { opacity: 0.95; font-size: 12px; }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            text-decoration: none;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #ffffff;
            color: #0f8a5f;
            transform: translateX(4px);
        }
        .main { flex: 1; padding: 28px 32px; }
        .header {
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 22px;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.12);
            border: 1.5px solid #b8f2dc;
        }
        .header h1 { margin: 0; font-size: 24px; color: #c2185b; }
        .header small { color: #0f8a5f; font-weight: 600; }
        .btn-group { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 15px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-pink { background: linear-gradient(135deg, #ff5c97, #e61e6b); color: #fff; }
        .btn-soft { background: #ffe3ec; color: #c2185b; }
        .btn-mint-soft { background: #d9fbf0; color: #0b7a55; }
        .btn:hover { transform: translateY(-2px); filter: brightness(0.97); }
        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 22px;
        }
        .card {
            background: #ffffff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.09);
            border: 1px solid #d9fbf0;
            border-bottom: 5px solid #ff4d8d;
        }
        .card:nth-child(2) { border-bottom-color: #10b981; }
        .card:nth-child(3) { border-bottom-color: #ff7aa8; }
        .card:nth-child(4) { border-bottom-color: #14b8a6; }
        .card small { color: #0f766e; font-weight: 700; }
        .card h3 { margin: 8px 0 0; font-size: 28px; color: #4a1531; }
        .panel {
            background: #ffffff;
            padding: 22px;
            border-radius: 16px;
            box-shadow: 0 6px 18px rgba(255, 77, 141, 0.09);
            border: 1.5px solid #ffd1e3;
        }
        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }
        .panel h3 { margin: 0; color: #c2185b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 10px; border-bottom: 1px solid #d9fbf0; text-align: left; font-size: 14px; }
        th { background: linear-gradient(90deg, #fff0f6, #e6fbf2); color: #0f766e; }
        .badge { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .b-tersedia { background: #d1fae5; color: #047857; }
        .b-siap { background: #ffe4ee; color: #be185d; }
        .b-tanam { background: #ccfbf1; color: #0f766e; }
        @media (max-width: 1000px) { .cards { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <h2>🌸🌿 Sistem CRUD Data Komuditas Pertanian</h2>
            <small>Admin Panel Pertanian</small>
        </div>

        <a href="admin.php" class="active">🏠 Dashboard</a>
        <a href="crud_komoditas.php">📋 Kelola Komoditas (CRUD)</a>
        <a href="javascript:window.print()">🖨️ Cetak Laporan</a>
    </aside>

    <main class="main">
        <div class="header">
            <div>
                <h1>Sistem CRUD Data Komuditas Pertanian</h1>
                <small>Sistem Inventaris &amp; Panen Komoditas Pertanian</small>
            </div>
            <div class="btn-group">
                <a class="btn btn-pink" href="crud_komoditas.php">📋 Kelola Komoditas (CRUD)</a>
                <button class="btn btn-soft" onclick="window.print()">🖨️ Cetak</button>
                <button class="btn btn-mint-soft" onclick="location.reload()">🔄 Refresh</button>
            </div>
        </div>

        <section class="cards">
            <div class="card">
                <small>Total Jenis Komoditas</small>
                <h3><?= (int)$total_item ?></h3>
            </div>
            <div class="card">
                <small>Total Stok (Kg)</small>
                <h3><?= number_format((float)$total_stok, 2, ',', '.') ?></h3>
            </div>
            <div class="card">
                <small>Status Siap Panen</small>
                <h3><?= (int)$siap_panen ?></h3>
            </div>
            <div class="card">
                <small>Status Masa Tanam</small>
                <h3><?= (int)$masa_tanam ?></h3>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h3>Data Komoditas Terbaru</h3>
                <a class="btn btn-pink" href="crud_komoditas.php">Buka Halaman CRUD</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Tanaman</th>
                        <th>Kategori</th>
                        <th>Stok (Kg)</th>
                        <th>Harga / Kg</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($terbaru)):
                    $cls = $row['status_panen'] === 'Siap Panen' ? 'b-siap' : ($row['status_panen'] === 'Tersedia' ? 'b-tersedia' : 'b-tanam');
                ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row["kode_komoditas"]) ?></strong></td>
                        <td><?= htmlspecialchars($row["nama_tanaman"]) ?></td>
                        <td><?= htmlspecialchars($row["kategori"]) ?></td>
                        <td><?= number_format((float)$row["stok_kg"], 2, ',', '.') ?></td>
                        <td>Rp <?= number_format((float)$row["harga_per_kg"], 0, ',', '.') ?></td>
                        <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($row["status_panen"]) ?></span></td>
                        <td>
                            <a class="btn btn-soft" style="padding:5px 10px;" href="crud_komoditas.php?edit=<?= (int)$row["id"] ?>#form-crud">✏️ Edit</a>
                            <a class="btn btn-mint-soft" style="padding:5px 10px;" href="crud_komoditas.php?hapus=<?= (int)$row["id"] ?>" onclick="return confirm('Hapus data ini?')">🗑️ Hapus</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>