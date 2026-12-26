<?php
/*
 * RUMUS GAP DAN REKOMENDASI
 * Seluruh perhitungan ada di berkas ini. Kalau instansi punya rumus sendiri, cukup ubah di sini.
 *
 * Teknis
 *   terpenuhi   = ada riwayat disetujui dan masa berlakunya belum habis
 *   gap         = jumlah pelatihan yang dibutuhkan jabatan tetapi belum terpenuhi
 *   indeks      = jumlah bobot yang terpenuhi / jumlah bobot yang dibutuhkan x 100
 *   rekomendasi = pelatihan gap, urut Mutlak, Penting, Perlu
 * Mansoskul
 *   gap         = standar jabatan - nilai asesmen terbaru (tidak pernah di bawah 0)
 *   indeks      = rata-rata (nilai / standar, paling tinggi 100%)
 *   rekomendasi = pelatihan yang dipasangkan ke kompetensi itu, kalau gap >= gap_minimal
 * Bobot dan batas diatur di menu Pengaturan.
 */
const KATEGORI = ['mutlak', 'penting', 'perlu'];

function berlakuSampai($selesai, $bulan) {
    if (!$bulan) return null;
    $t = new DateTime(substr($selesai, 0, 7) . '-01'); $t->modify("+$bulan months");
    $hari = min((int)substr($selesai, 8, 2), (int)$t->format('t'));
    return $t->format('Y-m-') . str_pad($hari, 2, '0', STR_PAD_LEFT);
}

