<?php
// Semua permintaan data lewat berkas ini: api.php?aksi=nama
require __DIR__ . '/inti/db.php';
require __DIR__ . '/inti/hitung.php';
require __DIR__ . '/inti/impor.php';
date_default_timezone_set(konfig()['zona_waktu']);
ini_set('display_errors', '0');

function kirim($d, $kode = 200) { http_response_code($kode); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

session_name('kompsdm');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
if (!is_dir(dirData() . '/sesi')) @mkdir(dirData() . '/sesi', 0700, true);
session_save_path(dirData() . '/sesi');
ini_set('session.use_strict_mode', '1');
set_time_limit(120);
ini_set('session.gc_maxlifetime', '28800');

// ---------- pembaca masukan
$ISI = $_SERVER['REQUEST_METHOD'] === 'POST' ? (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/') === 0 ? $_POST : json_decode(file_get_contents('php://input'), true)) : $_GET;
if (!is_array($ISI)) $ISI = [];
function m($k) { global $ISI; return $ISI[$k] ?? null; }
function teks($k, $label, $wajib = false, $maks = 190) { $v = m($k); $v = is_scalar($v) ? trim(preg_replace('/[ \t]+/', ' ', (string)$v)) : ''; if ($v === '') { if ($wajib) throw new Galat("$label wajib diisi."); return null; } if (mb_strlen($v) > $maks) throw new Galat("$label terlalu panjang (maksimal $maks huruf)."); return $v; }
function bulat($k, $label, $wajib = false, $min = 0, $maks = 100000) { $v = m($k); if ($v === null || $v === '') { if ($wajib) throw new Galat("$label wajib diisi."); return null; } if (!is_numeric($v) || (int)$v != $v || $v < $min || $v > $maks) throw new Galat("$label harus angka bulat $min sampai $maks."); return (int)$v; }
function desimal($k, $label, $min, $maks) { $v = m($k); if (!is_numeric($v) || $v < $min || $v > $maks) throw new Galat("$label harus angka $min sampai $maks."); return round((float)$v, 2); }
function tanggalSah($v) { if (!is_string($v) || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $v, $a) || !checkdate((int)$a[2], (int)$a[3], (int)$a[1]) || $a[1] < 1950) return false; return true; }
function tanggal($k, $label, $wajib = true) { $v = m($k); if (($v === null || $v === '') && !$wajib) return null; if (!tanggalSah($v)) throw new Galat("$label tidak sah."); return $v; }
function pilihan($k, $label, $daftar) { $v = m($k); if (!in_array($v, $daftar, true)) throw new Galat("$label tidak sah."); return $v; }
function ada($t, $id, $label) { $r = $id ? satu("SELECT * FROM $t WHERE id = ?", [(int)$id]) : null; if (!$r) throw new Galat("$label tidak ditemukan."); return $r; }
function unik($t, $kolom, $v, $id, $label) { if (nilai("SELECT id FROM $t WHERE LOWER($kolom) = LOWER(?) AND id <> ?", [$v, (int)$id]) !== null) throw new Galat("$label \"$v\" sudah dipakai."); }

// ---------- akun
function sidik($u) { return substr(hash('sha256', $u['password_hash']), 0, 20); }
function akunSaya() {
    if (empty($_SESSION['id'])) return null;
    $u = satu('SELECT * FROM pengguna WHERE id = ? AND aktif = 1', [$_SESSION['id']]);
    if (!$u || sidik($u) !== ($_SESSION['sidik'] ?? '') || time() - ($_SESSION['pakai'] ?? 0) > 28800) return null;
    if ($u['peran'] === 'pegawai' && !nilai('SELECT aktif FROM pegawai WHERE id = ?', [$u['pegawai_id']])) return null;
    $_SESSION['pakai'] = time();
    return $u;
}
function sandiAwal() { $h = 'abcdefghjkmnpqrstuvwxyz23456789'; $s = ''; for ($i = 0; $i < 10; $i++) $s .= $h[random_int(0, strlen($h) - 1)]; return $s; }
function buatAkun($p) { $s = sandiAwal(); unik('pengguna', 'username', $p['nip'], 0, 'Username'); $id = tambah('pengguna', ['pegawai_id' => $p['id'], 'username' => $p['nip'], 'password_hash' => password_hash($s, PASSWORD_DEFAULT), 'peran' => 'pegawai', 'wajib_ganti_sandi' => 1, 'aktif' => 1]); return ['id' => $id, 'nama' => $p['nama'], 'username' => $p['nip'], 'password' => $s]; }

// ---------- berkas sertifikat
function simpanBerkas($k) {
    $f = $_FILES[$k] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1048576) throw new Galat('Ukuran berkas maksimal 5 MB.');
    $a = file_get_contents($f['tmp_name'], false, null, 0, 8);
    $e = strncmp($a, '%PDF', 4) === 0 ? 'pdf' : (strncmp($a, "\xFF\xD8\xFF", 3) === 0 ? 'jpg' : (strncmp($a, "\x89PNG\r\n\x1a\n", 8) === 0 ? 'png' : null));
    if (!$e) throw new Galat('Sertifikat harus berupa PDF, JPG, atau PNG.');
    $d = dirData() . '/berkas'; if (!is_dir($d)) mkdir($d, 0700, true);
    $n = bin2hex(random_bytes(16)) . ".$e";
    if (!move_uploaded_file($f['tmp_name'], "$d/$n")) throw new Galat('Berkas gagal disimpan.');
    global $BERKAS; $BERKAS['baru'][] = $n; return $n;
}
// Berkas dihapus setelah data tersimpan. Kalau penyimpanan gagal, berkas yang baru diunggah yang dibuang.
$BERKAS = ['baru' => [], 'hapus' => []];
function hapusBerkas($n) { global $BERKAS; if ($n) $BERKAS['hapus'][] = $n; }
function bersihkanBerkas($jenis) { global $BERKAS; foreach ($BERKAS[$jenis] as $n) if (preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $n)) @unlink(dirData() . "/berkas/$n"); $BERKAS[$jenis] = []; }

