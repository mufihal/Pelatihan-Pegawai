<?php
// Impor baris dari Excel. Pratinjau memakai proses yang sama persis, lalu dibatalkan (rollback).
class BatalPratinjau extends Exception {}

function imporData($u, $jenis, $baris, $simpan, $buatInduk, $berkas) {
    $sah = ['jabatan', 'fungsi_penempatan', 'pelatihan', 'kebutuhan_pelatihan', 'pegawai', 'riwayat_pelatihan', 'standar_mansoskul', 'nilai_mansoskul'];
    if (!in_array($jenis, $sah, true)) throw new Galat('Jenis data tidak dikenali.');
    if (!is_array($baris) || !$baris) throw new Galat('Tidak ada baris yang bisa dibaca.');
    if (count($baris) > 5000) throw new Galat('Maksimal 5.000 baris sekali impor. Bagi filenya dulu.');
    // api.php sudah membuka transaksi, jadi pratinjau memakai titik simpan
    $d = db(); $d->exec('SAVEPOINT impor');
    $im = new Impor($buatInduk); $hasil = []; $ok = 0; $gagal = 0;
    foreach (array_values($baris) as $i => $b) {
        $d->exec('SAVEPOINT baris');
        try { $s = $im->baris($jenis, is_array($b) ? $b : []); $d->exec('RELEASE SAVEPOINT baris'); $ok++; $hasil[] = ['ok' => true, 'ket' => $s]; }
        catch (Galat $e) { $d->exec('ROLLBACK TO SAVEPOINT baris'); $im->lupa(); $gagal++; $hasil[] = ['ok' => false, 'ket' => $e->getMessage()]; }
    }
    $induk = $im->dibuat;
    if ($simpan) {
        if (!$ok) throw new Galat('Tidak ada baris yang bisa disimpan.');
        $id = tambah('impor_data', ['pengguna_id' => $u['id'], 'jenis' => $jenis, 'nama_berkas' => mb_substr($berkas ?: 'tanpa nama', 0, 190), 'baris_berhasil' => $ok, 'baris_gagal' => $gagal, 'dibuat_pada' => sekarang()]);
        catat('impor ' . $jenis, 'impor_data', $id);
    } else $d->exec('ROLLBACK TO SAVEPOINT impor');
    return ['berhasil' => $ok, 'gagal' => $gagal, 'baris' => $hasil, 'induk_baru' => $induk, 'disimpan' => $simpan];
}

class Impor {
    public $dibuat = []; private $buat; private $peta = []; private $sementara = [];
    function __construct($buat) { $this->buat = $buat; }
    function lupa() { $this->peta = []; foreach ($this->sementara as $k) unset($this->dibuat[$k]); $this->sementara = []; }

