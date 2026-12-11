-- Schema Database Smart River Monitor (EWS Banjir Kota Bandar Lampung)
-- Target: MySQL 8.0+ / MariaDB 10.4+

CREATE DATABASE IF NOT EXISTS smart_river
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE smart_river;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Wilayah tempat CCTV dipasang (target CRUD utama admin)
CREATE TABLE IF NOT EXISTS wilayah (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_wilayah VARCHAR(120) NOT NULL,
  jenis ENUM('DAS','Kelurahan','Pesisir','Ruas Jalan') NOT NULL DEFAULT 'DAS',
  kecamatan VARCHAR(100) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  status_siaga ENUM('Normal','Waspada','Siaga','Awas') NOT NULL DEFAULT 'Normal',
  deskripsi TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_wilayah_jenis (jenis),
  INDEX idx_wilayah_status (status_siaga)
) ENGINE=InnoDB;

-- Penempatan CCTV (referensi ke CCTV dari API Seribu Wajah atau input manual demo)
CREATE TABLE IF NOT EXISTS cctv (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wilayah_id INT UNSIGNED NOT NULL,
  external_id VARCHAR(100) NULL,
  nama_cctv VARCHAR(150) NOT NULL,
  kategori VARCHAR(50) DEFAULT 'sungai',
  stream_url TEXT NULL,
  stream_type ENUM('hls','mjpeg','iframe','snapshot') DEFAULT 'iframe',
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cctv_wilayah (wilayah_id),
  INDEX idx_cctv_active (is_active),
  CONSTRAINT fk_cctv_wilayah FOREIGN KEY (wilayah_id)
    REFERENCES wilayah(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Laporan warga terkait genangan atau sampah liar
CREATE TABLE IF NOT EXISTS laporan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  wilayah_id INT UNSIGNED NULL,
  jenis ENUM('genangan','sampah') NOT NULL,
  deskripsi TEXT NOT NULL,
  foto VARCHAR(255) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  status ENUM('Baru','Diverifikasi','Ditangani','Ditolak') NOT NULL DEFAULT 'Baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_laporan_status (status),
  INDEX idx_laporan_created (created_at),
  CONSTRAINT fk_laporan_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_laporan_wilayah FOREIGN KEY (wilayah_id)
    REFERENCES wilayah(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Log perubahan status siaga (jejak audit Human-in-the-Loop)
CREATE TABLE IF NOT EXISTS log_status_siaga (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  wilayah_id INT UNSIGNED NOT NULL,
  status_lama VARCHAR(20) NULL,
  status_baru VARCHAR(20) NOT NULL,
  diubah_oleh INT UNSIGNED NOT NULL,
  catatan VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_wilayah (wilayah_id),
  INDEX idx_log_created (created_at),
  CONSTRAINT fk_log_wilayah FOREIGN KEY (wilayah_id)
    REFERENCES wilayah(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_log_user FOREIGN KEY (diubah_oleh)
    REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;