function isiRiwayat($admin) {
    $pid = bulat('pelatihan_id', 'Pelatihan'); $nama = teks('nama_usulan', 'Nama pelatihan');
    if ($pid) { ada('pelatihan', $pid, 'Pelatihan'); $nama = null; } elseif ($admin) throw new Galat('Pilih pelatihan dari katalog.'); elseif (!$nama) throw new Galat('Pilih pelatihan, atau tulis namanya kalau belum ada di katalog.');
    $a = tanggal('tanggal_mulai', 'Tanggal mulai'); $b = tanggal('tanggal_selesai', 'Tanggal selesai');
    if ($b < $a) throw new Galat('Tanggal selesai tidak boleh sebelum tanggal mulai.');
    if ($b > date('Y-m-d')) throw new Galat('Pelatihan ini belum selesai. Tambahkan setelah tanggal selesainya lewat.');
    return ['pelatihan_id' => $pid, 'nama_usulan' => $nama, 'penyelenggara' => teks('penyelenggara', 'Penyelenggara'), 'tanggal_mulai' => $a, 'tanggal_selesai' => $b, 'jam_pelatihan' => bulat('jam_pelatihan', 'Jam pelatihan', false, 1, 5000), 'nomor_sertifikat' => teks('nomor_sertifikat', 'Nomor sertifikat')];
}
function cegahGanda($pegawai, $r, $id = 0) {
    $g = $r['pelatihan_id'] ? satu("SELECT status FROM riwayat_pelatihan WHERE pegawai_id = ? AND pelatihan_id = ? AND tanggal_selesai = ? AND status <> 'ditolak' AND id <> ?", [$pegawai, $r['pelatihan_id'], $r['tanggal_selesai'], $id]) : satu("SELECT status FROM riwayat_pelatihan WHERE pegawai_id = ? AND LOWER(nama_usulan) = LOWER(?) AND tanggal_selesai = ? AND status <> 'ditolak' AND id <> ?", [$pegawai, $r['nama_usulan'], $r['tanggal_selesai'], $id]);
    if ($g) throw new Galat('Pelatihan dengan tanggal selesai yang sama sudah tercatat.');
}
const SQL_RIWAYAT = "SELECT r.*, COALESCE(t.nama, r.nama_usulan) AS nama, t.jenis, t.kode FROM riwayat_pelatihan r LEFT JOIN pelatihan t ON t.id = r.pelatihan_id";
function rapikanRiwayat($l) { return array_map(function ($r) { $r['ada_berkas'] = (bool)$r['berkas_sertifikat']; unset($r['berkas_sertifikat']); return $r; }, $l); }
function detail($id) {
    $h = hitungKompetensi($id); if (!isset($h[$id])) throw new Galat('Pegawai tidak ditemukan.');
    $h = $h[$id]; $h['riwayat'] = rapikanRiwayat(semua(SQL_RIWAYAT . ' WHERE r.pegawai_id = ? ORDER BY r.tanggal_selesai DESC, r.id DESC', [$id]));
    $h['nilai_maks'] = pengaturan('nilai_maks'); $h['hari_peringatan'] = pengaturan('hari_peringatan');
    return $h;
}
const KATALOG = 'SELECT id, kode, nama, jenis, jam_pelatihan FROM pelatihan WHERE aktif = 1 ORDER BY nama';

// ---------- aksi untuk semua pengguna yang sudah login
$UMUM = [
    'ganti_sandi' => function ($u) {
        if (!password_verify((string)m('lama'), $u['password_hash'])) throw new Galat('Password lama salah.');
        $b = (string)m('baru'); if (mb_strlen($b) < 8) throw new Galat('Password baru minimal 8 karakter.'); if (strlen($b) > 72) throw new Galat('Password baru terlalu panjang.'); if ($b === (string)m('lama') || strtolower($b) === strtolower($u['username'])) throw new Galat('Password baru harus berbeda dari password lama dan username.');
        ubah('pengguna', ['password_hash' => password_hash($b, PASSWORD_DEFAULT), 'wajib_ganti_sandi' => 0], $u['id']); catat('ganti password', 'pengguna', $u['id']);
        session_regenerate_id(true); $_SESSION['sidik'] = sidik(satu('SELECT * FROM pengguna WHERE id = ?', [$u['id']])); return ['ok' => true];
    },
    'berkas' => function ($u) {
        $r = satu('SELECT * FROM riwayat_pelatihan WHERE id = ?', [(int)m('id')]);
        if (!$r || !$r['berkas_sertifikat'] || ($u['peran'] !== 'admin' && $r['pegawai_id'] != $u['pegawai_id'])) kirim(['pesan' => 'Berkas tidak ditemukan.'], 404);
        $f = dirData() . '/berkas/' . basename($r['berkas_sertifikat']); if (!is_file($f)) kirim(['pesan' => 'Berkas tidak ditemukan.'], 404);
        $e = pathinfo($f, PATHINFO_EXTENSION); header('Content-Type: ' . ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][$e]); header("Content-Disposition: inline; filename=\"sertifikat-{$r['id']}.$e\""); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
    },
];

