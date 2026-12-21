<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

$userId = (int) current_user()['id'];
$message = '';
$messageType = 'success';

// Ambil data pengguna
$stmt = $mysqli->prepare(
    "SELECT id, name, username, password_hash, role, avatar
     FROM users WHERE id = ? LIMIT 1"
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    exit('Data pengguna tidak ditemukan.');
}

// Proses pembaruan profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $username === '') {
        $message = 'Nama dan username wajib diisi.';
        $messageType = 'error';
    } else {
        // Periksa username agar tidak digunakan akun lain
        $check = $mysqli->prepare(
            "SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1"
        );
        $check->bind_param('si', $username, $userId);
        $check->execute();
        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = 'Username sudah digunakan akun lain.';
            $messageType = 'error';
        } else {
            $avatar = $user['avatar'];
            $uploadedFile = null;

            // Proses upload foto profil
            if (
                isset($_FILES['avatar']) &&
                $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                    $message = 'Upload foto gagal.';
                    $messageType = 'error';
                } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                    $message = 'Ukuran foto maksimal 2 MB.';
                    $messageType = 'error';
                } else {
                    $mime = mime_content_type($_FILES['avatar']['tmp_name']);

                    $allowed = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($allowed[$mime])) {
                        $message = 'Format foto harus JPG, PNG, atau WEBP.';
                        $messageType = 'error';
                    } else {
                        $folder = UPLOAD_DIR . '/profiles';

                        if (!is_dir($folder)) {
                            mkdir($folder, 0755, true);
                        }

                        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                        $destination = $folder . '/' . $filename;

                        if (
                            move_uploaded_file(
                                $_FILES['avatar']['tmp_name'],
                                $destination
                            )
                        ) {
                            $uploadedFile = $filename;
                            $avatar = $filename;
                        } else {
                            $message = 'Foto gagal disimpan.';
                            $messageType = 'error';
                        }
                    }
                }
            }

            // Verifikasi dan perubahan password
            if (
                $message === '' &&
                ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '')
            ) {

                if (!password_verify($oldPassword, $user['password_hash'])) {
                    $message = 'Password lama tidak sesuai.';
                    $messageType = 'error';
                } elseif (strlen($newPassword) < 8) {
                    $message = 'Password baru minimal 8 karakter.';
                    $messageType = 'error';
                } elseif ($newPassword !== $confirmPassword) {
                    $message = 'Konfirmasi password tidak sama.';
                    $messageType = 'error';
                }
            }

            if ($message === '') {
                if ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '') {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                    $update = $mysqli->prepare(
                        "UPDATE users
                         SET name = ?, username = ?, avatar = ?, password_hash = ?
                         WHERE id = ?"
                    );
                    $update->bind_param(
                        'ssssi',
                        $name,
                        $username,
                        $avatar,
                        $newHash,
                        $userId
                    );
                } else {
                    $update = $mysqli->prepare(
                        "UPDATE users
                         SET name = ?, username = ?, avatar = ?
                         WHERE id = ?"
                    );
                    $update->bind_param(
                        'sssi',
                        $name,
                        $username,
                        $avatar,
                        $userId
                    );
                }

                if ($update->execute()) {
                    // Perbarui data session
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['username'] = $username;

                    // Hapus foto lama jika ada foto baru
                    if ($uploadedFile && !empty($user['avatar'])) {
                        $oldFile = UPLOAD_DIR . '/profiles/' . basename($user['avatar']);

                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    $message = 'Profil berhasil diperbarui.';
                    $user['name'] = $name;
                    $user['username'] = $username;
                    $user['avatar'] = $avatar;
                } else {
                    $message = 'Gagal memperbarui profil.';
                    $messageType = 'error';
                }

                $update->close();
            }
        }
    }
}

$avatarUrl = !empty($user['avatar'])
    ? dirname(BASE_URL) . '/uploads/profiles/' . rawurlencode($user['avatar'])
    : '';

ob_start();
include __DIR__ . '/partials/header.php';
?>

<div class="profile-page">

    <div class="profile-heading">
        <div>
            <h2>Profil Pengguna</h2>
            <p>Kelola informasi akun dan keamanan Anda.</p>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="profile-alert <?= e($messageType) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div class="profile-layout">

            <section class="card profile-card">

                <div class="profile-avatar">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= e($avatarUrl) ?>" alt="Foto Profil">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
                        </div>
                    <?php endif; ?>

                    <h3><?= e($user['name']) ?></h3>
                    <p><?= e(ucfirst($user['role'])) ?></p>
                </div>

                <div class="profile-note">
                    <strong>Informasi Akun</strong>
                    <p>Pastikan informasi akun Anda selalu benar dan terbaru.</p>
                </div>

            </section>

            <section class="card profile-form-card">

                <h3>Informasi Pribadi</h3>
                <p class="profile-description">
                    Perbarui nama, username, dan foto profil Anda.
                </p>

                <div class="profile-field">
                    <label>Nama Pengguna</label>
                    <input type="text" name="name" class="input" value="<?= e($user['name']) ?>" required>
                </div>

                <div class="profile-field">
                    <label>Username</label>
                    <input type="text" name="username" class="input" value="<?= e($user['username']) ?>" required>
                </div>

                <div class="profile-field">
                    <label>Role Akun</label>
                    <input type="text" class="input" value="<?= e(ucfirst($user['role'])) ?>" disabled>
                </div>

                <div class="profile-field">
                    <label>Foto Profil (Avatar)</label>
                    <input type="file" name="avatar" class="input" accept=".jpg,.jpeg,.png,.webp">
                    <small>Format JPG, PNG, WEBP. Maksimal 2 MB.</small>
                </div>

                <div class="profile-divider"></div>

                <h3>Keamanan Akun</h3>
                <p class="profile-description">
                    Kosongkan jika tidak ingin mengganti password.
                </p>

                <div class="profile-field">
                    <label>Password Lama</label>
                    <input type="password" name="old_password" class="input" autocomplete="current-password">
                </div>

                <div class="profile-field">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" class="input" autocomplete="new-password">
                </div>

                <div class="profile-field">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="input" autocomplete="new-password">
                </div>

                <div class="profile-actions">
                    <button type="submit" class="btn">
                        Simpan Perubahan
                    </button>

                    <a href="<?= e(BASE_URL) ?>/index.php" class="btn secondary">
                        Kembali
                    </a>
                </div>

            </section>

        </div>
    </form>

</div>

<?php
include __DIR__ . '/partials/footer.php';
echo ob_get_clean();