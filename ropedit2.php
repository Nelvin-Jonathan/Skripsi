<?php
session_start();

if (!isset($_SESSION['Email'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'skripsi';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Fetch data for dropdown options using JOIN
$sql = "SELECT spesifikasibarang.SpesifikasiID,
        subkategori.NamaSubKategori,
        barangtersedia.NamaBarang,
        bentuk.NamaBentuk,
        warna.NamaWarna
    FROM spesifikasibarang
    JOIN barangtersedia ON spesifikasibarang.BarangID = barangtersedia.BarangID
    JOIN subkategori ON barangtersedia.SubID = subkategori.SubID
    JOIN bentuk ON spesifikasibarang.BentukID = bentuk.BentukID
    JOIN warna ON spesifikasibarang.WarnaID = warna.WarnaID";
$result = $conn->query($sql);

// Inisialisasi variabel
$isEdit = false;
$dataROP = null;

// Cek apakah sedang edit atau tambah
if (isset($_GET['ubahrop'])) {
    $isEdit = true;
    $ropID = $_GET['ubahrop'];

    $queryROP = $conn->query("SELECT rop.ROPID, rop.JumlahPermintaan, rop.LeadTime, 
                                      rop.SafetyStock, rop.Hasil, spesifikasibarang.SpesifikasiID 
                               FROM rop
                               JOIN spesifikasibarang ON rop.SpesifikasiID = spesifikasibarang.SpesifikasiID
                               WHERE ROPID = '$ropID'");
    $dataROP = $queryROP->fetch_assoc();

    if (!$dataROP) {
        echo "Data tidak ditemukan!";
        exit();
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $spekID = $_POST['spesifikasiID'];
    $safetyStock = $_POST['safetyStock'];

    // Hitung LeadTime dari tabel barangmasuk
    $leadTimeQuery = $conn->query("
        SELECT AVG(DATEDIFF(barangmasuk.TanggalMasuk, barangmasuk.TanggalPesan)) AS AvgLeadTime
        FROM barangmasuk
        JOIN detailbarangmasuk ON barangmasuk.BMID = detailbarangmasuk.BMID
        WHERE detailbarangmasuk.SpesifikasiID = '$spekID'
    ");
    $leadTime = ($leadTimeQuery->num_rows > 0) ? $leadTimeQuery->fetch_assoc()['AvgLeadTime'] : 0;

    // Hitung JumlahPermintaan dari tabel detailbarangkeluar
    $permintaanQuery = $conn->query("
        SELECT AVG(detailbarangkeluar.JumlahKeluar) AS AvgPermintaanHarian
        FROM detailbarangkeluar
        WHERE detailbarangkeluar.SpesifikasiID = '$spekID'
    ");
    $jumlahPermintaan = ($permintaanQuery->num_rows > 0) ? $permintaanQuery->fetch_assoc()['AvgPermintaanHarian'] : 0;

    // Kalkulasi hasil ROP
    $hasil = ($leadTime * $jumlahPermintaan) + $safetyStock;

    // Pengecekan existing data
    $existingQuery = $conn->query("SELECT * FROM rop WHERE SpesifikasiID = '$spekID'" . ($isEdit ? " AND ROPID != '$ropID'" : ""));

    if ($existingQuery->num_rows > 0) {
        echo "<script>alert('Data barang dan spesifikasinya sudah ada! Tidak dapat diinput ulang.');</script>";
    } else {
        if ($isEdit) {
            // Update data
            $updateQuery = "UPDATE rop SET 
                                SpesifikasiID = '$spekID', 
                                LeadTime = '$leadTime',
                                JumlahPermintaan = '$jumlahPermintaan',
                                SafetyStock = '$safetyStock',
                                Hasil = '$hasil'
                            WHERE ROPID = '$ropID'";

            if ($conn->query($updateQuery)) {
                header("Location: rop.php");
                exit();
            } else {
                echo "Error: " . $conn->error;
            }
        } else {
            // Insert data baru
            $insertQuery = "INSERT INTO rop (SpesifikasiID, LeadTime, JumlahPermintaan, SafetyStock, Hasil) 
                            VALUES ('$spekID', '$leadTime', '$jumlahPermintaan', '$safetyStock', '$hasil')";

            if ($conn->query($insertQuery)) {
                header("Location: rop.php");
                exit();
            } else {
                echo "Error: " . $conn->error;
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?php echo $isEdit ? "Edit ROP" : "Tambah ROP"; ?></title>
    <link href="css/app.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-beta.1/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Styling input, select, dan tombol */
        .popup-form input, 
        .popup-form button, 
        .popup-form select, 
        .form-control {
            padding: 6px 10px; /* Padding kecil */
            border: 1px solid rgba(0, 0, 0, 0.7) !important; /* Border tebal */
            border-radius: 5px; /* Sudut membulat */
            font-size: 13px; /* Ukuran font normal */
        }

        /* Select2 dropdown styling */
        .select2-container--default .select2-selection--single {
            height: 34px !important; /* Tinggi normal (34px default bootstrap) */
            padding: 6px 10px;
            border: 1px solid rgba(0, 0, 0, 0.7) !important;
            border-radius: 5px;
            font-size: 13px;
        }

        /* Tambahkan jarak antara field terakhir dan tombol */
        .form-actions {
            margin-top: 15px; /* Jarak kecil */
        }
    </style>
</head>

<body>
<?php include "header.php"; ?>

<main class="content">
<div class="container-fluid p-0">
    <div class="container-fluid">
        <div class="card shadow mb-4">
            <div class="row">
                <div class="col-sm-1"></div>
                <div class="col-sm-10">
                    <div class="jumbotron jumbotron-fluid"></div>
                    
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h1 class="h3 mb-3"><?php echo $isEdit ? "Edit ROP" : "Tambah ROP"; ?></h1>
                        </div>
                    
                        <form method="POST" class="popup-form">
                            <!-- Field Spesifikasi Barang -->
                            <div class="form-group">
                                <label for="spesifikasiID">Spesifikasi Barang</label>
                                <select name="spesifikasiID" id="spesifikasiID" class="form-control" required>
                                    <option value="">--Pilih Barang--</option>
                                    <?php
                                    if ($result->num_rows > 0) {
                                        while ($row = $result->fetch_assoc()) {
                                            $selected = ($isEdit && $row['SpesifikasiID'] == $dataROP['SpesifikasiID']) ? "selected" : "";
                                            echo "<option value='{$row['SpesifikasiID']}' $selected>
                                                    {$row['NamaSubKategori']} - {$row['NamaBarang']} - {$row['NamaBentuk']} - {$row['NamaWarna']}
                                                  </option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Field Safety Stock -->
                            <div class="form-group">
                                <label for="safetyStock">Safety Stock</label>
                                <input type="number" name="safetyStock" id="safetyStock" class="form-control" min="0"
                                   value="<?php echo $isEdit ? htmlspecialchars($dataROP['SafetyStock']) : ''; ?>" required>
                            </div>

                            <!-- Tombol Simpan dan Batal -->
                            <div class="form-actions">
                                <button type="submit" style="background-color: #222e3c" class="btn btn-primary">
                                    <?php echo $isEdit ? "Ubah" : "Simpan"; ?>
                                </button>
                                <a href="rop.php" class="btn btn-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="js/app.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-beta.1/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#spesifikasiID').select2({
            placeholder: "--Pilih Barang--",
        });
    });
</script>
</body>

</html>
