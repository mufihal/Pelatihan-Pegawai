<?php
// Dipakai oleh Mulai.bat (server bawaan PHP). Hanya berkas berikut yang boleh dibuka dari browser.
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($p === '/' || $p === '/index.php') { require __DIR__ . '/index.php'; return true; }
if ($p === '/api.php') { require __DIR__ . '/api.php'; return true; }
if (preg_match('#^/aset/[\w-]+(\.[\w-]+)*\.(js|css|woff2)$#', (string)$p) && is_file(__DIR__ . $p)) return false;
http_response_code(404); echo 'Tidak ditemukan'; return true;
