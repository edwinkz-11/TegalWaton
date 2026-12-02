<?php
require_once '../includes/init.php';
require_admin();

$conditions = [];
$params = [];
if (($search = trim((string) ($_GET['q'] ?? ''))) !== '') {
    $conditions[] = '(judul LIKE ? OR lokasi LIKE ?)';
    array_push($params, like_pattern($search), like_pattern($search));
}
if (in_array($_GET['kategori'] ?? '', KATEGORI_EVENT, true)) {
    $conditions[] = 'kategori = ?';
    $params[] = $_GET['kategori'];
}
if (in_array($_GET['status'] ?? '', ['active', 'draft'], true)) {
    $conditions[] = 'status = ?';
    $params[] = $_GET['status'];
}
if (in_array($_GET['waktu'] ?? '', ['mendatang', 'selesai'], true)) {
    $conditions[] = $_GET['waktu'] === 'mendatang' ? 'tanggal >= ?' : 'tanggal < ?';
    $params[] = date('Y-m-d');
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$rows = array_map(fn($event) => [
    $event['id'], $event['judul'], $event['judul_en'], $event['tanggal'], $event['jam'], $event['lokasi'],
    event_category_label($event['kategori']), STATUS_EVENT[$event['status']] ?? $event['status'], STATUS_TIKET[$event['status_tiket']] ?? $event['status_tiket'], $event['harga'], $event['deskripsi'],
], query_all("SELECT * FROM events $where ORDER BY tanggal", $params));

send_csv('event-tegalwaton-' . date('Ymd') . '.csv',
    ['ID', 'Nama Event', 'Nama (EN)', 'Tanggal', 'Jam', 'Lokasi', 'Kategori', 'Status', 'Status Tiket', 'Harga', 'Deskripsi'], $rows);
