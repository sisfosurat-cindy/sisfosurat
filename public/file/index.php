<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';

require_login();

// Mengambil seluruh file lampiran surat masuk dan keluar
$sql = "
    SELECT
        id,
        'masuk' AS tipe,
        no_surat,
        perihal,
        tanggal,
        pengirim AS pihak,
        status,
        lampiran_path
    FROM surat_masuk
    WHERE lampiran_path IS NOT NULL
      AND lampiran_path != ''

    UNION ALL

    SELECT
        id,
        'keluar' AS tipe,
        no_surat,
        perihal,
        tanggal,
        penerima AS pihak,
        status,
        lampiran_path
    FROM surat_keluar
    WHERE lampiran_path IS NOT NULL
      AND lampiran_path != ''

    ORDER BY tanggal DESC
";

$result = $mysqli->query($sql);

if (!$result) {
    die('Gagal mengambil data file: ' . e($mysqli->error));
}

$files = [];

while ($row = $result->fetch_assoc()) {
    $files[] = $row;
}

$totalFile = count($files);

ob_start();
include __DIR__ . '/../partials/header.php';
?>

<style>
    .file-page {
        padding: 24px;
    }

    .file-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .file-heading h2 {
        margin: 0 0 8px;
        color: #243047;
        font-size: 25px;
    }

    .file-heading p {
        color: #788397;
        margin: 0;
        font-size: 14px;
    }

    .file-summary {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin-bottom: 22px;
    }

    .file-stat {
        background: #fff;
        border-radius: 14px;
        padding: 22px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, .04);
        border-left: 4px solid #3979df;
    }

    .file-stat:nth-child(2) {
        border-left-color: #36bd83;
    }

    .file-stat:nth-child(3) {
        border-left-color: #f3c94e;
    }

    .file-stat span {
        display: block;
        color: #788397;
        font-size: 13px;
        margin-bottom: 10px;
    }

    .file-stat strong {
        color: #243047;
        font-size: 28px;
    }

    .file-box {
        background: #fff;
        border-radius: 15px;
        padding: 24px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, .04);
    }

    .file-box h3 {
        margin: 0 0 8px;
        color: #243047;
    }

    .file-description {
        color: #8992a3;
        font-size: 13px;
        margin-bottom: 22px;
    }

    .file-search {
        width: 100%;
        max-width: 380px;
        padding: 12px 15px;
        border: 1px solid #dce2ed;
        border-radius: 9px;
        margin-bottom: 20px;
        font-size: 14px;
        outline: none;
    }

    .file-search:focus {
        border-color: #3979df;
    }

    .file-table-wrap {
        overflow-x: auto;
    }

    .file-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 750px;
    }

    .file-table th {
        background: #f5f7fb;
        color: #788397;
        text-align: left;
        padding: 15px 13px;
        font-size: 12px;
        text-transform: uppercase;
    }

    .file-table td {
        padding: 16px 13px;
        border-bottom: 1px solid #edf0f5;
        color: #344158;
        font-size: 13px;
    }

    .file-table tr:hover {
        background: #fafbff;
    }

    .file-type {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
    }

    .file-type.masuk {
        background: #eaf1ff;
        color: #3979df;
    }

    .file-type.keluar {
        background: #e7f8ef;
        color: #239b68;
    }

    .file-action {
        display: inline-block;
        padding: 8px 13px;
        border-radius: 7px;
        background: #3979df;
        color: white !important;
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
    }

    .file-action:hover {
        background: #2864c1;
    }

    .file-missing {
        color: #a0a8b5;
        font-size: 12px;
    }

    .file-empty {
        text-align: center;
        padding: 45px 15px;
        color: #8992a3;
    }

    @media(max-width: 700px) {
        .file-summary {
            grid-template-columns: 1fr;
        }

        .file-page {
            padding: 12px;
        }

        .file-box {
            padding: 15px;
        }
    }
</style>

<div class="file-page">

    <div class="file-heading">
        <div>
            <h2>Manajemen File Surat</h2>
            <p>Kelola dan akses seluruh dokumen arsip surat Kecamatan Tuah Madani</p>
        </div>
    </div>

    <div class="file-summary">

        <div class="file-stat">
            <span>Total File Surat</span>
            <strong><?= $totalFile ?></strong>
        </div>

        <div class="file-stat">
            <span>File Surat Masuk</span>
            <strong>
                <?= count(array_filter($files, fn($f) => $f['tipe'] === 'masuk')) ?>
            </strong>
        </div>

        <div class="file-stat">
            <span>File Surat Keluar</span>
            <strong>
                <?= count(array_filter($files, fn($f) => $f['tipe'] === 'keluar')) ?>
            </strong>
        </div>

    </div>

    <div class="file-box">

        <h3>Daftar Dokumen Surat</h3>
        <p class="file-description">
            Daftar dokumen lampiran dari arsip surat masuk dan surat keluar.
        </p>

        <input type="text" class="file-search" id="searchFile" placeholder="Cari nomor surat, perihal, atau pihak...">

        <div class="file-table-wrap">

            <table class="file-table" id="fileTable">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Surat</th>
                        <th>Jenis Surat</th>
                        <th>Perihal</th>
                        <th>Tanggal</th>
                        <th>Pihak</th>
                        <th>Dokumen</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($totalFile > 0): ?>

                        <?php foreach ($files as $i => $file): ?>

                            <?php
                            $namaFile = basename(
                                str_replace('\\', '/', $file['lampiran_path'])
                            );

                            $pathFile = rtrim(UPLOAD_DIR, '/\\')
                                . DIRECTORY_SEPARATOR . $namaFile;

                            $fileAda = is_file($pathFile);

                            $urlFile = rtrim(BASE_URL, '/')
                                . '/../uploads/'
                                . rawurlencode($namaFile);
                            ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <strong><?= e($file['no_surat']) ?></strong>
                                </td>

                                <td>
                                    <span class="file-type <?= e($file['tipe']) ?>">
                                        Surat <?= e(ucfirst($file['tipe'])) ?>
                                    </span>
                                </td>

                                <td><?= e($file['perihal']) ?></td>

                                <td><?= e($file['tanggal']) ?></td>

                                <td><?= e($file['pihak'] ?? '-') ?></td>

                                <td>
                                    <?php if ($fileAda): ?>
                                        <a class="file-action" href="<?= e($urlFile) ?>" target="_blank" rel="noopener">
                                            Lihat File
                                        </a>
                                    <?php else: ?>
                                        <span class="file-missing">
                                            File tidak ditemukan
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                <div class="file-empty">
                                    <h3>Belum Ada File Surat</h3>
                                    <p>Belum terdapat lampiran pada arsip surat masuk atau keluar.</p>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<script>
    document.getElementById('searchFile').addEventListener('input', function () {
        const keyword = this.value.toLowerCase();
        const rows = document.querySelectorAll('#fileTable tbody tr');

        rows.forEach(function (row) {
            row.style.display = row.innerText.toLowerCase().includes(keyword)
                ? ''
                : 'none';
        });
    });
</script>

<?php
include __DIR__ . '/../partials/footer.php';
echo ob_get_clean();
?>