/** Hasil kompetensi untuk semua pegawai aktif, atau satu pegawai kalau $id diisi. Kunci larik = id pegawai. */
function hitungKompetensi($id = null) {
    $S = pengaturan(); $kini = date('Y-m-d'); $batas = date('Y-m-d', strtotime("+{$S['hari_peringatan']} days"));
    $di = $id ? ' AND p.id = ' . (int)$id : ' AND p.aktif = 1';
    $orang = semua("SELECT p.id, p.nip, p.nama, p.email, p.aktif, p.jabatan_id, p.fungsi_id, j.nama AS jabatan, f.nama AS fungsi FROM pegawai p JOIN jabatan j ON j.id = p.jabatan_id JOIN fungsi_penempatan f ON f.id = p.fungsi_id WHERE 1 = 1$di ORDER BY p.nama");
    $butuh = []; foreach (semua("SELECT k.jabatan_id, k.kategori, t.id, t.kode, t.nama, t.jenis, t.jam_pelatihan, t.masa_berlaku_bulan FROM kebutuhan_pelatihan k JOIN pelatihan t ON t.id = k.pelatihan_id WHERE t.aktif = 1 ORDER BY t.nama") as $r) $butuh[$r['jabatan_id']][] = $r;
    $ikut = []; foreach (semua("SELECT r.pegawai_id, r.pelatihan_id, MAX(r.tanggal_selesai) AS selesai FROM riwayat_pelatihan r JOIN pegawai p ON p.id = r.pegawai_id WHERE r.status = 'disetujui' AND r.pelatihan_id IS NOT NULL$di GROUP BY r.pegawai_id, r.pelatihan_id") as $r) $ikut[$r['pegawai_id']][$r['pelatihan_id']] = $r['selesai'];
    $std = []; foreach (semua('SELECT jabatan_id, kompetensi_id, nilai_standar FROM standar_mansoskul') as $r) $std[$r['jabatan_id']][$r['kompetensi_id']] = (float)$r['nilai_standar'];
    $as = []; foreach (semua("SELECT a.id, a.pegawai_id, a.tanggal FROM asesmen a JOIN pegawai p ON p.id = a.pegawai_id WHERE 1 = 1$di ORDER BY a.tanggal") as $r) $as[$r['pegawai_id']] = $r;
    $nil = []; foreach (semua("SELECT n.asesmen_id, n.kompetensi_id, n.nilai FROM nilai_mansoskul n JOIN asesmen a ON a.id = n.asesmen_id JOIN pegawai p ON p.id = a.pegawai_id WHERE 1 = 1$di") as $r) $nil[$r['asesmen_id']][$r['kompetensi_id']] = (float)$r['nilai'];
    $komp = semua('SELECT id, nama, kelompok FROM kompetensi_mansoskul ORDER BY urutan, id');
    $rek = []; foreach (semua('SELECT r.kompetensi_id, r.gap_minimal, r.prioritas, t.id, t.kode, t.nama, t.masa_berlaku_bulan FROM rekomendasi_mansoskul r JOIN pelatihan t ON t.id = r.pelatihan_id WHERE t.aktif = 1 ORDER BY r.prioritas, t.nama') as $r) $rek[$r['kompetensi_id']][] = $r;

    $hasil = [];
    foreach ($orang as $p) {
        // --- teknis
        $per = []; foreach (KATEGORI as $k) $per[$k] = ['dibutuhkan' => 0, 'sudah' => 0];
        $daftar = []; $bPenuh = 0; $bButuh = 0;
        foreach ($butuh[$p['jabatan_id']] ?? [] as $t) {
            $selesai = $ikut[$p['id']][$t['id']] ?? null;
            $sampai = $selesai ? berlakuSampai($selesai, (int)$t['masa_berlaku_bulan']) : null;
            $status = !$selesai ? 'belum' : ($sampai && $sampai < $kini ? 'habis' : ($sampai && $sampai <= $batas ? 'segera_habis' : 'sudah'));
            $penuh = $status === 'sudah' || $status === 'segera_habis';
            $b = $S['bobot_' . $t['kategori']]; $bButuh += $b; if ($penuh) $bPenuh += $b;
            $per[$t['kategori']]['dibutuhkan']++; if ($penuh) $per[$t['kategori']]['sudah']++;
            $daftar[] = ['pelatihan_id' => (int)$t['id'], 'kode' => $t['kode'], 'nama' => $t['nama'], 'jenis' => $t['jenis'], 'jam_pelatihan' => $t['jam_pelatihan'], 'kategori' => $t['kategori'], 'status' => $status, 'terpenuhi' => $penuh, 'selesai' => $selesai, 'berlaku_sampai' => $sampai];
        }
        usort($daftar, function ($a, $b) { return [array_search($a['kategori'], KATEGORI), $a['nama']] <=> [array_search($b['kategori'], KATEGORI), $b['nama']]; });
        $gapT = count(array_filter($daftar, function ($x) { return !$x['terpenuhi']; }));

        // --- mansoskul
        $a = $as[$p['id']] ?? null; $n = $a ? ($nil[$a['id']] ?? []) : []; $baris = []; $jum = 0; $cacah = 0; $gapM = 0; $rekom = [];
        foreach ($komp as $c) {
            $s = $std[$p['jabatan_id']][$c['id']] ?? null; $v = $n[$c['id']] ?? null;
            $g = $s !== null && $v !== null ? round(max(0, $s - $v), 2) : null; $latih = [];
            if ($g !== null) { $jum += $s > 0 ? min(1, $v / $s) : 1; $cacah++; }
            if ($g > 0) {
                $gapM++;
                foreach ($rek[$c['id']] ?? [] as $t) if ($g >= $t['gap_minimal']) {
                    $selesai = $ikut[$p['id']][$t['id']] ?? null; $sampai = $selesai ? berlakuSampai($selesai, (int)$t['masa_berlaku_bulan']) : null;
                    // sudah ikut sesudah asesmen: tidak disarankan ulang, tunggu asesmen berikutnya
                    $x = ['pelatihan_id' => (int)$t['id'], 'kode' => $t['kode'], 'nama' => $t['nama'], 'sudah_sejak_asesmen' => $selesai !== null && $selesai >= $a['tanggal'] && !($sampai && $sampai < $kini)];
                    $latih[] = $x; if (!$x['sudah_sejak_asesmen']) $rekom[$t['id']] = $x;
                }
            }
            if ($s !== null || $v !== null) $baris[] = ['kompetensi_id' => (int)$c['id'], 'nama' => $c['nama'], 'kelompok' => $c['kelompok'], 'standar' => $s, 'nilai' => $v, 'gap' => $g, 'tingkat' => $g === null ? 'belum_dinilai' : ($g == 0 ? 'terpenuhi' : ($g >= $S['gap_besar'] ? 'besar' : 'kecil')), 'rekomendasi' => $latih];
        }
        $hasil[$p['id']] = ['pegawai' => $p,
            'teknis' => ['indeks' => $bButuh ? round($bPenuh / $bButuh * 100) : null, 'gap' => $gapT, 'per_kategori' => $per, 'daftar' => $daftar],
            'mansoskul' => ['indeks' => $cacah ? round($jum / $cacah * 100) : null, 'gap' => $gapM, 'tanggal' => $a ? $a['tanggal'] : null, 'baris' => $baris, 'rekomendasi' => array_values($rekom)]];
    }
    return $hasil;
}
