
<?php
require 'config.php';

// Memastikan hanya admin yang dapat mengakses dashboard.
need_admin();

// Daftar nama bulan untuk filter dan grafik.
$nama_bulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

// FILTER PERIODE
// Mengambil pilihan periode dari URL. Default bulanan.
$periode = $_GET['periode'] ?? 'bulanan';

// Memastikan periode hanya menggunakan pilihan bulan atau tahun.
if (!in_array($periode, ['bulanan', 'tahunan'])) {
    $periode = 'bulanan';
}

// Mengambil tahun yang dipilih.
$tahun = (int) ($_GET['tahun'] ?? date('Y'));

// Memvalidasi tahun.
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

// Mengambil nomor bulan yang dipilih.
$bulan = (int) ($_GET['bulan'] ?? date('n'));

// Memastikan nomor bulan berada dalam rentang 1 sampai 12.
if ($bulan < 1 || $bulan > 12) {
    $bulan = (int) date('n');
}

// RENTANG TANGGAL
// Menentukan batas tanggal berdasarkan periode laporan.
if ($periode === 'bulanan') {

    // Tanggal awal bulan.
    $awal = new DateTimeImmutable(
        sprintf('%04d-%02d-01', $tahun, $bulan)
    );

    // Tanggal awal bulan berikutnya.
    $akhir = $awal->modify('+1 month');

} else {

    // Tanggal awal tahun.
    $awal = new DateTimeImmutable("$tahun-01-01");

    // Tanggal awal tahun berikutnya.
    $akhir = $awal->modify('+1 year');
}

// Mengubah tanggal menjadi format YYYY-MM-DD.
$tanggal_awal = $awal->format('Y-m-d');
$tanggal_akhir = $akhir->format('Y-m-d');

// RINGKASAN PENJUALAN
// Menghitung jumlah pesanan selesai dan total pendapatan.
$sql = "
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(b.total_price), 0) AS total_pendapatan
    FROM bookings b
    WHERE b.status = 'Selesai'
    AND b.booking_date >= ?
    AND b.booking_date < ?
";

// Menyiapkan dan menjalankan query.
$stmt = $pdo->prepare($sql);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);

// Mengambil hasil ringkasan.
$ringkasan = $stmt->fetch(PDO::FETCH_ASSOC);

// DATA GRAFIK
// Mengambil tanggal dan total harga dari setiap pesanan selesai.
$sql_grafik = "
    SELECT
        DAY(b.booking_date) AS hari,
        MONTH(b.booking_date) AS bulan,
        b.total_price
    FROM bookings b
    WHERE b.status = 'Selesai'
    AND b.booking_date >= ?
    AND b.booking_date < ?
";

// Menyiapkan dan menjalankan query grafik.
$stmt = $pdo->prepare($sql_grafik);
$stmt->execute([$tanggal_awal, $tanggal_akhir]);

// Mengambil seluruh data grafik.
$data_grafik = $stmt->fetchAll(PDO::FETCH_ASSOC);

// OLAH DATA GRAFIK
// Menyiapkan array label dan nilai pendapatan.
$labels = [];
$nilai = [];

// Jika periode bulanan, pendapatan dikelompokkan berdasarkan minggu.
if ($periode === 'bulanan') {

    // Membuat lima kelompok minggu.
    for ($i = 1; $i <= 5; $i++) {
        $labels[] = "Minggu $i";
        $nilai[$i] = 0;
    }

    // Mengelompokkan transaksi berdasarkan tanggal.
    foreach ($data_grafik as $data) {

        // Menghitung kelompok minggu.
        $minggu = (int) ceil($data['hari'] / 7);

        // Menambahkan total harga pesanan ke minggu terkait.
        $nilai[$minggu] += (float) $data['total_price'];
    }

} else {

    // Jika periode tahunan, membuat kelompok 12 bulan.
    for ($i = 1; $i <= 12; $i++) {
        $labels[] = $nama_bulan[$i];
        $nilai[$i] = 0;
    }

    // Mengelompokkan transaksi berdasarkan bulan.
    foreach ($data_grafik as $data) {

        // Mengambil nomor bulan.
        $nomor_bulan = (int) $data['bulan'];

        // Menambahkan pendapatan ke bulan terkait.
        $nilai[$nomor_bulan] += (float) $data['total_price'];
    }
}