    private function t($b, $k, $label, $wajib = true, $maks = 190) { $v = $b[$k] ?? null; $v = is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string)$v)) : ''; if ($v === '') { if ($wajib) throw new Galat("$label kosong"); return null; } if (mb_strlen($v) > $maks) throw new Galat("$label terlalu panjang"); return $v; }
    private function angka($b, $k, $label, $wajib, $min, $maks, $bulat = true) { $v = $this->t($b, $k, $label, $wajib); if ($v === null) return null; $v = str_replace(',', '.', $v); if (!is_numeric($v) || $v < $min || $v > $maks || ($bulat && (int)$v != $v)) throw new Galat("$label \"$v\" harus angka $min sampai $maks"); return $bulat ? (int)$v : round((float)$v, 2); }
    private function tgl($b, $k, $label) { $v = $this->t($b, $k, $label); if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$#', $v, $a)) $v = sprintf('%04d-%02d-%02d', $a[3], $a[2], $a[1]); if (!tanggalSah($v)) throw new Galat("$label \"$v\" tidak sah"); return $v; }
    private function kodeBaru($t, $awal) { $n = (int)nilai("SELECT COUNT(*) FROM $t"); do { $n++; $k = $awal . str_pad((string)$n, 3, '0', STR_PAD_LEFT); } while (nilai("SELECT id FROM $t WHERE kode = ?", [$k]) !== null); return $k; }

    /** Cari data induk lewat kode atau nama. Kalau belum ada dan diizinkan, dibuat otomatis. */
    private function induk($t, $v, $label, $boleh = true) {
        $kunci = "$t|" . mb_strtolower($v); if (isset($this->peta[$kunci])) return $this->peta[$kunci];
        $adaKode = $t === 'jabatan' || $t === 'pelatihan'; $id = $adaKode ? nilai("SELECT id FROM $t WHERE LOWER(kode) = LOWER(?)", [$v]) : null;
        if ($id === null) $id = nilai("SELECT id FROM $t WHERE LOWER(nama) = LOWER(?)", [$v]);
        if ($id === null) {
            if (!$this->buat || !$boleh) throw new Galat("$label \"$v\" belum terdaftar");
            $r = ['nama' => $v]; if ($t === 'jabatan') $r['kode'] = $this->kodeBaru($t, 'J'); if ($t === 'pelatihan') $r += ['kode' => $this->kodeBaru($t, 'P'), 'jenis' => 'teknis'];
            $id = tambah($t, $r); $this->dibuat[$kunci] = "$label: $v"; $this->sementara[] = $kunci;
        }
        return $this->peta[$kunci] = (int)$id;
    }
    private function nipUtuh($n) { if (preg_match('/^\d(\.\d+)?E\+\d+$/i', $n)) throw new Galat('NIP terpotong oleh Excel. Ubah format kolom NIP menjadi Text, lalu ketik ulang NIP-nya'); }
    private function pegawai($b) { $n = $this->t($b, 'nip', 'NIP'); $this->nipUtuh($n); $id = nilai('SELECT id FROM pegawai WHERE nip = ?', [$n]); if ($id === null) throw new Galat("NIP $n belum terdaftar"); return (int)$id; }
    /** Tambah, atau perbarui kalau sudah ada. Mengembalikan keterangan untuk pratinjau. */
    private function taruh($t, $cari, $isi) { $w = []; $p = []; foreach ($cari as $k => $v) { $w[] = "LOWER($k) = LOWER(?)"; $p[] = $v; } $l = satu("SELECT * FROM $t WHERE " . implode(' AND ', $w), $p); if (!$l) { tambah($t, $cari + $isi); return 'Baru'; } $beda = array_filter($isi, function ($v, $k) use ($l) { return $v !== null && $l[$k] != $v; }, ARRAY_FILTER_USE_BOTH); if (!$beda) return 'Sudah ada, tidak berubah'; ubah($t, $beda, $l['id']); return 'Diperbarui'; }

    function baris($jenis, $b) { $h = $this->proses($jenis, $b); $this->sementara = []; return $h; }
    private function proses($jenis, $b) {
        switch ($jenis) {
            case 'jabatan': $n = $this->t($b, 'nama', 'Nama jabatan'); $k = $this->t($b, 'kode', 'Kode', false, 40); $j = $this->t($b, 'jenjang', 'Jenjang', false, 80);
                if (!$k) { $a = satu('SELECT kode FROM jabatan WHERE LOWER(nama) = LOWER(?)', [$n]); $k = $a ? $a['kode'] : $this->kodeBaru('jabatan', 'J'); }
                if (nilai('SELECT id FROM jabatan WHERE LOWER(nama) = LOWER(?) AND LOWER(kode) <> LOWER(?)', [$n, $k]) !== null) throw new Galat("Nama \"$n\" sudah dipakai kode lain");
                return $this->taruh('jabatan', ['kode' => $k], ['nama' => $n, 'jenjang' => $j]);
            case 'fungsi_penempatan': return $this->taruh('fungsi_penempatan', ['nama' => $this->t($b, 'nama', 'Nama fungsi')], []);
            case 'pelatihan': $n = $this->t($b, 'nama', 'Nama pelatihan'); $k = $this->t($b, 'kode', 'Kode', false, 40); $s = mb_strtolower($this->t($b, 'jenis', 'Jenis', false) ?: ''); $j = $s === '' ? null : (preg_match('/man|sos|kult/', $s) ? 'mansoskul' : (strpos($s, 'tek') !== false ? 'teknis' : null)); if ($s !== '' && !$j) throw new Galat("Jenis \"$s\" harus teknis atau mansoskul");
                $a = satu('SELECT kode, jenis FROM pelatihan WHERE ' . ($k ? 'LOWER(kode)' : 'LOWER(nama)') . ' = LOWER(?)', [$k ?: $n]); if (!$k) $k = $a ? $a['kode'] : $this->kodeBaru('pelatihan', 'P'); if (!$a && !$j) $j = 'teknis';
                if (nilai('SELECT id FROM pelatihan WHERE LOWER(nama) = LOWER(?) AND LOWER(kode) <> LOWER(?)', [$n, $k]) !== null) throw new Galat("Nama \"$n\" sudah dipakai kode lain");
                return $this->taruh('pelatihan', ['kode' => $k], ['nama' => $n, 'jenis' => $j, 'jam_pelatihan' => $this->angka($b, 'jam_pelatihan', 'Jam pelatihan', false, 1, 5000), 'masa_berlaku_bulan' => $this->angka($b, 'masa_berlaku_bulan', 'Masa berlaku', false, 1, 600)]);
            case 'kebutuhan_pelatihan': $k = mb_strtolower($this->t($b, 'kategori', 'Kategori')); $kat = null; foreach (KATEGORI as $x) if (strpos($k, $x) !== false) $kat = $x; if (!$kat) throw new Galat("Kategori \"$k\" harus Mutlak, Penting, atau Perlu");
                $j = $this->t($b, 'jabatan', 'Jabatan'); $p = $this->t($b, 'pelatihan', 'Pelatihan'); return $this->taruh('kebutuhan_pelatihan', ['jabatan_id' => $this->induk('jabatan', $j, 'Jabatan'), 'pelatihan_id' => $this->induk('pelatihan', $p, 'Pelatihan')], ['kategori' => $kat]);
            case 'pegawai': $nip = $this->t($b, 'nip', 'NIP', true, 40); $this->nipUtuh($nip); $n = $this->t($b, 'nama', 'Nama'); $e = $this->t($b, 'email', 'Email', false); if ($e && !filter_var($e, FILTER_VALIDATE_EMAIL)) throw new Galat("Email \"$e\" tidak sah"); $j = $this->t($b, 'jabatan', 'Jabatan'); $f = $this->t($b, 'fungsi', 'Fungsi penempatan');
                return $this->taruh('pegawai', ['nip' => $nip], ['nama' => $n, 'email' => $e, 'jabatan_id' => $this->induk('jabatan', $j, 'Jabatan'), 'fungsi_id' => $this->induk('fungsi_penempatan', $f, 'Fungsi')]);
            case 'riwayat_pelatihan': $pg = $this->pegawai($b); $s = $this->tgl($b, 'tanggal_selesai', 'Tanggal selesai'); $a = $this->t($b, 'tanggal_mulai', 'Tanggal mulai', false) === null ? $s : $this->tgl($b, 'tanggal_mulai', 'Tanggal mulai'); if ($s < $a) throw new Galat('Tanggal selesai sebelum tanggal mulai'); if ($s > date('Y-m-d')) throw new Galat('Pelatihan belum selesai'); $p = $this->induk('pelatihan', $this->t($b, 'pelatihan', 'Pelatihan'), 'Pelatihan');
                if (nilai("SELECT id FROM riwayat_pelatihan WHERE pegawai_id = ? AND pelatihan_id = ? AND tanggal_selesai = ? AND status = 'disetujui'", [$pg, $p, $s]) !== null) return 'Sudah ada, dilewati';
                tambah('riwayat_pelatihan', ['pegawai_id' => $pg, 'pelatihan_id' => $p, 'tanggal_mulai' => $a, 'tanggal_selesai' => $s, 'penyelenggara' => $this->t($b, 'penyelenggara', 'Penyelenggara', false), 'jam_pelatihan' => $this->angka($b, 'jam_pelatihan', 'Jam pelatihan', false, 1, 5000), 'nomor_sertifikat' => $this->t($b, 'nomor_sertifikat', 'Nomor sertifikat', false), 'sumber' => 'impor', 'status' => 'disetujui', 'diverifikasi_oleh' => $_SESSION['id'], 'diverifikasi_pada' => sekarang()]); return 'Baru';
            case 'standar_mansoskul': $k = $this->induk('kompetensi_mansoskul', $this->t($b, 'kompetensi', 'Kompetensi'), 'Kompetensi', false); $v = $this->angka($b, 'nilai', 'Standar', true, 0, pengaturan('nilai_maks'), false); return $this->taruh('standar_mansoskul', ['jabatan_id' => $this->induk('jabatan', $this->t($b, 'jabatan', 'Jabatan'), 'Jabatan'), 'kompetensi_id' => $k], ['nilai_standar' => $v]);
            case 'nilai_mansoskul': $pg = $this->pegawai($b); $s = $this->tgl($b, 'tanggal', 'Tanggal asesmen'); if ($s > date('Y-m-d')) throw new Galat('Tanggal asesmen belum tiba'); $k = $this->induk('kompetensi_mansoskul', $this->t($b, 'kompetensi', 'Kompetensi'), 'Kompetensi', false); $v = $this->angka($b, 'nilai', 'Nilai', true, 0, pengaturan('nilai_maks'), false);
                $a = nilai('SELECT id FROM asesmen WHERE pegawai_id = ? AND tanggal = ?', [$pg, $s]); if ($a === null) $a = tambah('asesmen', ['pegawai_id' => $pg, 'tanggal' => $s, 'penyelenggara' => $this->t($b, 'penyelenggara', 'Penyelenggara', false)]); return $this->taruh('nilai_mansoskul', ['asesmen_id' => (int)$a, 'kompetensi_id' => $k], ['nilai' => $v]);
        }
    }
}
