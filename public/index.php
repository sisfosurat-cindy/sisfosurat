<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

ob_start();
include __DIR__ . '/partials/header.php';

// Statistik dashboard
$masuk = (int) $mysqli->query("SELECT COUNT(*) FROM surat_masuk")->fetch_row()[0];
$keluar = (int) $mysqli->query("SELECT COUNT(*) FROM surat_keluar")->fetch_row()[0];
$total = $masuk + $keluar;
$dispos = (int) $mysqli->query("SELECT COUNT(*) FROM disposisi")->fetch_row()[0];

// Statistik 12 bulan terakhir
function series_bulanan(mysqli $db, string $table): array
{
  $data = [];

  for ($i = 11; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));

    $stmt = $db->prepare(
      "SELECT COUNT(*) FROM {$table}
             WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?"
    );

    $stmt->bind_param('s', $ym);
    $stmt->execute();
    $stmt->bind_result($jumlah);
    $stmt->fetch();
    $stmt->close();

    $data[] = (int) $jumlah;
  }

  return $data;
}

$labels = [];

for ($i = 11; $i >= 0; $i--) {
  $labels[] = date('F', strtotime("-$i months"));
}

$dataMasuk = series_bulanan($mysqli, 'surat_masuk');
$dataKeluar = series_bulanan($mysqli, 'surat_keluar');