// Mengubah array nilai menjadi array berurutan.
$nilai_grafik = array_values($nilai);

// FORMAT RUPIAH
// Membuat fungsi untuk format mata uang Rupiah.
if (!function_exists('rupiah')) {
    function rupiah($angka) {
        return 'Rp' . number_format((float) $angka, 0, ',', '.');
    }
}

// Mengambil jumlah pesanan.
$total_pesanan = (int) ($ringkasan['total_pesanan'] ?? 0);

// Mengambil total pendapatan.
$total_pendapatan = (float) ($ringkasan['total_pendapatan'] ?? 0);

// Menentukan judul halaman.
$page_title = 'Dashboard Admin';

// Memanggil header.
require 'header.php';
?>

<!-- DASHBOARD -->
<section class="dashboard-page">

    <!-- JUDUL DASHBOARD -->
    <div class="page-head dashboard-heading">
        <span class="eyebrow">ADMIN PANEL</span>

        <h1>Dashboard Pengelolaan</h1>

        <p>
            Selamat datang di halaman pengelolaan PawCare Grooming.
            Pantau ringkasan pesanan dan pendapatan di sini.
        </p>
    </div>

    <!-- FILTER -->
    <div class="panel dashboard-filter">

        <div class="filter-heading">
            <div>
                <span class="eyebrow">LAPORAN</span>
                <h2>Rangkuman Penjualan</h2>
                <p>Pilih periode untuk melihat laporan penjualan.</p>
            </div>

            <div class="filter-icon">📊</div>
        </div>

        <form method="GET" class="filter-form">

            <div class="filter-field">
                <label for="periode">Periode</label>

                <select name="periode" id="periode">
                    <option value="bulanan"
                        <?= $periode === 'bulanan' ? 'selected' : '' ?>>
                        Per Bulan
                    </option>

                    <option value="tahunan"
                        <?= $periode === 'tahunan' ? 'selected' : '' ?>>
                        Per Tahun
                    </option>
                </select>
            </div>

            <!-- Pilihan bulan hanya muncul pada periode bulanan. -->
            <?php if ($periode === 'bulanan'): ?>
                <div class="filter-field">
                    <label for="bulan">Bulan</label>

                    <select name="bulan" id="bulan">
                        <?php foreach ($nama_bulan as $nomor => $nama): ?>
                            <option value="<?= $nomor ?>"
                                <?= $bulan === $nomor ? 'selected' : '' ?>>
                                <?= htmlspecialchars($nama) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Pilihan tahun laporan. -->
            <div class="filter-field">
                <label for="tahun">Tahun</label>

                <select name="tahun" id="tahun">
                    <?php
                    $tahun_sekarang = (int) date('Y');

                    for ($y = $tahun_sekarang; $y >= 2024; $y--):
                    ?>
                        <option value="<?= $y ?>"
                            <?= $tahun === $y ? 'selected' : '' ?>>
                            <?= $y ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Tombol filter laporan. -->
            <button type="submit" class="button filter-button">
                <span>⌕</span> Tampilkan
            </button>

        </form>
    </div>

    <!-- STATISTIK -->
    <div class="dashboard-stats">

        <!-- TOTAL PESANAN -->
        <div class="stat-card stat-blue">
            <div class="stat-top">
                <div>
                    <p>Total Pesanan Selesai</p>
                    <h2>
                        <?= number_format($total_pesanan, 0, ',', '.') ?>
                    </h2>
                </div>

                <div class="stat-icon">🐾</div>
            </div>

            <div class="stat-bottom">
                <span>✓</span> Pesanan berhasil diselesaikan
            </div>
        </div>

        <!-- TOTAL PENDAPATAN -->
        <div class="stat-card stat-light">
            <div class="stat-top">
                <div>
                    <p>Total Pendapatan</p>
                    <h2><?= rupiah($total_pendapatan) ?></h2>
                </div>

                <div class="stat-icon">💰</div>
            </div>

            <div class="stat-bottom">
                <span>↗</span> Dari pesanan yang sudah selesai
            </div>
        </div>

    </div>

    <!-- GRAFIK -->
    <div class="panel dashboard-chart">

        <div class="chart-heading">
            <div>
                <span class="eyebrow">STATISTIK</span>

                <h2>
                    Grafik Penjualan
                    <?= $periode === 'bulanan'
                        ? 'Bulan ' . htmlspecialchars($nama_bulan[$bulan])
                        : 'Tahun ' . $tahun ?>
                </h2>

                <p>
                    <?= $periode === 'bulanan'
                        ? 'Perbandingan pendapatan berdasarkan minggu.'
                        : 'Perbandingan pendapatan berdasarkan bulan.' ?>
                </p>
            </div>

            <div class="chart-icon">📈</div>
        </div>

        <div class="chart-container">
            <canvas id="grafikPenjualan"></canvas>
        </div>

        <div class="chart-footer">
            <span class="chart-dot"></span>
            Pendapatan dari pesanan selesai
        </div>

    </div>

