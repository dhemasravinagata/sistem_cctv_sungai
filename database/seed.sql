-- Seed Data Smart River Monitor (Bandar Lampung)
-- Catatan:
--   Akun Admin : admin@demo.local / Admin#12345
--   Akun Warga : warga@demo.local / Warga#12345
-- Wajib ganti password pada lingkungan produksi/demo resmi.

USE smart_river;

INSERT INTO users (id, nama, email, password_hash, role, is_active) VALUES
  (1, 'Admin Command Center', 'admin@demo.local', '$2y$10$m00eQVLM0mMMWF7D26JM6O1ssFnGbl0DmTXzr.CIRbjcVZp3goFqW', 'admin', 1),
  (2, 'Warga Bandar Lampung', 'warga@demo.local', '$2y$10$UGJfCLyYfrM/rhyL36f4TepMcSS6NAIvGmPPtrcpQBiaUBuU0lSJC', 'user', 1)
ON DUPLICATE KEY UPDATE
  nama = VALUES(nama),
  password_hash = VALUES(password_hash),
  role = VALUES(role),
  is_active = VALUES(is_active);

INSERT INTO wilayah (id, nama_wilayah, jenis, kecamatan, latitude, longitude, status_siaga, deskripsi) VALUES
  (1, 'DAS Way Kuala', 'DAS', 'Teluk Betung Selatan', -5.4478000, 105.2635000, 'Waspada', 'Aliran hilir DAS Way Kuala yang kerap mengalami pendangkalan dan tumpukan sampah domestik.'),
  (2, 'DAS Way Lunik', 'DAS', 'Panjang', -5.4635000, 105.3182000, 'Siaga', 'Aliran DAS Way Lunik dekat kawasan industri dan pemukiman padat; rawan luapan saat hujan lebat.'),
  (3, 'DAS Way Simpur', 'DAS', 'Tanjung Karang Pusat', -5.4172000, 105.2584000, 'Normal', 'Segmen tengah DAS Way Simpur di pusat kota dengan pemantauan drainase perkotaan.'),
  (4, 'Pesisir Teluk Betung (Gudang Lelang)', 'Pesisir', 'Bumi Waras', -5.4562000, 105.2768000, 'Normal', 'Kawasan pesisir rawan banjir rob dan kiriman sampah muara.'),
  (5, 'Pesisir Karang Maritim', 'Pesisir', 'Panjang', -5.4754000, 105.3245000, 'Waspada', 'Titik pesisir selatan Bandar Lampung dengan risiko pasang naik bersamaan dengan debit sungai.'),
  (6, 'Jl. Raden Intan - Simpang Tugu Adipura', 'Ruas Jalan', 'Enggal', -5.4216000, 105.2589000, 'Normal', 'Titik genangan jalan utama pusat kota saat intensitas hujan tinggi.')
ON DUPLICATE KEY UPDATE
  nama_wilayah = VALUES(nama_wilayah),
  jenis = VALUES(jenis),
  kecamatan = VALUES(kecamatan),
  latitude = VALUES(latitude),
  longitude = VALUES(longitude),
  status_siaga = VALUES(status_siaga),
  deskripsi = VALUES(deskripsi);

INSERT INTO cctv (id, wilayah_id, external_id, nama_cctv, kategori, stream_url, stream_type, latitude, longitude, is_active) VALUES
  (1, 1, 'SW-DEMO-01', 'Kamera Jembatan Way Kuala (Demo)', 'sungai', 'assets/img/cctv-demo-1.svg', 'snapshot', -5.4481000, 105.2639000, 1),
  (2, 2, 'SW-DEMO-02', 'Kamera Hilir Way Lunik (Demo)', 'sungai', 'assets/img/cctv-demo-2.svg', 'snapshot', -5.4631000, 105.3179000, 1),
  (3, 3, 'SW-DEMO-03', 'Kamera Pintu Air Way Simpur (Demo)', 'sungai', 'assets/img/cctv-demo-3.svg', 'snapshot', -5.4175000, 105.2581000, 1),
  (4, 4, 'SW-DEMO-04', 'Kamera Muara Gudang Lelang (Demo)', 'pesisir', 'assets/img/cctv-demo-4.svg', 'snapshot', -5.4565000, 105.2770000, 1),
  (5, 6, 'SW-DEMO-05', 'Kamera Tugu Adipura (Seribu Wajah Demo)', 'lainnya', 'assets/img/cctv-demo-5.svg', 'snapshot', -5.4216000, 105.2589000, 1)
ON DUPLICATE KEY UPDATE
  wilayah_id = VALUES(wilayah_id),
  external_id = VALUES(external_id),
  nama_cctv = VALUES(nama_cctv),
  kategori = VALUES(kategori),
  stream_url = VALUES(stream_url),
  stream_type = VALUES(stream_type),
  latitude = VALUES(latitude),
  longitude = VALUES(longitude),
  is_active = VALUES(is_active);

INSERT INTO laporan (id, user_id, wilayah_id, jenis, deskripsi, foto, latitude, longitude, status) VALUES
  (1, 2, 1, 'sampah', 'Terlihat tumpukan sampah plastik dan ranting tersangkut di tiang jembatan Way Kuala.', NULL, -5.4480000, 105.2637000, 'Diverifikasi'),
  (2, 2, 2, 'genangan', 'Air mulai meluap setinggi mata kaki di gang dekat bantaran Way Lunik setelah hujan 1 jam.', NULL, -5.4638000, 105.3186000, 'Baru'),
  (3, 2, 3, 'sampah', 'Saluran drainase menuju Way Simpur tersumbat karung sampah di dekat pasar.', NULL, -5.4179000, 105.2588000, 'Ditangani')
ON DUPLICATE KEY UPDATE
  deskripsi = VALUES(deskripsi),
  status = VALUES(status);

INSERT INTO log_status_siaga (id, wilayah_id, status_lama, status_baru, diubah_oleh, catatan) VALUES
  (1, 1, 'Normal', 'Waspada', 1, 'Peningkatan debit air hasil pantauan simulasi dan laporan sampah di hilir.'),
  (2, 2, 'Waspada', 'Siaga', 1, 'Curah hujan tinggi di hulu dan genangan terpantau di bantaran Way Lunik.'),
  (3, 5, 'Normal', 'Waspada', 1, 'Antisipasi pasang air laut sore hari di kawasan Pesisir Panjang.')
ON DUPLICATE KEY UPDATE
  catatan = VALUES(catatan);