// ---------- aksi pegawai: identitas selalu diambil dari sesi, tidak pernah dari permintaan
$PEGAWAI = [
    'saya' => function ($u) { return detail((int)$u['pegawai_id']) + ['katalog' => semua(KATALOG), 'perlu_verifikasi' => pengaturan('perlu_verifikasi')]; },
    'ajukan' => function ($u) {
        $r = isiRiwayat(false); cegahGanda($u['pegawai_id'], $r); $b = simpanBerkas('sertifikat');
        if (!$b) throw new Galat('Unggah sertifikat dulu supaya admin bisa memeriksanya.');
        $s = !pengaturan('perlu_verifikasi') && $r['pelatihan_id'] ? 'disetujui' : 'menunggu';
        $id = tambah('riwayat_pelatihan', $r + ['pegawai_id' => $u['pegawai_id'], 'berkas_sertifikat' => $b, 'sumber' => 'pegawai', 'status' => $s]); catat('ajukan', 'riwayat_pelatihan', $id); return ['status' => $s];
    },
    'batal_ajuan' => function ($u) {
        $r = satu("SELECT * FROM riwayat_pelatihan WHERE id = ? AND pegawai_id = ? AND sumber = 'pegawai' AND status <> 'disetujui'", [(int)m('id'), $u['pegawai_id']]); if (!$r) throw new Galat('Ajuan tidak ditemukan atau sudah disetujui.');
        q('DELETE FROM riwayat_pelatihan WHERE id = ?', [$r['id']]); hapusBerkas($r['berkas_sertifikat']); catat('batalkan ajuan', 'riwayat_pelatihan', $r['id'], ['nama' => $r['nama_usulan'], 'pelatihan_id' => $r['pelatihan_id']]); return ['ok' => true];
    },
];

// ---------- data induk
$INDUK = [
    'jabatan' => ['label' => 'Jabatan', 'urut' => 'nama', 'isi' => function ($id) { $r = ['kode' => teks('kode', 'Kode', true, 40), 'nama' => teks('nama', 'Nama', true), 'jenjang' => teks('jenjang', 'Jenjang', false, 80), 'aktif' => m('aktif') === false ? 0 : 1]; unik('jabatan', 'kode', $r['kode'], $id, 'Kode'); unik('jabatan', 'nama', $r['nama'], $id, 'Jabatan'); return $r; }],
    'fungsi_penempatan' => ['label' => 'Fungsi', 'urut' => 'nama', 'isi' => function ($id) { $r = ['nama' => teks('nama', 'Nama', true), 'aktif' => m('aktif') === false ? 0 : 1]; unik('fungsi_penempatan', 'nama', $r['nama'], $id, 'Fungsi'); return $r; }],
    'pelatihan' => ['label' => 'Pelatihan', 'urut' => 'nama', 'isi' => function ($id) { $r = ['kode' => teks('kode', 'Kode', true, 40), 'nama' => teks('nama', 'Nama', true), 'jenis' => pilihan('jenis', 'Jenis', ['teknis', 'mansoskul']), 'jam_pelatihan' => bulat('jam_pelatihan', 'Jam pelatihan', false, 1, 5000), 'masa_berlaku_bulan' => bulat('masa_berlaku_bulan', 'Masa berlaku', false, 1, 600), 'aktif' => m('aktif') === false ? 0 : 1]; unik('pelatihan', 'kode', $r['kode'], $id, 'Kode'); unik('pelatihan', 'nama', $r['nama'], $id, 'Pelatihan'); return $r; }],
    'kompetensi_mansoskul' => ['label' => 'Kompetensi', 'urut' => 'urutan', 'isi' => function ($id) { $r = ['nama' => teks('nama', 'Nama', true), 'kelompok' => pilihan('kelompok', 'Kelompok', ['manajerial', 'sosial_kultural']), 'urutan' => bulat('urutan', 'Urutan', true, 1, 999)]; unik('kompetensi_mansoskul', 'nama', $r['nama'], $id, 'Kompetensi'); return $r; }],
    'rekomendasi_mansoskul' => ['label' => 'Rekomendasi', 'urut' => 'prioritas', 'isi' => function ($id) { $r = ['kompetensi_id' => (int)ada('kompetensi_mansoskul', m('kompetensi_id'), 'Kompetensi')['id'], 'pelatihan_id' => (int)ada('pelatihan', m('pelatihan_id'), 'Pelatihan')['id'], 'gap_minimal' => desimal('gap_minimal', 'Gap minimal', 0.01, 100), 'prioritas' => bulat('prioritas', 'Prioritas', true, 1, 99)]; if (nilai('SELECT id FROM rekomendasi_mansoskul WHERE kompetensi_id = ? AND pelatihan_id = ? AND id <> ?', [$r['kompetensi_id'], $r['pelatihan_id'], $id]) !== null) throw new Galat('Pasangan kompetensi dan pelatihan ini sudah ada.'); return $r; }],
];
function tabelInduk() { global $INDUK; $t = m('tabel'); if (!is_string($t) || !isset($INDUK[$t])) throw new Galat('Data tidak dikenali.'); return $t; }