</section>

<!-- CHART JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Mengambil elemen canvas grafik.
    const canvas = document.getElementById('grafikPenjualan');

    // Memastikan canvas dan Chart.js tersedia.
    if (!canvas || typeof Chart === 'undefined') return;

    // Mengambil data dari PHP.
    const labels = <?= json_encode($labels) ?>;
    const dataPenjualan = <?= json_encode($nilai_grafik) ?>;

    // Mengambil konteks canvas.
    const ctx = canvas.getContext('2d');

    // Membuat gradasi warna grafik.
    const gradient = ctx.createLinearGradient(0, 0, 0, 350);
    gradient.addColorStop(0, 'rgba(40, 120, 184, 0.85)');
    gradient.addColorStop(1, 'rgba(40, 120, 184, 0.18)');

    // Membuat grafik penjualan.
    new Chart(ctx, {
        type: 'bar',

        data: {
            labels: labels,

            datasets: [{
                label: 'Pendapatan',
                data: dataPenjualan,
                backgroundColor: gradient,
                borderColor: '#2878B8',
                borderWidth: 1,
                borderRadius: 9,
                borderSkipped: false,
                maxBarThickness: 55,
                hoverBackgroundColor: '#174A7E'
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            },

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    backgroundColor: '#20354A',

                    titleFont: {
                        family: 'DM Sans',
                        size: 13
                    },

                    bodyFont: {
                        family: 'DM Sans',
                        size: 12
                    },

                    padding: 13,
                    cornerRadius: 9,

                    callbacks: {
                        label: function(context) {
                            return 'Pendapatan: Rp' +
                                new Intl.NumberFormat('id-ID')
                                .format(context.raw);
                        }
                    }
                }
            },

            scales: {

                // Sumbu horizontal.
                x: {
                    grid: {
                        display: false
                    },

                    border: {
                        display: false
                    },

                    ticks: {
                        color: '#71869B',

                        font: {
                            family: 'DM Sans',
                            size: 12
                        }
                    }
                },

                // Sumbu vertikal.
                y: {
                    beginAtZero: true,

                    border: {
                        display: false,
                        dash: [4, 4]
                    },

                    grid: {
                        color: '#EAF0F6'
                    },

                    ticks: {
                        color: '#71869B',
                        padding: 10,

                        callback: function(value) {
                            return 'Rp' +
                                new Intl.NumberFormat('id-ID')
                                .format(value);
                        }
                    }
                }
            }
        }
    });

});
</script>

<?php
// Memanggil footer.
require 'footer.php';
?>
