<?php
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kompetensi SDM</title>
<script src="aset/awal.js"></script>
<link rel="stylesheet" href="aset/gaya.css?v=<?= filemtime(__DIR__ . '/aset/gaya.css') ?>"></head><body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="i-matahari" viewBox="0 0 20 20"><circle cx="10" cy="10" r="3.500"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.300 4.300l1.400 1.400M14.300 14.300l1.400 1.400M15.700 4.300l-1.400 1.400M5.700 14.300l-1.400 1.400"/></symbol>
<symbol id="i-bulan" viewBox="0 0 20 20"><path d="M16.500 12A7 7 0 018 3.500a7 7 0 108.500 8.500z"/></symbol>
<symbol id="i-cari" viewBox="0 0 20 20"><circle cx="9" cy="9" r="5.500"/><path d="M13 13l4 4"/></symbol>
<symbol id="i-kembali" viewBox="0 0 20 20"><path d="M12 4l-6 6 6 6"/></symbol></svg>
<div class="app polos"><aside><div class="merek"><div><h1 id="nama">Kompetensi SDM</h1><small id="peran"></small></div></div><nav id="nav" aria-label="Menu"></nav><div class="kaki"><button type="button" class="t" id="keluar" title="Keluar">Keluar</button></div></aside>
<div class="isi"><div class="atas"><h2 id="judulAtas"></h2><form id="cariA" role="search" hidden><svg class="i" aria-hidden="true"><use href="#i-cari"/></svg><input id="cariG" type="search" placeholder="Cari pegawai" aria-label="Cari pegawai, nama atau NIP" autocomplete="off"><kbd>/</kbd></form><button type="button" class="bt1" id="tema" aria-label="Ganti tema"><svg class="i"><use id="temaIkon" href="#i-bulan"/></svg></button></div><main id="utama" tabindex="-1"></main></div></div>
<aside id="lihat" aria-label="Ringkasan gap pegawai"></aside>
<dialog id="dlg" aria-labelledby="dlgJudul"></dialog><div id="toast" role="status" hidden></div>
<script src="aset/app.js?v=<?= filemtime(__DIR__ . '/aset/app.js') ?>"></script></body></html>
