// Pasang tema sebelum halaman digambar, supaya tidak berkedip
(function () { var t = ''; try { t = localStorage.tema || ''; } catch (e) {} document.documentElement.dataset.mode = t || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light'); })();
