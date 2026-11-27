CREATE TABLE IF NOT EXISTS laporan_listing (
    id_laporan BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    jenis VARCHAR(10) NOT NULL CHECK (jenis IN ('wisata','umkm')),
    target_id INT NOT NULL,
    pelapor_id INT NOT NULL REFERENCES users(id_user) ON DELETE CASCADE,
    kategori VARCHAR(30) NOT NULL CHECK (kategori IN ('alamat','jam_operasional','harga','kontak','foto','lainnya')),
    keterangan VARCHAR(1000) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'baru' CHECK (status IN ('baru','diteruskan','ditolak')),
    admin_id INT NULL REFERENCES admin(id_admin) ON DELETE SET NULL,
    alasan_admin VARCHAR(500) NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    reviewed_at TIMESTAMPTZ NULL
);

CREATE INDEX IF NOT EXISTS idx_laporan_listing_status_created
    ON laporan_listing(status,created_at);
CREATE UNIQUE INDEX IF NOT EXISTS uq_laporan_listing_pending_by_reporter
    ON laporan_listing(jenis,target_id,pelapor_id,kategori)
    WHERE status='baru';