// ---------- aksi admin
$ADMIN = [
    'beranda' => function () {
        $h = hitungKompetensi(); $per = []; foreach (KATEGORI as $k) $per[$k] = ['dibutuhkan' => 0, 'sudah' => 0]; $latih = []; $fungsi = []; $lengkap = 0; $adaMutlak = 0; $habis = 0; $belumDinilai = 0;
        foreach ($h as $x) {
            foreach (KATEGORI as $k) foreach (['dibutuhkan', 'sudah'] as $s) $per[$k][$s] += $x['teknis']['per_kategori'][$k][$s];
            $mt = $x['teknis']['per_kategori']['mutlak']; if ($mt['dibutuhkan']) { $adaMutlak++; if ($mt['sudah'] === $mt['dibutuhkan']) $lengkap++; }
            foreach ($x['teknis']['daftar'] as $t) { if ($t['status'] === 'segera_habis') $habis++; if (!$t['terpenuhi'] && $t['kategori'] === 'mutlak') { $latih[$t['nama']][] = ['id' => (int)$x['pegawai']['id'], 'nama' => $x['pegawai']['nama']]; } }
            if (!$x['mansoskul']['tanggal']) $belumDinilai++;
            $f = $x['pegawai']['fungsi']; if (!isset($fungsi[$f])) $fungsi[$f] = ['nama' => $f, 'pegawai' => 0, 'jumlah' => 0, 'n' => 0, 'mutlak' => 0]; $fungsi[$f]['pegawai']++; $fungsi[$f]['mutlak'] += $mt['dibutuhkan'] - $mt['sudah']; if ($x['teknis']['indeks'] !== null) { $fungsi[$f]['jumlah'] += $x['teknis']['indeks']; $fungsi[$f]['n']++; }
        }
        uasort($latih, function ($a, $b) { return count($b) <=> count($a); }); $l = []; foreach (array_slice($latih, 0, 10, true) as $n => $j) $l[] = ['nama' => $n, 'jumlah' => count($j), 'pegawai' => array_slice($j, 0, 4)];
        $fungsi = array_map(function ($f) { return ['nama' => $f['nama'], 'pegawai' => $f['pegawai'], 'gap_mutlak' => $f['mutlak'], 'indeks' => $f['n'] ? round($f['jumlah'] / $f['n']) : null]; }, array_values($fungsi)); usort($fungsi, function ($a, $b) { return ($a['indeks'] ?? 999) <=> ($b['indeks'] ?? 999); });
        return ['pegawai' => count($h), 'ada_mutlak' => $adaMutlak, 'lengkap_mutlak' => $lengkap, 'per_kategori' => $per, 'segera_habis' => $habis, 'belum_dinilai' => $belumDinilai, 'menunggu' => (int)nilai("SELECT COUNT(*) FROM riwayat_pelatihan WHERE status = 'menunggu'"), 'pelatihan_gap' => $l, 'fungsi' => $fungsi, 'jabatan' => (int)nilai('SELECT COUNT(*) FROM jabatan'), 'kebutuhan' => (int)nilai('SELECT COUNT(*) FROM kebutuhan_pelatihan'), 'hari_peringatan' => pengaturan('hari_peringatan')];
    },
    'pilihan' => function () { return ['jabatan' => semua('SELECT id, kode, nama, aktif FROM jabatan ORDER BY nama'), 'fungsi' => semua('SELECT id, nama, aktif FROM fungsi_penempatan ORDER BY nama'), 'pelatihan' => semua(KATALOG), 'kompetensi' => semua('SELECT id, nama, kelompok FROM kompetensi_mansoskul ORDER BY urutan, id')]; },
    'kebutuhan' => function () { $j = (int)m('jabatan_id'); return ['daftar' => semua('SELECT k.id, k.kategori, k.pelatihan_id, t.kode, t.nama, t.jenis, t.jam_pelatihan, t.masa_berlaku_bulan, t.aktif FROM kebutuhan_pelatihan k JOIN pelatihan t ON t.id = k.pelatihan_id WHERE k.jabatan_id = ? ORDER BY t.nama', [$j]), 'pegawai' => (int)nilai('SELECT COUNT(*) FROM pegawai WHERE jabatan_id = ? AND aktif = 1', [$j])]; },
    'simpan_kebutuhan' => function () {
        $j = ada('jabatan', m('jabatan_id'), 'Jabatan')['id']; $k = pilihan('kategori', 'Kategori', KATEGORI); $n = 0;
        foreach (array_unique(array_map('intval', (array)m('pelatihan'))) as $p) { ada('pelatihan', $p, 'Pelatihan'); $id = nilai('SELECT id FROM kebutuhan_pelatihan WHERE jabatan_id = ? AND pelatihan_id = ?', [$j, $p]); if ($id) ubah('kebutuhan_pelatihan', ['kategori' => $k], $id); else $id = tambah('kebutuhan_pelatihan', ['jabatan_id' => $j, 'pelatihan_id' => $p, 'kategori' => $k]); catat('atur kebutuhan', 'kebutuhan_pelatihan', $id, ['kategori' => $k]); $n++; }
        if (!$n) throw new Galat('Pilih minimal satu pelatihan.'); return ['jumlah' => $n];
    },
    'hapus_kebutuhan' => function () { $r = ada('kebutuhan_pelatihan', m('id'), 'Data'); q('DELETE FROM kebutuhan_pelatihan WHERE id = ?', [$r['id']]); catat('hapus', 'kebutuhan_pelatihan', $r['id'], $r); return ['ok' => true]; },
    'pegawai' => function () {
        $akun = []; foreach (semua('SELECT pegawai_id, aktif FROM pengguna WHERE pegawai_id IS NOT NULL') as $a) $akun[$a['pegawai_id']] = (int)$a['aktif']; $l = [];
        foreach (hitungKompetensi() as $id => $x) { $m = $x['teknis']['per_kategori']['mutlak']; $l[] = $x['pegawai'] + ['indeks_teknis' => $x['teknis']['indeks'], 'gap_teknis' => $x['teknis']['gap'], 'gap_mutlak' => $m['dibutuhkan'] - $m['sudah'], 'per_kategori' => $x['teknis']['per_kategori'], 'indeks_mansoskul' => $x['mansoskul']['indeks'], 'gap_mansoskul' => $x['mansoskul']['gap'], 'dinilai' => (bool)$x['mansoskul']['tanggal'], 'akun' => $akun[$id] ?? null]; }
        foreach (semua('SELECT p.id, p.nip, p.nama, p.email, p.aktif, p.jabatan_id, p.fungsi_id, j.nama AS jabatan, f.nama AS fungsi FROM pegawai p JOIN jabatan j ON j.id = p.jabatan_id JOIN fungsi_penempatan f ON f.id = p.fungsi_id WHERE p.aktif = 0 ORDER BY p.nama') as $p) $l[] = $p + ['akun' => $akun[$p['id']] ?? null];
        return ['daftar' => $l];
    },
    'pegawai_detail' => function () { $id = (int)m('id'); $a = satu('SELECT id, username, aktif, login_terakhir, wajib_ganti_sandi FROM pengguna WHERE pegawai_id = ?', [$id]); return detail($id) + ['akun' => $a, 'asesmen' => semua('SELECT id, tanggal, penyelenggara FROM asesmen WHERE pegawai_id = ? ORDER BY tanggal DESC', [$id])]; },
    'simpan_pegawai' => function () {
        $id = (int)m('id'); if ($id) $lama = ada('pegawai', $id, 'Pegawai');
        $r = ['nip' => teks('nip', 'NIP', true, 40), 'nama' => teks('nama', 'Nama', true), 'email' => teks('email', 'Email'), 'jabatan_id' => (int)ada('jabatan', m('jabatan_id'), 'Jabatan')['id'], 'fungsi_id' => (int)ada('fungsi_penempatan', m('fungsi_id'), 'Fungsi')['id'], 'aktif' => m('aktif') === false ? 0 : 1];
        if ($r['email'] && !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) throw new Galat('Alamat email tidak sah.'); unik('pegawai', 'nip', $r['nip'], $id, 'NIP');
        if ($id) { ubah('pegawai', $r, $id); if ($lama['nip'] !== $r['nip']) { $a = satu('SELECT id FROM pengguna WHERE pegawai_id = ? AND username = ?', [$id, $lama['nip']]); if ($a) { unik('pengguna', 'username', $r['nip'], $a['id'], 'Username'); ubah('pengguna', ['username' => $r['nip']], $a['id']); } } } else $id = tambah('pegawai', $r);
        catat('simpan', 'pegawai', $id, $r); return ['id' => $id];
    },
    'simpan_riwayat' => function ($u) {
        $id = (int)m('id'); $lama = $id ? ada('riwayat_pelatihan', $id, 'Riwayat') : null; $pg = $lama ? $lama['pegawai_id'] : ada('pegawai', m('pegawai_id'), 'Pegawai')['id'];
        $r = isiRiwayat(true); cegahGanda($pg, $r, $id); $b = simpanBerkas('sertifikat'); if ($b) $r['berkas_sertifikat'] = $b;
        if ($lama) { ubah('riwayat_pelatihan', $r, $id); if ($b) hapusBerkas($lama['berkas_sertifikat']); } else $id = tambah('riwayat_pelatihan', $r + ['pegawai_id' => $pg, 'sumber' => 'admin', 'status' => 'disetujui', 'diverifikasi_oleh' => $u['id'], 'diverifikasi_pada' => sekarang()]);
        catat('simpan', 'riwayat_pelatihan', $id, $r); return ['id' => $id];
    },
    'hapus_riwayat' => function () { $r = ada('riwayat_pelatihan', m('id'), 'Riwayat'); q('DELETE FROM riwayat_pelatihan WHERE id = ?', [$r['id']]); hapusBerkas($r['berkas_sertifikat']); catat('hapus', 'riwayat_pelatihan', $r['id'], $r); return ['ok' => true]; },
    'asesmen' => function () { $a = ada('asesmen', m('id'), 'Asesmen'); return $a + ['nilai' => semua('SELECT kompetensi_id, nilai FROM nilai_mansoskul WHERE asesmen_id = ?', [$a['id']])]; },
    'simpan_asesmen' => function () {
        $id = (int)m('id'); $pg = $id ? ada('asesmen', $id, 'Asesmen')['pegawai_id'] : ada('pegawai', m('pegawai_id'), 'Pegawai')['id'];
        $r = ['tanggal' => tanggal('tanggal', 'Tanggal asesmen'), 'penyelenggara' => teks('penyelenggara', 'Penyelenggara')]; if ($r['tanggal'] > date('Y-m-d')) throw new Galat('Tanggal asesmen belum tiba.');
        if (nilai('SELECT id FROM asesmen WHERE pegawai_id = ? AND tanggal = ? AND id <> ?', [$pg, $r['tanggal'], $id]) !== null) throw new Galat('Sudah ada asesmen pada tanggal ini.');
        $n = simpanNilai(m('nilai'), 'Nilai'); if (!$n) throw new Galat('Isi minimal satu nilai.');
        if ($id) ubah('asesmen', $r, $id); else $id = tambah('asesmen', $r + ['pegawai_id' => $pg]);
        q('DELETE FROM nilai_mansoskul WHERE asesmen_id = ?', [$id]); foreach ($n as $k => $v) tambah('nilai_mansoskul', ['asesmen_id' => $id, 'kompetensi_id' => $k, 'nilai' => $v]); catat('simpan', 'asesmen', $id, $n); return ['id' => $id];
    },
    'hapus_asesmen' => function () { $r = ada('asesmen', m('id'), 'Asesmen'); q('DELETE FROM nilai_mansoskul WHERE asesmen_id = ?', [$r['id']]); q('DELETE FROM asesmen WHERE id = ?', [$r['id']]); catat('hapus', 'asesmen', $r['id'], $r); return ['ok' => true]; },
    'verifikasi' => function () { return ['menunggu' => rapikanRiwayat(semua("SELECT r.*, COALESCE(t.nama, r.nama_usulan) AS nama, t.jenis, p.nama AS pegawai, p.nip, j.nama AS jabatan, k.kategori FROM riwayat_pelatihan r JOIN pegawai p ON p.id = r.pegawai_id JOIN jabatan j ON j.id = p.jabatan_id LEFT JOIN pelatihan t ON t.id = r.pelatihan_id LEFT JOIN kebutuhan_pelatihan k ON k.jabatan_id = p.jabatan_id AND k.pelatihan_id = r.pelatihan_id WHERE r.status = 'menunggu' ORDER BY r.id")), 'selesai' => rapikanRiwayat(semua("SELECT r.*, COALESCE(t.nama, r.nama_usulan) AS nama, t.jenis, p.nama AS pegawai, p.nip FROM riwayat_pelatihan r JOIN pegawai p ON p.id = r.pegawai_id LEFT JOIN pelatihan t ON t.id = r.pelatihan_id WHERE r.sumber = 'pegawai' AND r.status <> 'menunggu' ORDER BY r.diverifikasi_pada DESC, r.id DESC LIMIT 30"))]; },
    'putuskan' => function ($u) {
        $r = ada('riwayat_pelatihan', m('id'), 'Ajuan'); if ($r['status'] !== 'menunggu') throw new Galat('Ajuan ini sudah diputuskan.');
        $s = pilihan('status', 'Keputusan', ['disetujui', 'ditolak']); $x = ['status' => $s, 'catatan_admin' => teks('catatan', 'Alasan', $s === 'ditolak', 500), 'diverifikasi_oleh' => $u['id'], 'diverifikasi_pada' => sekarang()];
        if ($s === 'disetujui') { $p = bulat('pelatihan_id', 'Padanan pelatihan') ?: $r['pelatihan_id']; if (!$p) throw new Galat('Pilih padanan di katalog dulu, supaya pelatihan ini dihitung.'); ada('pelatihan', $p, 'Pelatihan'); cegahGanda($r['pegawai_id'], ['pelatihan_id' => $p, 'tanggal_selesai' => $r['tanggal_selesai']], $r['id']); $x['pelatihan_id'] = $p; }
        ubah('riwayat_pelatihan', $x, $r['id']); catat($s, 'riwayat_pelatihan', $r['id'], $x); return ['ok' => true];
    },
    'laporan' => function () {
        $w = ['p.aktif = 1']; $a = []; $on = ["r.pegawai_id = p.id", "r.status = 'disetujui'"]; $b = [];
        if ($x = tanggal('dari', 'Tanggal awal', false)) { $on[] = 'r.tanggal_selesai >= ?'; $b[] = $x; } if ($y = tanggal('sampai', 'Tanggal akhir', false)) { $on[] = 'r.tanggal_selesai <= ?'; $b[] = $y; } if ($x && $y && $y < $x) throw new Galat('Tanggal akhir tidak boleh sebelum tanggal awal.');
        foreach (['fungsi_id', 'jabatan_id'] as $k) if ($v = (int)m($k)) { $w[] = "p.$k = ?"; $a[] = $v; }
        $semuaPeg = m('tanpa_pelatihan') === true; $luar = []; $c = [];
        if (m('jenis')) { $luar[] = 't.jenis = ?'; $c[] = pilihan('jenis', 'Jenis', ['teknis', 'mansoskul']); }
        if ($k = m('kategori')) { if ($k === 'lainnya') $luar[] = 'k.id IS NULL'; else { $luar[] = 'k.kategori = ?'; $c[] = pilihan('kategori', 'Kategori', KATEGORI); } }
        $dalam = 'SELECT r.id, r.pegawai_id, r.tanggal_mulai, r.tanggal_selesai, r.penyelenggara, r.nomor_sertifikat, COALESCE(r.jam_pelatihan, t.jam_pelatihan) AS jam_pelatihan, t.kode, t.nama AS pelatihan, t.jenis, k.kategori FROM riwayat_pelatihan r JOIN pegawai p ON p.id = r.pegawai_id JOIN pelatihan t ON t.id = r.pelatihan_id LEFT JOIN kebutuhan_pelatihan k ON k.jabatan_id = p.jabatan_id AND k.pelatihan_id = t.id WHERE ' . implode(' AND ', array_merge($on, $luar));
        return ['daftar' => semua("SELECT p.id AS pegawai_id, p.nip, p.nama, j.nama AS jabatan, f.nama AS fungsi, x.kode, x.pelatihan, x.jenis, x.kategori, x.tanggal_mulai, x.tanggal_selesai, x.jam_pelatihan, x.penyelenggara, x.nomor_sertifikat FROM pegawai p JOIN jabatan j ON j.id = p.jabatan_id JOIN fungsi_penempatan f ON f.id = p.fungsi_id " . ($semuaPeg ? 'LEFT ' : '') . "JOIN ($dalam) x ON x.pegawai_id = p.id WHERE " . implode(' AND ', $w) . ' ORDER BY p.nama, x.tanggal_selesai DESC', array_merge($b, $c, $a))];
    },
    'induk' => function () { global $INDUK; $t = tabelInduk(); $x = $t === 'rekomendasi_mansoskul' ? 'SELECT r.*, k.nama AS kompetensi, t.nama AS pelatihan FROM rekomendasi_mansoskul r JOIN kompetensi_mansoskul k ON k.id = r.kompetensi_id JOIN pelatihan t ON t.id = r.pelatihan_id ORDER BY k.urutan, r.prioritas' : "SELECT * FROM $t ORDER BY " . $INDUK[$t]['urut']; return ['daftar' => semua($x)]; },
    'simpan_induk' => function () { global $INDUK; $t = tabelInduk(); $id = (int)m('id'); if ($id) ada($t, $id, $INDUK[$t]['label']); $r = $INDUK[$t]['isi']($id); if ($id) ubah($t, $r, $id); else $id = tambah($t, $r); catat('simpan', $t, $id, $r); return ['id' => $id]; },
    'hapus_induk' => function () { global $INDUK; $t = tabelInduk(); $r = ada($t, m('id'), $INDUK[$t]['label']); try { q("DELETE FROM $t WHERE id = ?", [$r['id']]); } catch (PDOException $e) { if (substr($e->getCode(), 0, 2) === '23') throw new Galat($INDUK[$t]['label'] . ' ini masih dipakai data lain, jadi tidak bisa dihapus.' . (isset($r['aktif']) ? ' Nonaktifkan saja.' : '')); throw $e; } catat('hapus', $t, $r['id'], $r); return ['ok' => true]; },
    'standar' => function () { return ['nilai' => semua('SELECT kompetensi_id, nilai_standar FROM standar_mansoskul WHERE jabatan_id = ?', [(int)m('jabatan_id')]), 'nilai_maks' => pengaturan('nilai_maks')]; },
    'simpan_standar' => function () { $l = []; foreach ((array)m('jabatan') as $j) $l[] = (int)ada('jabatan', $j, 'Jabatan')['id']; if (!$l) throw new Galat('Pilih jabatan.'); $n = simpanNilai(m('nilai'), 'Standar'); foreach ($l as $j) { q('DELETE FROM standar_mansoskul WHERE jabatan_id = ?', [$j]); foreach ($n as $k => $v) tambah('standar_mansoskul', ['jabatan_id' => $j, 'kompetensi_id' => $k, 'nilai_standar' => $v]); catat('simpan standar', 'jabatan', $j, $n); } return ['jumlah' => count($l)]; },
    'impor' => function ($u) { return imporData($u, (string)m('jenis'), m('baris'), m('simpan') === true, m('buat_induk') === true, (string)m('berkas')); },
    'riwayat_impor' => function () { return ['daftar' => semua('SELECT i.*, u.username FROM impor_data i JOIN pengguna u ON u.id = i.pengguna_id ORDER BY i.id DESC LIMIT 20')]; },
    'akun' => function () { return ['daftar' => semua('SELECT u.id, u.username, u.peran, u.aktif, u.wajib_ganti_sandi, u.login_terakhir, p.nama FROM pengguna u LEFT JOIN pegawai p ON p.id = u.pegawai_id ORDER BY u.peran, p.nama, u.username'), 'tanpa_akun' => (int)nilai('SELECT COUNT(*) FROM pegawai p WHERE p.aktif = 1 AND NOT EXISTS (SELECT 1 FROM pengguna u WHERE u.pegawai_id = p.id)')]; },
    'buat_akun' => function () { $id = (int)m('pegawai_id'); $h = []; foreach (semua('SELECT p.* FROM pegawai p WHERE p.aktif = 1 AND NOT EXISTS (SELECT 1 FROM pengguna u WHERE u.pegawai_id = p.id)' . ($id ? ' AND p.id = ' . $id : '') . ' ORDER BY p.nama LIMIT ' . ($id ? 1 : 200)) as $p) { $a = buatAkun($p); catat('buat akun', 'pengguna', $a['id']); $h[] = $a; } if (!$h) throw new Galat('Semua pegawai aktif sudah punya akun.'); return ['akun' => $h]; },
    'buat_admin' => function () { $n = teks('username', 'Username', true, 60); if (!preg_match('/^[\w.@-]{3,}$/', $n)) throw new Galat('Username minimal 3 karakter, tanpa spasi.'); unik('pengguna', 'username', $n, 0, 'Username'); $s = sandiAwal(); $id = tambah('pengguna', ['username' => $n, 'password_hash' => password_hash($s, PASSWORD_DEFAULT), 'peran' => 'admin', 'wajib_ganti_sandi' => 1, 'aktif' => 1]); catat('buat admin', 'pengguna', $id); return ['akun' => [['id' => $id, 'nama' => 'Admin', 'username' => $n, 'password' => $s]]]; },
    'reset_sandi' => function ($u) { $a = ada('pengguna', m('id'), 'Akun'); if ($a['id'] == $u['id']) throw new Galat('Ganti password Anda sendiri lewat menu Akun Saya.'); $s = sandiAwal(); ubah('pengguna', ['password_hash' => password_hash($s, PASSWORD_DEFAULT), 'wajib_ganti_sandi' => 1, 'gagal_login' => 0, 'dikunci_sampai' => null], $a['id']); catat('reset password', 'pengguna', $a['id']); return ['akun' => [['id' => $a['id'], 'nama' => $a['pegawai_id'] ? nilai('SELECT nama FROM pegawai WHERE id = ?', [$a['pegawai_id']]) : 'Admin', 'username' => $a['username'], 'password' => $s]]]; },
    'aktif_akun' => function ($u) { $a = ada('pengguna', m('id'), 'Akun'); if ($a['id'] == $u['id']) throw new Galat('Akun yang sedang dipakai tidak bisa dinonaktifkan.'); ubah('pengguna', ['aktif' => m('aktif') === true ? 1 : 0], $a['id']); catat(m('aktif') === true ? 'aktifkan' : 'nonaktifkan', 'pengguna', $a['id']); return ['ok' => true]; },
    'log' => function () { return ['daftar' => semua('SELECT l.id, l.aksi, l.tabel, l.dibuat_pada, u.username, COALESCE(p.nama, ?) AS nama FROM log_aktivitas l JOIN pengguna u ON u.id = l.pengguna_id LEFT JOIN pegawai p ON p.id = u.pegawai_id ORDER BY l.id DESC LIMIT 50', ['Admin'])]; },
    'pengaturan' => function () { return pengaturan() + ['kosong' => !nilai('SELECT COUNT(*) FROM pegawai') && !nilai('SELECT COUNT(*) FROM jabatan') && !nilai('SELECT COUNT(*) FROM pelatihan'), 'database' => konfig()['database']]; },
    'simpan_pengaturan' => function () {
        $r = ['instansi' => teks('instansi', 'Nama instansi', false, 80) ?: '']; foreach (KATEGORI as $k) $r["bobot_$k"] = bulat("bobot_$k", 'Bobot', true, 1, 100); $r['nilai_maks'] = bulat('nilai_maks', 'Nilai tertinggi', true, 1, 100); $r['gap_besar'] = desimal('gap_besar', 'Batas gap besar', 0.01, 100); $r['hari_peringatan'] = bulat('hari_peringatan', 'Hari peringatan', true, 0, 730); $r['perlu_verifikasi'] = m('perlu_verifikasi') === false ? 0 : 1;
        $t = max((float)nilai('SELECT MAX(nilai) FROM nilai_mansoskul'), (float)nilai('SELECT MAX(nilai_standar) FROM standar_mansoskul')); if ($t > $r['nilai_maks']) throw new Galat('Sudah ada nilai atau standar sebesar ' . ($t + 0) . ', jadi nilai tertinggi tidak bisa lebih kecil dari itu.');
        foreach ($r as $k => $v) { q('DELETE FROM pengaturan WHERE kunci = ?', [$k]); tambah('pengaturan', ['kunci' => $k, 'nilai' => (string)$v]); } catat('simpan', 'pengaturan', 0, $r); return ['ok' => true];
    },
    'isi_contoh' => function ($u) { require __DIR__ . '/inti/contoh.php'; if (nilai('SELECT COUNT(*) FROM pegawai') || nilai('SELECT COUNT(*) FROM jabatan') || nilai('SELECT COUNT(*) FROM pelatihan')) throw new Galat('Data contoh hanya bisa diisi saat aplikasi masih kosong.'); isiContoh($u); catat('isi data contoh', 'pegawai', 0); return ['ok' => true]; },
    'kosongkan' => function ($u) {
        if (m('yakin') !== 'KOSONGKAN') throw new Galat('Ketik KOSONGKAN untuk melanjutkan.'); if (!password_verify((string)m('sandi'), $u['password_hash'])) throw new Galat('Password salah.');
        q("DELETE FROM log_aktivitas WHERE pengguna_id IN (SELECT id FROM pengguna WHERE peran = 'pegawai')"); q("DELETE FROM pengguna WHERE peran = 'pegawai'");
        foreach (['nilai_mansoskul', 'asesmen', 'riwayat_pelatihan', 'rekomendasi_mansoskul', 'standar_mansoskul', 'kebutuhan_pelatihan', 'pegawai', 'pelatihan', 'jabatan', 'fungsi_penempatan', 'impor_data'] as $t) q("DELETE FROM $t");
        foreach (glob(dirData() . '/berkas/*') ?: [] as $f) hapusBerkas(basename($f)); catat('kosongkan semua data', 'pegawai', 0); return ['ok' => true];
    },
];
function simpanNilai($n, $label) { $h = []; $k = pengaturan('nilai_maks'); foreach ((array)$n as $id => $v) { if ($v === null || $v === '') continue; ada('kompetensi_mansoskul', $id, 'Kompetensi'); if (!is_numeric($v) || $v < 0 || $v > $k) throw new Galat("$label harus angka 0 sampai $k."); $h[(int)$id] = round((float)$v, 2); } return $h; }

