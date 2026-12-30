<?php
require_once "koneksi.php";

$pesan = "";
$tipe_pesan = "sukses";
$edit_data = [
    "id" => "",
    "kode_komoditas" => "",
    "nama_tanaman" => "",
    "kategori" => "Padi",
    "lokasi_lahan" => "",
    "stok_kg" => "",
    "harga_per_kg" => "",
    "status_panen" => "Masa Tanam"
];

// DELETE
if (isset($_GET["hapus"])) {
    $id = (int)$_GET["hapus"];
    $stmt = mysqli_prepare($conn, "DELETE FROM komoditas WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = "Data komoditas berhasil dihapus.";
    }
    mysqli_stmt_close($stmt);
}

// UBAH STATUS CEPAT
if (isset($_GET["set_status"]) && isset($_GET["id"])) {
    $id = (int)$_GET["id"];
    $st = $_GET["set_status"];
    if (in_array($st, ["Masa Tanam", "Siap Panen", "Tersedia"], true)) {
        $stmt = mysqli_prepare($conn, "UPDATE komoditas SET status_panen = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $st, $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Status panen berhasil diubah menjadi: " . $st;
        }
        mysqli_stmt_close($stmt);
    }
}

// AMBIL DATA UNTUK EDIT (UPDATE)
if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM komoditas WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $edit_data = $row;
    }
    mysqli_stmt_close($stmt);
}

// CREATE & UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id             = (int)($_POST["id"] ?? 0);
    $kode_komoditas = trim($_POST["kode_komoditas"] ?? "");
    $nama_tanaman   = trim($_POST["nama_tanaman"] ?? "");
    $kategori       = $_POST["kategori"] ?? "Padi";
    $lokasi_lahan   = trim($_POST["lokasi_lahan"] ?? "");
    $stok_kg        = (float)($_POST["stok_kg"] ?? 0);
    $harga_per_kg   = (float)($_POST["harga_per_kg"] ?? 0);
    $status_panen   = $_POST["status_panen"] ?? "Masa Tanam";

    if ($kode_komoditas === "" || $nama_tanaman === "" || $lokasi_lahan === "") {
        $pesan = "Kode, nama tanaman, dan lokasi lahan wajib diisi.";
        $tipe_pesan = "gagal";
    } elseif ($id > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE komoditas SET kode_komoditas=?, nama_tanaman=?, kategori=?, lokasi_lahan=?, stok_kg=?, harga_per_kg=?, status_panen=? WHERE id=?"
        );
        mysqli_stmt_bind_param($stmt, "ssssddsi", $kode_komoditas, $nama_tanaman, $kategori, $lokasi_lahan, $stok_kg, $harga_per_kg, $status_panen, $id);
        $pesan = mysqli_stmt_execute($stmt) ? "Data berhasil diperbarui!" : "Gagal memperbarui data.";
        mysqli_stmt_close($stmt);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO komoditas (kode_komoditas, nama_tanaman, kategori, lokasi_lahan, stok_kg, harga_per_kg, status_panen) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "ssssdds", $kode_komoditas, $nama_tanaman, $kategori, $lokasi_lahan, $stok_kg, $harga_per_kg, $status_panen);
        $ok = mysqli_stmt_execute($stmt);
        $pesan = $ok ? "Data baru berhasil ditambahkan!" : "Gagal menambahkan data (cek duplikasi kode).";
        if (!$ok) $tipe_pesan = "gagal";
        mysqli_stmt_close($stmt);
    }
}

// FILTER & PENCARIAN (READ)
$cari = trim($_GET["cari"] ?? "");
$filter_kat = trim($_GET["kategori"] ?? "");
$filter_st = trim($_GET["status"] ?? "");

$where = [];
$params = [];
$types = "";

if ($cari !== "") {
    $where[] = "(kode_komoditas LIKE ? OR nama_tanaman LIKE ? OR lokasi_lahan LIKE ?)";
    $like = "%$cari%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= "sss";
}
if ($filter_kat !== "") {
    $where[] = "kategori = ?";
    $params[] = $filter_kat;
    $types .= "s";
}
if ($filter_st !== "") {
    $where[] = "status_panen = ?";
    $params[] = $filter_st;
    $types .= "s";
}

$sql = "SELECT * FROM komoditas";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY id DESC";

