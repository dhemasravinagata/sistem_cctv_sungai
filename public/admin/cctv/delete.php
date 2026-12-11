<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    set_flash('warning', 'Penghapusan CCTV hanya dapat dilakukan melalui metode POST.');
    redirect('admin/cctv/index.php');
}

require_csrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT id, nama_cctv FROM cctv WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$cctv = $stmt->fetch();

if (!$cctv) {
    set_flash('danger', 'Data CCTV tidak ditemukan.');
    redirect('admin/cctv/index.php');
}

$del = $pdo->prepare('DELETE FROM cctv WHERE id = ?');
$del->execute([$id]);

set_flash('success', 'Penempatan CCTV "' . $cctv['nama_cctv'] . '" berhasil dihapus.');
redirect('admin/cctv/index.php');
