-- Skema awal UNCAL, mengikuti DPPL 2.2 (Tabel 2.1–2.13).
-- Tambahan dari SRS v1.0 ditandai [SRS]: fasilitas, status halal, tempat ibadah (FR-04),
-- edukasi (FR-05), log keramaian (FR-06, BR-05), penilaian ekowisata (FR-10, BR-01), foto ulasan (FR-08).
-- Tabel "user" bernama "users" karena "user" adalah kata kunci PostgreSQL.

CREATE TABLE users (
    id_user           BIGSERIAL PRIMARY KEY,
    nama              VARCHAR(100) NOT NULL,
    email             VARCHAR(100) NOT NULL UNIQUE,
    password          VARCHAR(255) NOT NULL,
    no_hp             VARCHAR(20),
    role              VARCHAR(20)  NOT NULL CHECK (role IN ('wisatawan', 'pengelola', 'admin')),
    email_verified_at TIMESTAMPTZ,
    created_at        TIMESTAMPTZ  NOT NULL DEFAULT now()
);

-- DPPL Tabel 2.2. id_user menghubungkan profil admin ke akun login.
CREATE TABLE admin (
    id_admin BIGSERIAL PRIMARY KEY,
    id_user  BIGINT NOT NULL UNIQUE REFERENCES users (id_user) ON DELETE CASCADE,
    nama     VARCHAR(100) NOT NULL,
    email    VARCHAR(100) NOT NULL
);