$stmt_read = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt_read, $types, ...$params);
}
mysqli_stmt_execute($stmt_read);
$daftar = mysqli_stmt_get_result($stmt_read);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem CRUD Data Komuditas Pertanian</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            background: linear-gradient(135deg, #fff0f6 0%, #e8fbf4 52%, #fff5f8 100%);
            margin: 0; padding: 24px; color: #1f3b33; min-height: 100vh;
        }
        .container { max-width: 1180px; margin: auto; }
        .top {
            background: linear-gradient(135deg, #ff4d8d 0%, #e61e6b 55%, #10b981 100%);
            color: #fff;
            padding: 18px 24px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            box-shadow: 0 8px 22px rgba(16, 185, 129, 0.2);
        }
        .box {
            background: #ffffff; padding: 22px; border-radius: 16px;
            margin-bottom: 20px; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.1);
            border: 1.5px solid #c7f3e4;
        }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
        label { display: block; font-size: 13px; margin-bottom: 5px; font-weight: 700; color: #0f766e; }
        input, select {
            width: 100%; padding: 9px 11px; border: 1.5px solid #99f6e4;
            border-radius: 9px; background: #f5fffb; color: #1f3b33; outline: none;
        }
        input:focus, select:focus { border-color: #ff4d8d; background: #fff7fa; }
        .actions { margin-top: 16px; display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 15px; border: none; border-radius: 9px;
            cursor: pointer; text-decoration: none; font-size: 13px; font-weight: 700;
            transition: 0.2s;
        }
        .btn:hover { transform: translateY(-2px); filter: brightness(0.96); }
        .btn-pink { background: linear-gradient(135deg, #ff5c97, #e61e6b); color: #fff; }
        .btn-mint { background: linear-gradient(135deg, #2dd4bf, #0d9488); color: #fff; }
        .btn-white { background: #fff; color: #d61c63; }
        .btn-soft { background: #ffe3ec; color: #c2185b; }
        .btn-mint-soft { background: #d9fbf0; color: #0b7a55; }
        .btn-dual { background: linear-gradient(90deg, #ffe3ec, #d9fbf0); color: #0f766e; border: 1px solid #99f6e4; }
        .btn-red { background: #ffe4e6; color: #be123c; }
        .btn-sm { padding: 5px 9px; font-size: 12px; border-radius: 7px; }
        .alert {
            padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 700;
        }
        .alert-sukses { background: #d1fae5; color: #047857; border: 1px solid #6ee7b7; }
        .alert-gagal { background: #ffe4e6; color: #be123c; border: 1px solid #fecdd3; }
        .filter-bar {
            display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px;
        }
        .filter-bar input { max-width: 240px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 11px 9px; border-bottom: 1px solid #d9fbf0; text-align: left; font-size: 13.5px; }
        th { background: linear-gradient(90deg, #fff0f6, #e6fbf2); color: #0f766e; }
        .badge { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .b-tersedia { background: #d1fae5; color: #047857; }
        .b-siap { background: #ffe4ee; color: #be185d; }
        .b-tanam { background: #ccfbf1; color: #0f766e; }
        @media (max-width: 900px) { .grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
<div class="container">
    <div class="top">
        <div>
            <h2 style="margin:0;">🌸🌿 Sistem CRUD Data Komuditas Pertanian</h2>
            <small>Tambah, Edit, Lihat, Filter &amp; Hapus dalam satu halaman</small>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <a class="btn btn-white" href="admin.php">🏠 Dashboard</a>
            <a class="btn btn-mint-soft" href="crud_komoditas.php">📋 Semua Data</a>
            <button class="btn btn-soft" onclick="window.print()">🖨️ Cetak PDF</button>
            <button class="btn btn-dual" onclick="location.reload()">🔄 Refresh</button>
        </div>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert <?= $tipe_pesan === 'sukses' ? 'alert-sukses' : 'alert-gagal' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="box" id="form-crud">
        <h3 style="margin-top:0; color:#c2185b;">
            <?= $edit_data["id"] ? "✏️ Edit Komoditas (Update)" : "➕ Tambah Komoditas Baru (Create)" ?>
        </h3>
        <form method="POST">
            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$edit_data["id"]) ?>">
            <div class="grid">
                <div>
                    <label>Kode Komoditas</label>
                    <input type="text" name="kode_komoditas" required value="<?= htmlspecialchars($edit_data["kode_komoditas"]) ?>" placeholder="KMD-004">
                </div>
                <div>
                    <label>Nama Tanaman / Produk</label>
                    <input type="text" name="nama_tanaman" required value="<?= htmlspecialchars($edit_data["nama_tanaman"]) ?>" placeholder="Jagung Manis">
                </div>
                <div>
                    <label>Kategori</label>
                    <select name="kategori">
                        <?php foreach (["Padi", "Hortikultura", "Perkebunan", "Pupuk & Benih"] as $kat): ?>
                            <option value="<?= $kat ?>" <?= $edit_data["kategori"] === $kat ? "selected" : "" ?>><?= $kat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Lokasi Lahan</label>
                    <input type="text" name="lokasi_lahan" required value="<?= htmlspecialchars($edit_data["lokasi_lahan"]) ?>" placeholder="Blok C">
                </div>
                <div>
                    <label>Stok (Kg)</label>
                    <input type="number" step="0.01" name="stok_kg" required value="<?= htmlspecialchars((string)$edit_data["stok_kg"]) ?>" placeholder="100">
                </div>
                <div>
                    <label>Harga / Kg (Rp)</label>
                    <input type="number" step="0.01" name="harga_per_kg" required value="<?= htmlspecialchars((string)$edit_data["harga_per_kg"]) ?>" placeholder="15000">
                </div>
                <div>
                    <label>Status Panen</label>
                    <select name="status_panen">
                        <?php foreach (["Masa Tanam", "Siap Panen", "Tersedia"] as $st): ?>
                            <option value="<?= $st ?>" <?= $edit_data["status_panen"] === $st ? "selected" : "" ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="actions">
                <button type="submit" class="btn btn-pink">
                    <?= $edit_data["id"] ? "💾 Simpan Perubahan" : "💾 Simpan Data" ?>
                </button>
                <a class="btn btn-soft" href="crud_komoditas.php">🧹 Reset Form</a>
                <button type="button" class="btn btn-mint" onclick="isiContoh()">✨ Isi Contoh Cepat</button>
                <a class="btn btn-mint-soft" href="admin.php">← Kembali ke Admin</a>
            </div>
        </form>
    </div>

    <div class="box">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <h3 style="margin:0; color:#c2185b;">📖 Daftar Komoditas (Read)</h3>
            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                <a class="btn btn-dual btn-sm" href="crud_komoditas.php">Semua</a>
                <a class="btn btn-mint-soft btn-sm" href="crud_komoditas.php?kategori=Padi">🌾 Padi</a>
                <a class="btn btn-soft btn-sm" href="crud_komoditas.php?kategori=Hortikultura">🌶️ Hortikultura</a>
                <a class="btn btn-mint-soft btn-sm" href="crud_komoditas.php?kategori=Perkebunan">🌴 Perkebunan</a>
                <a class="btn btn-soft btn-sm" href="crud_komoditas.php?kategori=Pupuk+%26+Benih">🧪 Pupuk</a>
            </div>
        </div>

        <form method="GET" class="filter-bar">
            <input type="text" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari kode, nama, atau lahan...">
            <button type="submit" class="btn btn-pink">🔍 Cari</button>
            <a class="btn btn-dual" href="crud_komoditas.php">↺ Tampilkan Semua</a>
            <a class="btn btn-soft" href="crud_komoditas.php?status=Siap+Panen">✨ Siap Panen</a>
            <a class="btn btn-mint-soft" href="crud_komoditas.php?status=Tersedia">✅ Tersedia</a>
            <a class="btn btn-dual" href="crud_komoditas.php?status=Masa+Tanam">🌱 Masa Tanam</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Stok (Kg)</th>
                    <th>Harga/Kg</th>
                    <th>Status</th>
                    <th>Aksi Lengkap</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($daftar)):
                $cls = $row['status_panen'] === 'Siap Panen' ? 'b-siap' : ($row['status_panen'] === 'Tersedia' ? 'b-tersedia' : 'b-tanam');
            ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row["kode_komoditas"]) ?></strong></td>
                    <td><?= htmlspecialchars($row["nama_tanaman"]) ?></td>
                    <td><?= htmlspecialchars($row["kategori"]) ?></td>
                    <td><?= htmlspecialchars($row["lokasi_lahan"]) ?></td>
                    <td><?= number_format((float)$row["stok_kg"], 2, ',', '.') ?></td>
                    <td>Rp <?= number_format((float)$row["harga_per_kg"], 0, ',', '.') ?></td>
                    <td><span class="badge <?= $cls ?>"><?= htmlspecialchars($row["status_panen"]) ?></span></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn-soft btn-sm" href="crud_komoditas.php?edit=<?= (int)$row["id"] ?>#form-crud">✏️ Edit</a>
                        <a class="btn btn-mint-soft btn-sm" href="crud_komoditas.php?set_status=Tersedia&id=<?= (int)$row["id"] ?>" title="Set Tersedia">✅</a>
                        <a class="btn btn-soft btn-sm" href="crud_komoditas.php?set_status=Siap+Panen&id=<?= (int)$row["id"] ?>" title="Set Siap Panen">✨</a>
                        <a class="btn btn-red btn-sm" href="crud_komoditas.php?hapus=<?= (int)$row["id"] ?>" onclick="return confirm('Hapus data ini?')">🗑️ Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function isiContoh() {
    document.querySelector('[name="kode_komoditas"]').value = 'KMD-' + Math.floor(100 + Math.random() * 900);
    document.querySelector('[name="nama_tanaman"]').value = 'Jagung Manis Super';
    document.querySelector('[name="kategori"]').value = 'Hortikultura';
    document.querySelector('[name="lokasi_lahan"]').value = 'Blok C - Lahan Timur';
    document.querySelector('[name="stok_kg"]').value = '250';
    document.querySelector('[name="harga_per_kg"]').value = '9500';
    document.querySelector('[name="status_panen"]').value = 'Siap Panen';
}
</script>
</body>
</html>