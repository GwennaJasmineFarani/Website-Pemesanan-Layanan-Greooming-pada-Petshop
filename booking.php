
<?php
require 'config.php';

// Memastikan pelanggan sudah login sebelum melakukan pemesanan
need_login();

// Mengubah nama layanan dari database menjadi nama yang ditampilkan di halaman
function normalizeServiceType($type) {
    if ($type === 'Mandi saja') {
        return 'Mandi';
    }

    if ($type === 'Full grooming') {
        return 'Grooming';
    }

    return '';
}

// Mengambil semua layanan grooming yang aktif dari database
$services = $pdo->query(
    "SELECT * FROM services WHERE active = 1"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil semua pilihan shampoo yang masih aktif
// Data diurutkan berdasarkan nama shampoo secara alfabet
$shampoos = $pdo->query(
    "SELECT * FROM shampoos WHERE active = 1 ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// untuk menyimpan pesan kesalahan
$msg = '';

// Menyiapkan contoh awal untuk setiap formulir pemesanan
$pet = '';
$animal = 'Kucing';
$size = 'Kecil';
$typeLabel = 'Mandi';
$shampooId = '';
$date = '';
$time = '';
$notes = '';

// Memeriksa apakah formulir dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mengambil ID layanan dan ID shampoo dari formulir
    // (int) digunakan untuk mengubah nilai menjadi bilangan bulat
    $sid = (int)($_POST['service_id'] ?? 0);
    $shampooId = (int)($_POST['shampoo_id'] ?? 0);

    // Mengambil data yang diisi pelanggan dari formulir
    $pet = trim($_POST['pet_name'] ?? '');
    $date = $_POST['booking_date'] ?? '';
    $time = $_POST['booking_time'] ?? '';
    $animal = $_POST['animal'] ?? '';
    $size = $_POST['size'] ?? '';
    $typeLabel = $_POST['service_type'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    // Memeriksa apakah layanan yang dipilih tersedia dan masih aktif
    $query = $pdo->prepare(
        "SELECT * FROM services
         WHERE id = ?
         AND animal = ?
         AND size = ?
         AND active = 1"
    );

    // Menjalankan ID, jenis, dan ukuran hewan
    $query->execute([$sid, $animal, $size]);

    // Mengambil data layanan yang ditemukan
    $sv = $query->fetch(PDO::FETCH_ASSOC);

    // Memastikan layanan ditemukan dan jenis layanan sesuai pilihan pelanggan
    if (
        !$sv ||
        normalizeServiceType($sv['service_type']) !== $typeLabel
    ) {
        $sv = false;
    }

    // Memeriksa apakah shampoo yang dipilih tersedia dan masih aktif
    $shampooQuery = $pdo->prepare(
        "SELECT * FROM shampoos
         WHERE id = ?
         AND active = 1"
    );

    // Menjalankan berdasarkan ID shampoo
    $shampooQuery->execute([$shampooId]);

    // Mengambil data shampoo dari database
    $shampoo = $shampooQuery->fetch(PDO::FETCH_ASSOC);

    // Memvalidasi jenis hewan agar hanya Kucing atau Anjing
    $validAnimal = in_array(
        $animal,
        ['Kucing', 'Anjing'],
        true
    );

    // Memvalidasi ukuran hewan agar hanya Kecil, Sedang, atau Besar
    $validSize = in_array(
        $size,
        ['Kecil', 'Sedang', 'Besar'],
        true
    );

    // Memvalidasi jenis layanan agar hanya Mandi atau Grooming
    $validType = in_array(
        $typeLabel,
        ['Mandi', 'Grooming'],
        true
    );

    // Memeriksa apakah tanggal yang dimasukkan sesuai format tahun-bulan-hari
    $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

    // Memastikan tanggal valid dan tidak lebih awal dari tanggal hari ini
    $validDate = $dateObject
        && $dateObject->format('Y-m-d') === $date
        && $date >= date('Y-m-d');

    // Memeriksa format jam agar sesuai dengan HH:MM
    $validTime = preg_match('/^\d{2}:\d{2}$/', $time);

    // Memastikan seluruh data pemesanan sudah memenuhi validasi
    if (
        $sv &&
        $shampoo &&
        $pet !== '' &&
        $validAnimal &&
        $validSize &&
        $validType &&
        $validDate &&
        $validTime
    ) {

        
try {
    // Mengambil harga layanan saat pelanggan melakukan pemesanan
    $servicePrice = (float) $sv['price'];

    // Mengambil harga tambahan shampoo saat pemesanan
    $shampooPrice = (float) $shampoo['extra_price'];

    // Menghitung total harga saat pemesanan
    $totalPrice = $servicePrice + $shampooPrice;

    // Memastikan ketiga harga memiliki nilai
    if (
        !is_finite($servicePrice) ||
        !is_finite($shampooPrice) ||
        !is_finite($totalPrice)
    ) {
        throw new Exception('Perhitungan harga tidak valid.');
    }

    // Menyimpan pemesanan beserta harga saat transaksi
    $insert = $pdo->prepare("
        INSERT INTO bookings (
            user_id,
            pet_name,
            animal,
            size,
            service_id,
            shampoo_id,
            booking_date,
            booking_time,
            notes,
            service_price,
            shampoo_price,
            total_price
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ");


    // Menjalankan penyimpanan data pemesanan
    $insert->execute([
        $_SESSION['user']['id'],
        $pet,
        $animal,
        $size,
        $sid,
        $shampooId,
        $date,
        $time,
        $notes,
        $servicePrice,
        $shampooPrice,
        $totalPrice
    ]);

    // Memastikan data harga berhasil tersimpan
    $check = $pdo->prepare("
        SELECT service_price, shampoo_price, total_price
        FROM bookings
        WHERE id = ?
    ");

    $check->execute([$pdo->lastInsertId()]);
    $savedBooking = $check->fetch(PDO::FETCH_ASSOC);

    if (
        !$savedBooking ||
        $savedBooking['service_price'] === null ||
        $savedBooking['shampoo_price'] === null ||
        $savedBooking['total_price'] === null
    ) {
        throw new Exception('Harga pemesanan belum berhasil tersimpan.');
    }

    // Mengarahkan pelanggan ke halaman Pesanan Saya
    header('Location: my_bookings.php?created=1');
    exit;

} catch (Throwable $e) {

    // Mencatat kesalahan untuk pemeriksaan di hosting
    error_log('PawCare Booking Error: ' . $e->getMessage());

    // Menampilkan pesan kesalahan kepada pelanggan
    $msg = 'Gagal menyimpan pemesanan. Silakan coba kembali.';
}

    } else {
        // Menampilkan pesan jika ada data yang tidak sesuai atau tidak valid
        $msg = 'Periksa kembali data pemesanan. Pastikan layanan dan shampoo tersedia.';
    }
}

// judul halaman
$page_title = 'Pesan Grooming';

// Memanggil header untuk menampilkan bagian atas halaman
require 'header.php';
?>

<!-- Bagian utama halaman pemesanan grooming -->
<section class="booking-page">

    <!-- Menampilkan judul dan deskripsi halaman -->
    <div class="booking-heading">
        <div class="booking-heading-text">
            <span class="booking-eyebrow">PAWCARE GROOMING</span>
            <h1>Pesan Layanan Grooming</h1>
            <p>
                Berikan perawatan terbaik untuk hewan kesayanganmu.
                Isi formulir berikut untuk membuat pemesanan.
            </p>
        </div>

        <!-- Ikon halaman -->
        <div class="booking-heading-icon">🐾</div>
    </div>

    <!-- Menampilkan pesan kesalahan jika proses pemesanan gagal -->
    <?php if ($msg): ?>
        <div class="booking-alert">
            <span>!</span>
            <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <!-- Mengatur tata letak formulir dan informasi tambahan -->
    <div class="booking-layout">

        <!-- Formulir pemesanan menggunakan metode POST -->
        <form class="booking-form" method="post" id="bookingForm">

            <!-- Bagian 1: Mengisi informasi hewan -->
            <div class="booking-section">

                <div class="booking-section-title">
                    <span class="booking-step">01</span>
                    <div>
                        <h2>Informasi Hewan</h2>
                        <p>Masukkan informasi hewan yang akan dirawat.</p>
                    </div>
                </div>

                <div class="booking-fields">

                    <!-- Input untuk nama hewan -->
                    <label class="booking-field booking-full">
                        <span>Nama Hewan</span>
                        <input
                            type="text"
                            name="pet_name"
                            value="<?= e($pet) ?>"
                            placeholder="Contoh: Mochi"
                            maxlength="100"
                            required
                        >
                    </label>

                    <!-- Pilihan jenis hewan -->
                    <label class="booking-field">
                        <span>Jenis Hewan</span>
                        <select name="animal" id="animal" required>
                            <option value="Kucing" <?= $animal === 'Kucing' ? 'selected' : '' ?>>Kucing</option>
                            <option value="Anjing" <?= $animal === 'Anjing' ? 'selected' : '' ?>>Anjing</option>
                        </select>
                    </label>

                    <!-- Pilihan ukuran hewan -->
                    <label class="booking-field">
                        <span>Ukuran Hewan</span>
                        <select name="size" id="size" required>
                            <option value="Kecil" <?= $size === 'Kecil' ? 'selected' : '' ?>>Kecil</option>
                            <option value="Sedang" <?= $size === 'Sedang' ? 'selected' : '' ?>>Sedang</option>
                            <option value="Besar" <?= $size === 'Besar' ? 'selected' : '' ?>>Besar</option>
                        </select>
                    </label>

                </div>
            </div>

            <!-- Bagian 2: Memilih layanan grooming dan shampoo -->
            <div class="booking-section">

                <div class="booking-section-title">
                    <span class="booking-step">02</span>
                    <div>
                        <h2>Pilih Layanan</h2>
                        <p>Tentukan jenis perawatan dan shampoo.</p>
                    </div>
                </div>

                <div class="booking-fields">

                    <!-- Pilihan jenis layanan -->
                    <label class="booking-field booking-full">
                        <span>Jenis Layanan</span>
                        <select name="service_type" id="service_type" required>
                            <option value="Mandi" <?= $typeLabel === 'Mandi' ? 'selected' : '' ?>>Mandi</option>
                            <option value="Grooming" <?= $typeLabel === 'Grooming' ? 'selected' : '' ?>>Full Grooming</option>
                        </select>
                    </label>

                    <!-- Menampilkan pilihan shampoo yang diambil dari database -->
                    <label class="booking-field booking-full">
                        <span>Jenis Shampoo</span>
                        <select name="shampoo_id" id="shampoo_id" required>
                            <option value="">Pilih jenis shampoo</option>

                            <?php foreach ($shampoos as $s): ?>
                                <option
                                    value="<?= (int)$s['id'] ?>"
                                    data-price="<?= (float)$s['extra_price'] ?>"
                                >
                                    <?= e($s['name']) ?>
                                    (+Rp<?= number_format((float)$s['extra_price'], 0, ',', '.') ?>)
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </label>

                </div>

                <!-- Input tersembunyi untuk menyimpan ID layanan yang dipilih -->
                <input type="hidden" name="service_id" id="service_id">

                <!-- Kartu untuk menampilkan rincian estimasi biaya -->
                <div class="booking-price-card">

                    <div class="booking-price-icon">💰</div>

                    <div class="booking-price-info">

                        <span>Rincian Estimasi Biaya</span>

                        <!-- Menampilkan harga layanan grooming -->
                        <div class="booking-price-detail">
                            <span>Harga Grooming</span>
                            <strong id="groomingPrice">-</strong>
                        </div>

                        <!-- Menampilkan biaya tambahan shampoo -->
                        <div class="booking-price-detail">
                            <span>Tambahan Shampoo</span>
                            <strong id="shampooPrice">-</strong>
                        </div>

                        <!-- Menampilkan hasil total estimasi biaya -->
                        <div class="booking-price-total">
                            <span>Total Estimasi</span>
                            <strong id="price">Pilih layanan</strong>
                        </div>

                        <!-- Keterangan mengenai estimasi biaya -->
                        <small id="priceInfo">
                            Pilih layanan dan shampoo untuk melihat estimasi biaya.
                        </small>

                    </div>
                </div>

            </div>

            <!-- Bagian 3: Mengisi jadwal pemesanan -->
            <div class="booking-section">

                <div class="booking-section-title">
                    <span class="booking-step">03</span>
                    <div>
                        <h2>Jadwal Pemesanan</h2>
                        <p>Pilih tanggal dan waktu yang diinginkan.</p>
                    </div>
                </div>

                <div class="booking-fields">

                    <!-- Input untuk memilih tanggal grooming -->
                    <label class="booking-field">
                        <span>Tanggal Grooming</span>
                        <input
                            type="date"
                            name="booking_date"
                            value="<?= e($date) ?>"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >
                    </label>

                    <!-- Input untuk memilih jam grooming -->
                    <label class="booking-field">
                        <span>Jam Grooming</span>
                        <input
                            type="time"
                            name="booking_time"
                            value="<?= e($time) ?>"
                            required
                        >
                    </label>

                    <!-- Input catatan tambahan yang bersifat opsional -->
                    <label class="booking-field booking-full">
                        <span>Catatan Tambahan <small>(Opsional)</small></span>
                        <textarea
                            name="notes"
                            rows="4"
                            placeholder="Tuliskan informasi khusus tentang hewan kesayanganmu..."
                        ><?= e($notes) ?></textarea>
                    </label>

                </div>
            </div>

            <!-- Bagian tombol untuk mengirim formulir pemesanan -->
            <div class="booking-submit-area">

                <div class="booking-submit-note">
                    <span>🔒</span>
                    <small>
                        Pastikan informasi pemesanan sudah benar sebelum dikirim.
                    </small>
                </div>

                <!-- Tombol dinonaktifkan sampai pilihan layanan dan shampoo valid -->
                <button
                    class="booking-submit"
                    type="submit"
                    id="submitBooking"
                    disabled
                >
                    <span>Kirim Pemesanan</span>
                    <span>→</span>
                </button>

            </div>

        </form>

        <!-- Bagian samping yang berisi informasi dan keunggulan layanan -->
        <aside class="booking-side">

            <div class="booking-side-card">

                <!-- gambar hewan -->
                <div class="booking-side-illustration">🐶 🐱</div>

                <h3>Perawatan Terbaik untuk Sahabatmu</h3>

                <p>
                    Kami siap membantu menjaga kebersihan dan kenyamanan
                    hewan kesayanganmu melalui layanan grooming.
                </p>

                <!-- Daftar keunggulan layanan PawCare Grooming -->
                <div class="booking-benefit">
                    <span>✓</span>
                    Pilihan layanan sesuai kebutuhan
                </div>

                <div class="booking-benefit">
                    <span>✓</span>
                    Beragam pilihan shampoo
                </div>

                <div class="booking-benefit">
                    <span>✓</span>
                    Estimasi biaya otomatis
                </div>

                <div class="booking-benefit">
                    <span>✓</span>
                    Jadwal pemesanan lebih mudah
                </div>

            </div>

        </aside>

    </div>
</section>

<script>


const serviceData = <?= json_encode(
    array_map(function ($s) {
        return [
            'id' => (int)$s['id'],
            'animal' => trim($s['animal']),
            'size' => trim($s['size']),
            'type' => trim(normalizeServiceType($s['service_type'])),
            'price' => (float)$s['price']
        ];
    }, $services),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

// Mengambil elemen pilihan jenis hewan dari HTML
const animalInput = document.getElementById('animal');

// Mengambil elemen pilihan ukuran hewan
const sizeInput = document.getElementById('size');

// Mengambil elemen pilihan jenis layanan
const typeInput = document.getElementById('service_type');

// Mengambil elemen pilihan shampoo
const shampooInput = document.getElementById('shampoo_id');

// Mengambil input tersembunyi untuk menyimpan ID layanan
const serviceIdInput = document.getElementById('service_id');

// Mengambil elemen untuk menampilkan harga grooming
const groomingPrice = document.getElementById('groomingPrice');

// Mengambil elemen untuk menampilkan biaya tambahan shampoo
const shampooPrice = document.getElementById('shampooPrice');

// Mengambil elemen untuk menampilkan total estimasi biaya
const priceOutput = document.getElementById('price');

// Mengambil elemen untuk menampilkan informasi harga
const priceInfo = document.getElementById('priceInfo');

// Mengambil tombol kirim pemesanan
const submitButton = document.getElementById('submitBooking');

// Fungsi untuk mengubah angka menjadi format mata uang Rupiah
function rupiah(value) {
    return 'Rp' + Number(value).toLocaleString('id-ID');
}

// Fungsi untuk memperbarui harga berdasarkan pilihan pelanggan
function updatePrice() {

    // Mengambil nilai pilihan jenis, ukuran, dan layanan
    const animal = animalInput.value.trim();
    const size = sizeInput.value.trim();
    const type = typeInput.value.trim();

    // Mencari layanan yang sesuai dengan pilihan pelanggan
    const selectedService = serviceData.find(service => {
        return service.animal === animal &&
               service.size === size &&
               service.type === type;
    });

    // Mengambil pilihan shampoo yang sedang dipilih pelanggan
    const shampooOption =
        shampooInput.options[shampooInput.selectedIndex];

    // Memeriksa apakah pelanggan sudah memilih shampoo yang tersedia
    const hasShampoo =
        shampooInput.value !== '' &&
        shampooOption &&
        shampooOption.dataset.price !== undefined;

    // Jika layanan tidak ditemukan, tampilkan informasi bahwa layanan belum tersedia
    if (!selectedService) {
        serviceIdInput.value = '';
        groomingPrice.textContent = '-';
        shampooPrice.textContent = '-';
        priceOutput.textContent = 'Belum tersedia';
        priceInfo.textContent =
            'Layanan untuk jenis dan ukuran hewan ini belum tersedia.';
        submitButton.disabled = true;
        return;
    }

    // Jika shampoo belum dipilih, tampilkan harga layanan saja
    if (!hasShampoo) {
        serviceIdInput.value = selectedService.id;
        groomingPrice.textContent = rupiah(selectedService.price);
        shampooPrice.textContent = '-';
        priceOutput.textContent = 'Pilih shampoo';
        priceInfo.textContent =
            'Silakan pilih jenis shampoo terlebih dahulu.';
        submitButton.disabled = true;
        return;
    }

    // Mengambil harga tambahan shampoo
    const extraPrice = Number(shampooOption.dataset.price);

    // Menghitung total biaya grooming ditambah biaya shampoo
    const totalPrice = selectedService.price + extraPrice;

    // Menyimpan ID layanan yang sesuai ke input tersembunyi
    serviceIdInput.value = selectedService.id;

    // Menampilkan harga grooming, tambahan shampoo, dan total biaya
    groomingPrice.textContent = rupiah(selectedService.price);
    shampooPrice.textContent = rupiah(extraPrice);
    priceOutput.textContent = rupiah(totalPrice);

    // Menampilkan keterangan estimasi biaya
    priceInfo.textContent =
        'Estimasi berdasarkan layanan dan shampoo pilihanmu.';

    // Mengaktifkan tombol jika layanan dan shampoo sudah dipilih
    submitButton.disabled = false;
}

// Memperbarui harga ketika jenis hewan berubah
animalInput.addEventListener('change', updatePrice);

// Memperbarui harga ketika ukuran hewan berubah
sizeInput.addEventListener('change', updatePrice);

// Memperbarui harga ketika jenis layanan berubah
typeInput.addEventListener('change', updatePrice);

// Memperbarui harga ketika pilihan shampoo berubah
shampooInput.addEventListener('change', updatePrice);

// Memeriksa formulir ketika pelanggan menekan tombol kirim
document.getElementById('bookingForm').addEventListener(
    'submit',
    function (event) {

        // Memperbarui dan memeriksa kembali pilihan layanan serta harga
        updatePrice();

        // Mencegah formulir dikirim jika layanan atau shampoo belum valid
        if (
            !serviceIdInput.value ||
            !shampooInput.value ||
            submitButton.disabled
        ) {
            event.preventDefault();
            return;
        }

        // Menonaktifkan tombol agar tidak dikirim berulang kali
        submitButton.disabled = true;

        // Mengubah tulisan tombol menjadi Mengirim...
        submitButton.querySelector('span:first-child').textContent =
            'Mengirim...';
    }
);

// Menjalankan perhitungan harga ketika halaman pertama kali dibuka
updatePrice();
</script>

<?php
// Memanggil footer untuk menampilkan bagian bawah halaman
require 'footer.php';
?>
