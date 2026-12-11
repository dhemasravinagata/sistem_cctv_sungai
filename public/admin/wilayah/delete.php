<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    set_flash('warning', 'Penghapusan wilayah hanya dapat dilakukan melalui metode POST.');
    redirect('admin/wilayah/index.php');
}

require_csrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare('SELECT id, nama_wilayah FROM wilayah WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$wilayah = $stmt->fetch();

if (!$wilayah) {
    set_flash('danger', 'Wilayah tidak ditemukan.');
    redirect('admin/wilayah/index.php');
}

$cctvStmt = $pdo->prepare('SELECT COUNT(*) FROM cctv WHERE wilayah_id = ?');
$cctvStmt->execute([$id]);
$cctvCount = (int) $cctvStmt->fetchColumn();

if ($cctvCount > 0) {
    set_flash('danger', 'Penghapusan ditolak: Wilayah "' . $wilayah['nama_wilayah'] . '" masih memiliki ' . $cctvCount . ' CCTV terkait. Pindahkan atau hapus CCTV terlebih dahulu.');
    redirect('admin/wilayah/index.php');
}

$del = $pdo->prepare('DELETE FROM wilayah WHERE id = ?');
$del->execute([$id]);

set_flash('success', 'Wilayah "' . $wilayah['nama_wilayah'] . '" berhasil dihapus.');
redirect('admin/wilayah/index.php');
