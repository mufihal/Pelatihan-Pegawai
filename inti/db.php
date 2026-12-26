<?php
// Sambungan database dan fungsi bantu kueri. Mendukung SQLite dan MySQL/MariaDB.
class Galat extends Exception {}   // pesan yang aman ditampilkan ke pengguna

function konfig() { static $k; if (!$k) { $k = require __DIR__ . '/../config.php'; if (getenv('KOMP_DB')) $k['database'] = getenv('KOMP_DB'); if (getenv('KOMP_NAMA')) $k['mysql']['nama'] = getenv('KOMP_NAMA'); if (getenv('KOMP_SANDI') !== false) $k['mysql']['sandi'] = getenv('KOMP_SANDI'); } return $k; }
function dirData() { return getenv('KOMP_DATA') ?: __DIR__ . '/../data'; }

function db() {
    static $db;
    if ($db) return $db;
    $k = konfig();
    $opsi = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if ($k['database'] === 'mysql') {
        $m = $k['mysql'];
        $opsi[PDO::ATTR_EMULATE_PREPARES] = false;
        $db = new PDO("mysql:host={$m['host']};port={$m['port']};charset=utf8mb4", $m['user'], $m['sandi'], $opsi);
        $n = preg_replace('/\W/', '', $m['nama']);
        $db->exec("CREATE DATABASE IF NOT EXISTS `$n` CHARACTER SET utf8mb4");
        $db->exec("USE `$n`");
        $ada = $db->query("SHOW TABLES LIKE 'pengaturan'")->fetch();
    } else {
        if (!is_dir(dirData())) mkdir(dirData(), 0700, true);
        $db = new PDO('sqlite:' . dirData() . '/kompetensi.sqlite', null, null, $opsi);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
        $ada = $db->query("SELECT name FROM sqlite_master WHERE name = 'pengaturan'")->fetch();
    }
    if (!$ada) pasang($db, $k['database']);
    return $db;
}

function pasang($db, $jenis) {
    $sql = file_get_contents(__DIR__ . "/skema.$jenis.sql");
    foreach (explode(";\n", $sql) as $s) if (trim($s) !== '') $db->exec($s);
    $db->prepare("INSERT INTO pengguna (username, password_hash, peran, wajib_ganti_sandi, aktif) VALUES ('admin', ?, 'admin', 1, 1)")->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
    $p = $db->prepare('INSERT INTO kompetensi_mansoskul (nama, kelompok, urutan) VALUES (?, ?, ?)');
    foreach (['Integritas', 'Kerja Sama', 'Komunikasi', 'Orientasi pada Hasil', 'Pelayanan Publik', 'Pengembangan Diri dan Orang Lain', 'Mengelola Perubahan', 'Pengambilan Keputusan'] as $i => $n) $p->execute([$n, 'manajerial', $i + 1]);
    $p->execute(['Perekat Bangsa', 'sosial_kultural', 9]);
}

function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function semua($sql, $p = []) { return q($sql, $p)->fetchAll(); }
function satu($sql, $p = []) { $r = q($sql, $p)->fetch(); return $r === false ? null : $r; }
function nilai($sql, $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function tambah($t, $r) { q("INSERT INTO $t (" . implode(', ', array_keys($r)) . ') VALUES (' . implode(', ', array_fill(0, count($r), '?')) . ')', array_values($r)); return (int)db()->lastInsertId(); }
function ubah($t, $r, $id) { q("UPDATE $t SET " . implode(', ', array_map(function ($k) { return "$k = ?"; }, array_keys($r))) . ' WHERE id = ?', array_merge(array_values($r), [$id])); }
function dalamTransaksi($f) { $d = db(); $d->beginTransaction(); try { $h = $f(); $d->commit(); return $h; } catch (Throwable $e) { if ($d->inTransaction()) $d->rollBack(); throw $e; } }
function sekarang() { return date('Y-m-d H:i:s'); }
function catat($aksi, $tabel, $id, $isi = null) { tambah('log_aktivitas', ['pengguna_id' => $_SESSION['id'], 'aksi' => $aksi, 'tabel' => $tabel, 'data_id' => (int)$id, 'perubahan' => $isi === null ? null : json_encode($isi, JSON_UNESCAPED_UNICODE), 'dibuat_pada' => sekarang()]); }

function pengaturan($k = null) {
    static $s;
    if (!$s) { $s = ['instansi' => '', 'bobot_mutlak' => 3, 'bobot_penting' => 2, 'bobot_perlu' => 1, 'nilai_maks' => 5, 'gap_besar' => 2, 'hari_peringatan' => 90, 'perlu_verifikasi' => 1]; foreach (semua('SELECT kunci, nilai FROM pengaturan') as $r) $s[$r['kunci']] = $r['kunci'] === 'instansi' ? $r['nilai'] : $r['nilai'] + 0; }
    return $k ? $s[$k] : $s;
}

/** Salinan database SQLite sekali sehari, sebelum perubahan pertama. Menyimpan 30 salinan terakhir. */
function cadangkan() {
    if (konfig()['database'] !== 'sqlite') return;
    $dir = dirData() . '/cadangan'; $f = $dir . '/' . date('Y-m-d') . '.sqlite';
    if (is_file($f)) return;
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    try { db()->exec('BEGIN IMMEDIATE'); $ok = @copy(dirData() . '/kompetensi.sqlite', "$f.tmp"); db()->exec('COMMIT'); if ($ok) @rename("$f.tmp", $f); }
    catch (Throwable $e) { error_log('Cadangan gagal: ' . $e->getMessage()); return; }
    $l = glob("$dir/????-??-??.sqlite") ?: []; sort($l); foreach (array_slice($l, 0, -30) as $x) @unlink($x);
}