// ---------- pintu masuk
$BACA = ['sesi', 'berkas', 'saya', 'beranda', 'pilihan', 'kebutuhan', 'pegawai', 'pegawai_detail', 'asesmen', 'verifikasi', 'induk', 'standar', 'riwayat_impor', 'akun', 'pengaturan', 'log'];
try {
    if (!is_dir(dirData())) mkdir(dirData(), 0700, true);
    $aksi = is_string($_GET['aksi'] ?? null) ? $_GET['aksi'] : '';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if (!$post && !in_array($aksi, $BACA, true)) kirim(['pesan' => 'Permintaan ditolak.'], 405);
    if ($post && ($_SERVER['HTTP_X_KOMPSDM'] ?? '') !== '1') kirim(['pesan' => empty($_POST) && empty($_FILES) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 5e6 ? 'Berkas terlalu besar. Maksimal 5 MB.' : 'Permintaan ditolak.'], 403);
    db(); session_start();
    if ($aksi === 'masuk') {
        $n = teks('username', 'Username', true); $u = satu('SELECT * FROM pengguna WHERE LOWER(username) = LOWER(?)', [$n]);
        if ($u && $u['dikunci_sampai'] && $u['dikunci_sampai'] > sekarang()) throw new Galat('Terlalu banyak percobaan. Coba lagi beberapa menit lagi.');
        $ok = password_verify((string)m('sandi'), $u ? $u['password_hash'] : '$2y$10$wMdDNIDcrTbOZx1ShlikTu4sR5kKU.Ve8mtlcHz/eXCkXfci6fgJy');
        if (!$ok || !$u || !$u['aktif'] || ($u['peran'] === 'pegawai' && !nilai('SELECT aktif FROM pegawai WHERE id = ?', [$u['pegawai_id']]))) {
            if ($u && !$ok) { $g = $u['gagal_login'] + 1; ubah('pengguna', $g >= 5 ? ['gagal_login' => 0, 'dikunci_sampai' => date('Y-m-d H:i:s', time() + 300)] : ['gagal_login' => $g], $u['id']); }
            throw new Galat('Username atau password salah.');
        }
        ubah('pengguna', ['gagal_login' => 0, 'dikunci_sampai' => null, 'login_terakhir' => sekarang()], $u['id']); session_regenerate_id(true); $_SESSION = ['id' => (int)$u['id'], 'sidik' => sidik($u), 'pakai' => time()]; $aksi = 'sesi';
    }
    if ($aksi === 'keluar') { $_SESSION = []; session_destroy(); kirim(['ok' => true]); }
    $u = akunSaya();
    if ($aksi === 'sesi') kirim(['instansi' => pengaturan('instansi'), 'akun' => $u ? ['username' => $u['username'], 'peran' => $u['peran'], 'wajib_ganti' => (bool)$u['wajib_ganti_sandi'], 'nama' => $u['pegawai_id'] ? nilai('SELECT nama FROM pegawai WHERE id = ?', [$u['pegawai_id']]) : 'Admin'] : null]);
    if (!$u) kirim(['pesan' => 'Silakan login lagi.'], 401);
    if ($u['wajib_ganti_sandi'] && $aksi !== 'ganti_sandi') kirim(['pesan' => 'Ganti password awal dulu.', 'wajib_ganti' => true], 403);
    $boleh = $UMUM + ($u['peran'] === 'admin' ? $ADMIN : $PEGAWAI);
    if (!isset($boleh[$aksi])) kirim(['pesan' => 'Halaman ini tidak tersedia untuk akun Anda.'], 403);
    $f = $boleh[$aksi];
    if (!$post) session_write_close();
    if (!$post) kirim($f($u));
    cadangkan();
    try { $h = dalamTransaksi(function () use ($f, $u) { return $f($u); }); } catch (Throwable $e) { bersihkanBerkas('baru'); throw $e; }
    bersihkanBerkas('hapus'); kirim($h);
} catch (Galat $e) { kirim(['pesan' => $e->getMessage()], 400); }
catch (PDOException $e) { error_log($e); kirim(['pesan' => strpos($e->getMessage(), 'could not find driver') !== false ? 'Ekstensi database PHP belum aktif. Jalankan lewat Mulai.bat.' : (konfig()['database'] === 'mysql' && in_array($e->getCode(), [2002, 1045], true) ? 'MySQL belum berjalan atau password di config.php salah.' : 'Data gagal diproses. Coba lagi.')], 500); }
catch (Throwable $e) { error_log($e); kirim(['pesan' => 'Terjadi kesalahan di server. Lihat jendela server.'], 500); }
