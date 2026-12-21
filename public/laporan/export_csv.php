<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/db.php';
require_once __DIR__.'/../../includes/auth.php';
require_login();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$tipe = ($_GET['tipe'] ?? 'all');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan_surat.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Tipe','No Surat','Perihal','Tanggal','Pengirim/Penerima','Status']);

$write_rows = function($rows) use ($out) {
  foreach($rows as $r) {
    fputcsv($out, [$r['tipe'],$r['no_surat'],$r['perihal'],$r['tanggal'],$r['pihak'],$r['status']]);
  }
};

$rows = [];
if ($tipe==='masuk' || $tipe==='all') {
  $stmt = $mysqli->prepare("SELECT 'masuk' AS tipe, no_surat, perihal, tanggal, pengirim AS pihak, status FROM surat_masuk WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC");
  $stmt->bind_param('ss',$from,$to); $stmt->execute(); $res=$stmt->get_result();
  while($x=$res->fetch_assoc()) $rows[]=$x;
}
if ($tipe==='keluar' || $tipe==='all') {
  $stmt = $mysqli->prepare("SELECT 'keluar' AS tipe, no_surat, perihal, tanggal, penerima AS pihak, status FROM surat_keluar WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal ASC");
  $stmt->bind_param('ss',$from,$to); $stmt->execute(); $res=$stmt->get_result();
  while($x=$res->fetch_assoc()) $rows[]=$x;
}

$write_rows($rows);
fclose($out); exit;
