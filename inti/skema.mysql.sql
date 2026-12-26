CREATE TABLE fungsi_penempatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(190) NOT NULL UNIQUE,
  aktif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE jabatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(190) NOT NULL UNIQUE,
  nama VARCHAR(190) NOT NULL,
  jenjang VARCHAR(190),
  aktif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pelatihan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(190) NOT NULL UNIQUE,
  nama VARCHAR(190) NOT NULL,
  jenis VARCHAR(30) NOT NULL CHECK (jenis IN ('teknis', 'mansoskul')),
  jam_pelatihan INT,
  masa_berlaku_bulan INT,
  aktif TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kompetensi_mansoskul (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(190) NOT NULL UNIQUE,
  kelompok VARCHAR(30) NOT NULL CHECK (kelompok IN ('manajerial', 'sosial_kultural')),
  urutan INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengaturan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kunci VARCHAR(190) NOT NULL UNIQUE,
  nilai TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pegawai (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nip VARCHAR(190) NOT NULL UNIQUE,
  nama VARCHAR(190) NOT NULL,
  email VARCHAR(190),
  jabatan_id INT NOT NULL,
  fungsi_id INT NOT NULL,
  aktif TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (jabatan_id) REFERENCES jabatan(id),
  FOREIGN KEY (fungsi_id) REFERENCES fungsi_penempatan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id INT UNIQUE,
  username VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(190) NOT NULL,
  peran VARCHAR(30) NOT NULL CHECK (peran IN ('admin', 'pegawai')),
  wajib_ganti_sandi TINYINT NOT NULL DEFAULT 1,
  aktif TINYINT NOT NULL DEFAULT 1,
  gagal_login INT NOT NULL DEFAULT 0,
  dikunci_sampai DATETIME,
  login_terakhir DATETIME,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kebutuhan_pelatihan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jabatan_id INT NOT NULL,
  pelatihan_id INT NOT NULL,
  kategori VARCHAR(30) NOT NULL CHECK (kategori IN ('mutlak', 'penting', 'perlu')),
  UNIQUE (jabatan_id, pelatihan_id),
  FOREIGN KEY (jabatan_id) REFERENCES jabatan(id),
  FOREIGN KEY (pelatihan_id) REFERENCES pelatihan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE standar_mansoskul (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jabatan_id INT NOT NULL,
  kompetensi_id INT NOT NULL,
  nilai_standar DECIMAL(5,2) NOT NULL,
  UNIQUE (jabatan_id, kompetensi_id),
  FOREIGN KEY (jabatan_id) REFERENCES jabatan(id),
  FOREIGN KEY (kompetensi_id) REFERENCES kompetensi_mansoskul(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rekomendasi_mansoskul (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kompetensi_id INT NOT NULL,
  pelatihan_id INT NOT NULL,
  gap_minimal DECIMAL(5,2) NOT NULL,
  prioritas INT NOT NULL,
  UNIQUE (kompetensi_id, pelatihan_id),
  FOREIGN KEY (kompetensi_id) REFERENCES kompetensi_mansoskul(id),
  FOREIGN KEY (pelatihan_id) REFERENCES pelatihan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE riwayat_pelatihan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id INT NOT NULL,
  pelatihan_id INT,
  nama_usulan VARCHAR(190),
  penyelenggara VARCHAR(190),
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  jam_pelatihan INT,
  nomor_sertifikat VARCHAR(190),
  berkas_sertifikat VARCHAR(190),
  sumber VARCHAR(30) NOT NULL CHECK (sumber IN ('admin', 'pegawai', 'impor')),
  status VARCHAR(30) NOT NULL CHECK (status IN ('menunggu', 'disetujui', 'ditolak')),
  catatan_admin TEXT,
  diverifikasi_oleh INT,
  diverifikasi_pada DATETIME,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
  FOREIGN KEY (pelatihan_id) REFERENCES pelatihan(id),
  FOREIGN KEY (diverifikasi_oleh) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE asesmen (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id INT NOT NULL,
  tanggal DATE NOT NULL,
  penyelenggara VARCHAR(190),
  berkas_laporan VARCHAR(190),
  UNIQUE (pegawai_id, tanggal),
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE nilai_mansoskul (
  id INT AUTO_INCREMENT PRIMARY KEY,
  asesmen_id INT NOT NULL,
  kompetensi_id INT NOT NULL,
  nilai DECIMAL(5,2) NOT NULL,
  UNIQUE (asesmen_id, kompetensi_id),
  FOREIGN KEY (asesmen_id) REFERENCES asesmen(id) ON DELETE CASCADE,
  FOREIGN KEY (kompetensi_id) REFERENCES kompetensi_mansoskul(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE impor_data (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT NOT NULL,
  jenis VARCHAR(30) NOT NULL CHECK (jenis IN ('jabatan', 'fungsi_penempatan', 'pelatihan', 'kebutuhan_pelatihan', 'pegawai', 'riwayat_pelatihan', 'standar_mansoskul', 'nilai_mansoskul')),
  nama_berkas VARCHAR(190) NOT NULL,
  baris_berhasil INT NOT NULL,
  baris_gagal INT NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE log_aktivitas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT NOT NULL,
  aksi VARCHAR(190) NOT NULL,
  tabel VARCHAR(190) NOT NULL,
  data_id INT NOT NULL,
  perubahan TEXT,
  dibuat_pada DATETIME NOT NULL,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
