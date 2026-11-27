-- Skema UNCAL mengikuti ERD pada uncal_database_postgres.sql.
-- Seed contoh disimpan terpisah agar migrasi struktur tetap aman dan dapat diulang.
CREATE TYPE role_user AS ENUM ('wisatawan', 'pengelola', 'admin');
CREATE TYPE status_verifikasi AS ENUM ('pending', 'terverifikasi', 'ditolak');

CREATE TABLE admin (
    id_admin INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255)
);

CREATE TABLE users (
    id_user INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    role role_user NOT NULL DEFAULT 'wisatawan',
    email VARCHAR(150) UNIQUE,
    password_hash VARCHAR(255),
    email_verified_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE kategori (
    id_kategori INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE tempat_wisata (
    id_wisata INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    harga_tiket NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (harga_tiket >= 0),
    status_verifikasi status_verifikasi NOT NULL DEFAULT 'pending',
    id_kategori INT NOT NULL,
    id_admin INT NULL,
    CONSTRAINT fk_wisata_kategori FOREIGN KEY (id_kategori)
        REFERENCES kategori(id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_wisata_admin FOREIGN KEY (id_admin)
        REFERENCES admin(id_admin) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE umkm (
    id_umkm INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_usaha VARCHAR(150) NOT NULL,
    kontak VARCHAR(30) NOT NULL,
    status_verifikasi status_verifikasi NOT NULL DEFAULT 'pending',
    id_kategori INT NOT NULL,
    id_admin INT NULL,
    CONSTRAINT fk_umkm_kategori FOREIGN KEY (id_kategori)
        REFERENCES kategori(id_kategori) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_umkm_admin FOREIGN KEY (id_admin)
        REFERENCES admin(id_admin) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE ulasan (
    id_ulasan INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    rating SMALLINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    komentar TEXT NULL,
    id_user INT NOT NULL,
    id_wisata INT NULL,
    id_umkm INT NULL,
    CONSTRAINT chk_ulasan_target CHECK ((id_wisata IS NULL) <> (id_umkm IS NULL)),
    CONSTRAINT fk_ulasan_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_wisata FOREIGN KEY (id_wisata)
        REFERENCES tempat_wisata(id_wisata) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ulasan_umkm FOREIGN KEY (id_umkm)
        REFERENCES umkm(id_umkm) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_ulasan_user_wisata UNIQUE (id_user, id_wisata),
    CONSTRAINT uq_ulasan_user_umkm UNIQUE (id_user, id_umkm)
);

CREATE TABLE favorit (
    id_favorit INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    tanggal_simpan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_user INT NOT NULL,
    id_wisata INT NULL,
    id_umkm INT NULL,
    CONSTRAINT chk_favorit_target CHECK ((id_wisata IS NULL) <> (id_umkm IS NULL)),
    CONSTRAINT fk_favorit_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_favorit_wisata FOREIGN KEY (id_wisata)
        REFERENCES tempat_wisata(id_wisata) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_favorit_umkm FOREIGN KEY (id_umkm)
        REFERENCES umkm(id_umkm) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_favorit_user_wisata UNIQUE (id_user, id_wisata),
    CONSTRAINT uq_favorit_user_umkm UNIQUE (id_user, id_umkm)
);

CREATE INDEX idx_wisata_kategori ON tempat_wisata(id_kategori);
CREATE INDEX idx_umkm_kategori ON umkm(id_kategori);
CREATE INDEX idx_wisata_nama ON tempat_wisata(nama);
CREATE INDEX idx_umkm_nama ON umkm(nama_usaha);
