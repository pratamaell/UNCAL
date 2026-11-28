ALTER TABLE tempat_wisata ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;
ALTER TABLE umkm ADD COLUMN IF NOT EXISTS archived_at TIMESTAMPTZ;

CREATE INDEX IF NOT EXISTS tempat_wisata_archived_idx ON tempat_wisata(archived_at);
CREATE INDEX IF NOT EXISTS umkm_archived_idx ON umkm(archived_at);