// Aktivitas terbaru
$recent = $mysqli->query("
    SELECT id, 'masuk' AS tipe, no_surat, perihal, tanggal,
           pengirim AS pihak
    FROM surat_masuk

    UNION ALL

    SELECT id, 'keluar' AS tipe, no_surat, perihal, tanggal,
           penerima AS pihak
    FROM surat_keluar

    ORDER BY tanggal DESC, id DESC
    LIMIT 8
");
?>

<style>
  .dashboard-content {
    padding: 24px;
    background: #f5f6fa;
  }

  .dashboard-title {
    font-size: 23px;
    font-weight: 700;
    margin-bottom: 25px;
    color: #243047;
  }

  .dashboard-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
  }

  .dashboard-kpi {
    background: white;
    padding: 20px;
    border-radius: 13px;
    border-top: 4px solid #3979df;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
  }

  .dashboard-kpi:nth-child(2) {
    border-top-color: #36bd83;
  }

  .dashboard-kpi:nth-child(3) {
    border-top-color: #f3c94e;
  }

  .dashboard-kpi:nth-child(4) {
    border-top-color: #19b6c5;
  }

  .dashboard-kpi .label {
    font-size: 12px;
    color: #788397;
    text-transform: uppercase;
    letter-spacing: .4px;
  }

  .dashboard-kpi .value {
    font-size: 27px;
    font-weight: 700;
    margin-top: 10px;
    color: #202b40;
  }

  .dashboard-charts {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 24px;
  }

  .dashboard-panel {
    background: white;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(0, 0, 0, .04);
    min-width: 0;
  }

  .dashboard-panel h3 {
    font-size: 16px;
    margin: 0 0 8px;
    color: #263348;
  }

  .dashboard-panel p {
    color: #8992a3;
    font-size: 12px;
    margin-bottom: 20px;
  }

  .chart-container {
    position: relative;
    height: 290px;
  }

  .dashboard-recent {
    background: white;
    border-radius: 14px;
    padding: 22px;
    overflow-x: auto;
  }

  .dashboard-recent h3 {
    margin-top: 0;
    margin-bottom: 18px;
  }

  @media (max-width: 900px) {
    .dashboard-kpis {
      grid-template-columns: repeat(2, 1fr);
    }

    .dashboard-charts {
      grid-template-columns: 1fr;
    }
  }

  @media (max-width: 500px) {
    .dashboard-content {
      padding: 12px;
    }

    .dashboard-kpis {
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .dashboard-kpi {
      padding: 14px;
    }

    .dashboard-kpi .value {
      font-size: 22px;
    }
  }
</style>

<div class="dashboard-content">

  <div class="dashboard-title">
    Dashboard
  </div>

  <!-- Kartu Statistik -->
  <div class="dashboard-kpis">

    <div class="dashboard-kpi">
      <div class="label">Jumlah Arsip Surat Masuk</div>
      <div class="value"><?= $masuk ?></div>
    </div>

    <div class="dashboard-kpi">
      <div class="label">Jumlah Arsip Surat Keluar</div>
      <div class="value"><?= $keluar ?></div>
    </div>

    <div class="dashboard-kpi">
      <div class="label">Surat Bulan Ini</div>
      <div class="value">
        <?php
        $bulanIni = (int) $mysqli->query("
                    SELECT
                    (SELECT COUNT(*) FROM surat_masuk
                     WHERE MONTH(tanggal)=MONTH(CURRENT_DATE())
                     AND YEAR(tanggal)=YEAR(CURRENT_DATE()))
                    +
                    (SELECT COUNT(*) FROM surat_keluar
                     WHERE MONTH(tanggal)=MONTH(CURRENT_DATE())
                     AND YEAR(tanggal)=YEAR(CURRENT_DATE()))
                ")->fetch_row()[0];

        echo $bulanIni;
        ?>
      </div>
    </div>

    <div class="dashboard-kpi">
      <div class="label">File Lampiran</div>
      <div class="value"><?= $dispos ?></div>
    </div>

  </div>

  <!-- Dua Grafik -->
  <div class="dashboard-charts">

    <div class="dashboard-panel">
      <h3>Statistik Data Per Bulan</h3>
      <p>Perbandingan jumlah surat masuk dan surat keluar</p>

      <div class="chart-container">
        <canvas id="chartDoughnut"></canvas>
      </div>
    </div>

    <div class="dashboard-panel">
      <h3>Statistik Sepanjang Tahun (12 Bulan Terakhir)</h3>
      <p>Jumlah surat masuk dan surat keluar per bulan</p>

      <div class="chart-container">
        <canvas id="chartTahunan"></canvas>
      </div>
    </div>

  </div>

  <!-- Aktivitas Terbaru -->
  <div class="dashboard-recent">
    <h3>Aktivitas Terbaru</h3>

    <table class="table">
      <thead>
        <tr>
          <th>No. Surat</th>
          <th>Tipe</th>
          <th>Perihal</th>
          <th>Tanggal</th>
          <th>Pihak</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
        <?php while ($s = $recent->fetch_assoc()): ?>
          <tr>
            <td><?= e($s['no_surat']) ?></td>
            <td>
              <span class="badge <?= $s['tipe'] === 'masuk'
                ? 'badge-masuk' : 'badge-keluar' ?>">
                <?= e($s['tipe']) ?>
              </span>
            </td>
            <td><?= e($s['perihal']) ?></td>
            <td><?= e($s['tanggal']) ?></td>
            <td><?= e($s['pihak']) ?></td>
            <td>
              <a class="btn small secondary"
                href="<?= e(BASE_URL) ?>/surat/show.php?tipe=<?= e($s['tipe']) ?>&id=<?= (int) $s['id'] ?>">
                Detail
              </a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
  // Grafik Doughnut
  new Chart(document.getElementById('chartDoughnut'), {
    type: 'doughnut',

    data: {
      labels: ['Surat Masuk', 'Surat Keluar'],
      datasets: [{
        data: [<?= $masuk ?>, <?= $keluar ?>],
        backgroundColor: ['#5089ed', '#36c982'],
        borderWidth: 0,
        hoverOffset: 8
      }]
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '48%',
      plugins: {
        legend: {
          position: 'bottom'
        }
      }
    }
  });

  // Grafik Batang 12 Bulan
  new Chart(document.getElementById('chartTahunan'), {
    type: 'bar',

    data: {
      labels: <?= json_encode($labels) ?>,
      datasets: [
        {
          label: 'Surat Masuk',
          data: <?= json_encode($dataMasuk) ?>,
          backgroundColor: '#5089ed'
        },
        {
          label: 'Surat Keluar',
          data: <?= json_encode($dataKeluar) ?>,
          backgroundColor: '#36c982'
        }
      ]
    },

    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            precision: 0
          }
        }
      },
      plugins: {
        legend: {
          position: 'top'
        }
      }
    }
  });
</script>

<?php
include __DIR__ . '/partials/footer.php';
echo ob_get_clean();
?>