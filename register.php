<?php
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pw = $_POST['password'];

    if (
        $name &&
        filter_var($email, FILTER_VALIDATE_EMAIL) &&
        strlen($pw) >= 6
    ) {
        try {
            $s = $pdo->prepare("
                INSERT INTO users(name, email, password, role)
                VALUES(?,?,?,'customer')
            ");

            $s->execute([
                $name,
                $email,
                password_hash($pw, PASSWORD_DEFAULT)
            ]);

            header('Location: login.php?registered=1');
            exit;

        } catch (PDOException $ex) {
            $error = 'Email sudah terdaftar.';
        }

    } else {
        $error = 'Lengkapi data. Password minimal 6 karakter.';
    }
}

$page_title = 'Daftar';

require 'header.php';
?>

<div class="auth">

    <h1>Buat akun</h1>

    <p>Daftar untuk melakukan pemesanan grooming.</p>

    <?php if ($error): ?>
        <div class="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post">

        <label>Nama lengkap</label>
        <input name="name" required>

        <label>Email</label>
        <input type="email" name="email" required>

        <label>Password (min. 6 karakter)</label>
        <input
            type="password"
            name="password"
            minlength="6"
            required
        >

        <button class="button full">Daftar</button>

    </form>

    <p>
        Sudah punya akun?
        <a href="login.php">Masuk</a>
    </p>

</div>

<?php require 'footer.php'; ?>