CREATE TABLE kategori (
    id_kategori   BIGSERIAL PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE tempat_wisata (
    id_wisata         BIGSERIAL PRIMARY KEY,
    id_kategori       BIGINT NOT NULL REFERENCES kategori (id_kategori),
    id_pengelola      BIGINT REFERENCES users (id_user) ON DELETE SET NULL,
    id_admin          BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    nama              VARCHAR(150) NOT NULL,
    deskripsi         TEXT,
    alamat            VARCHAR(255) NOT NULL,
    kecamatan         VARCHAR(50)  NOT NULL,
    latitude          DECIMAL(10, 7) NOT NULL CHECK (latitude BETWEEN -90 AND 90),
    longitude         DECIMAL(10, 7) NOT NULL CHECK (longitude BETWEEN -180 AND 180),
    jam_operasional   VARCHAR(100),
    harga_tiket       INT CHECK (harga_tiket >= 0),
    status_verifikasi BOOLEAN NOT NULL DEFAULT FALSE,
    fasilitas         TEXT,                                   -- [SRS] FR-04
    status_halal      VARCHAR(30),                            -- [SRS] FR-04
    tempat_ibadah     VARCHAR(150),                           -- [SRS] FR-04
    edukasi           TEXT,                                   -- [SRS] FR-05
    label_ekowisata   BOOLEAN NOT NULL DEFAULT FALSE          -- [SRS] FR-10, BR-01
);

CREATE TABLE umkm (
    id_umkm           BIGSERIAL PRIMARY KEY,
    id_kategori       BIGINT NOT NULL REFERENCES kategori (id_kategori),
    id_pengelola      BIGINT REFERENCES users (id_user) ON DELETE SET NULL,
    id_admin          BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    id_wisata         BIGINT REFERENCES tempat_wisata (id_wisata) ON DELETE SET NULL, -- [SRS] FR-07 UMKM sekitar destinasi
    nama_usaha        VARCHAR(150) NOT NULL,
    deskripsi         TEXT,
    alamat            VARCHAR(255) NOT NULL,
    kecamatan         VARCHAR(50)  NOT NULL,
    latitude          DECIMAL(10, 7) NOT NULL CHECK (latitude BETWEEN -90 AND 90),
    longitude         DECIMAL(10, 7) NOT NULL CHECK (longitude BETWEEN -180 AND 180),
    jam_operasional   VARCHAR(100),
    rentang_harga     VARCHAR(50),
    kontak            VARCHAR(20),
    status_verifikasi BOOLEAN NOT NULL DEFAULT FALSE,
    fasilitas         TEXT,                                   -- [SRS] FR-04
    status_halal      VARCHAR(30),                            -- [SRS] FR-04
    tempat_ibadah     VARCHAR(150)                            -- [SRS] FR-04
);

CREATE TABLE foto_listing (
    id_foto       BIGSERIAL PRIMARY KEY,
    jenis_listing VARCHAR(10)  NOT NULL CHECK (jenis_listing IN ('wisata', 'umkm')),
    id_listing    BIGINT       NOT NULL,
    path_foto     VARCHAR(255) NOT NULL
);
CREATE INDEX foto_listing_listing_idx ON foto_listing (jenis_listing, id_listing);

CREATE TABLE ulasan (
    id_ulasan  BIGSERIAL PRIMARY KEY,
    id_user    BIGINT NOT NULL REFERENCES users (id_user) ON DELETE CASCADE,
    id_wisata  BIGINT REFERENCES tempat_wisata (id_wisata) ON DELETE CASCADE,
    id_umkm    BIGINT REFERENCES umkm (id_umkm) ON DELETE CASCADE,
    rating     SMALLINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    komentar   TEXT NOT NULL CHECK (char_length(komentar) BETWEEN 10 AND 500),
    path_foto  VARCHAR(255),                                  -- [SRS] FR-08 foto opsional
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CHECK ((id_wisata IS NULL) <> (id_umkm IS NULL))
);
CREATE UNIQUE INDEX ulasan_satu_per_wisata ON ulasan (id_user, id_wisata) WHERE id_wisata IS NOT NULL;
CREATE UNIQUE INDEX ulasan_satu_per_umkm ON ulasan (id_user, id_umkm) WHERE id_umkm IS NOT NULL;

CREATE TABLE favorit (
    id_favorit     BIGSERIAL PRIMARY KEY,
    id_user        BIGINT NOT NULL REFERENCES users (id_user) ON DELETE CASCADE,
    id_wisata      BIGINT REFERENCES tempat_wisata (id_wisata) ON DELETE CASCADE,
    id_umkm        BIGINT REFERENCES umkm (id_umkm) ON DELETE CASCADE,
    tanggal_simpan DATE NOT NULL DEFAULT CURRENT_DATE,
    CHECK ((id_wisata IS NULL) <> (id_umkm IS NULL))
);
CREATE UNIQUE INDEX favorit_wisata_unik ON favorit (id_user, id_wisata) WHERE id_wisata IS NOT NULL;
CREATE UNIQUE INDEX favorit_umkm_unik ON favorit (id_user, id_umkm) WHERE id_umkm IS NOT NULL;

CREATE TABLE preferensi_user (
    id_preferensi  BIGSERIAL PRIMARY KEY,
    id_user        BIGINT NOT NULL UNIQUE REFERENCES users (id_user) ON DELETE CASCADE,
    kategori_minat VARCHAR(255),
    budget_min     INT,
    budget_max     INT,
    kecamatan_pref VARCHAR(100)
);

CREATE TABLE klaim_listing (
    id_klaim       BIGSERIAL PRIMARY KEY,
    id_user        BIGINT NOT NULL REFERENCES users (id_user) ON DELETE CASCADE,
    jenis_listing  VARCHAR(10)  NOT NULL CHECK (jenis_listing IN ('wisata', 'umkm')),
    id_listing     BIGINT       NOT NULL,
    foto_bukti     VARCHAR(255) NOT NULL,
    nama_pengelola VARCHAR(100) NOT NULL,
    no_hp          VARCHAR(20)  NOT NULL,
    status         VARCHAR(20)  NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    catatan_admin  TEXT,
    id_admin       BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    created_at     TIMESTAMPTZ  NOT NULL DEFAULT now(),
    CHECK (status <> 'rejected' OR coalesce(trim(catatan_admin), '') <> '')
);

CREATE TABLE perubahan_listing (
    id_perubahan   BIGSERIAL PRIMARY KEY,
    id_user        BIGINT NOT NULL REFERENCES users (id_user) ON DELETE CASCADE,
    jenis_listing  VARCHAR(10) NOT NULL CHECK (jenis_listing IN ('wisata', 'umkm')),
    id_listing     BIGINT      NOT NULL,
    data_perubahan JSONB       NOT NULL,
    status         VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    catatan_admin  TEXT,
    id_admin       BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE statistik_listing (
    id_statistik   BIGSERIAL PRIMARY KEY,
    jenis_listing  VARCHAR(10)  NOT NULL CHECK (jenis_listing IN ('wisata', 'umkm')),
    id_listing     BIGINT       NOT NULL,
    jumlah_view    INT          NOT NULL DEFAULT 0,
    jumlah_favorit INT          NOT NULL DEFAULT 0,
    rata_rating    DECIMAL(3, 2) NOT NULL DEFAULT 0,
    jumlah_ulasan  INT          NOT NULL DEFAULT 0,
    UNIQUE (jenis_listing, id_listing)
);

CREATE TABLE keyword_blocklist (
    id_keyword BIGSERIAL PRIMARY KEY,
    kata       VARCHAR(100) NOT NULL UNIQUE,
    id_admin   BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- [SRS] FR-06, BR-05: riwayat status keramaian destinasi.
CREATE TABLE log_keramaian (
    id_log     BIGSERIAL PRIMARY KEY,
    id_wisata  BIGINT NOT NULL REFERENCES tempat_wisata (id_wisata) ON DELETE CASCADE,
    status     VARCHAR(10) NOT NULL CHECK (status IN ('sepi', 'normal', 'padat')),
    id_user    BIGINT REFERENCES users (id_user) ON DELETE SET NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX log_keramaian_terbaru ON log_keramaian (id_wisata, created_at DESC);

-- [SRS] FR-10, BR-01: checklist 5 kriteria ekowisata.
CREATE TABLE penilaian_ekowisata (
    id_penilaian       BIGSERIAL PRIMARY KEY,
    id_wisata          BIGINT NOT NULL UNIQUE REFERENCES tempat_wisata (id_wisata) ON DELETE CASCADE,
    alam_terjaga       BOOLEAN NOT NULL DEFAULT FALSE,
    kontribusi_konservasi BOOLEAN NOT NULL DEFAULT FALSE,
    manfaat_warga      BOOLEAN NOT NULL DEFAULT FALSE,
    edukasi            BOOLEAN NOT NULL DEFAULT FALSE,
    sesuai_daya_dukung BOOLEAN NOT NULL DEFAULT FALSE,
    id_admin           BIGINT REFERENCES admin (id_admin) ON DELETE SET NULL,
    updated_at         TIMESTAMPTZ NOT NULL DEFAULT now()
);
