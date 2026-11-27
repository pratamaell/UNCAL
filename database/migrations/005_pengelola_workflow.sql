ALTER TABLE tempat_wisata ADD COLUMN IF NOT EXISTS jam_operasional TEXT;
ALTER TABLE umkm ADD COLUMN IF NOT EXISTS jam_operasional TEXT;

ALTER TABLE klaim_listing ADD COLUMN IF NOT EXISTS nama_pengelola VARCHAR(160);
ALTER TABLE klaim_listing ADD COLUMN IF NOT EXISTS telepon_aktif VARCHAR(30);

ALTER TABLE listing_view ADD COLUMN IF NOT EXISTS sumber VARCHAR(24) NOT NULL DEFAULT 'langsung';
ALTER TABLE listing_interaksi DROP CONSTRAINT IF EXISTS listing_interaksi_tipe_check;
ALTER TABLE listing_interaksi ADD CONSTRAINT listing_interaksi_tipe_check
    CHECK (tipe IN ('rute_dibuka','telepon','situs','bagikan'));

CREATE INDEX IF NOT EXISTS listing_view_stats_idx
    ON listing_view(jenis,target_id,viewed_at DESC);
CREATE INDEX IF NOT EXISTS listing_interaksi_stats_idx
    ON listing_interaksi(jenis,target_id,tipe,created_at DESC);
CREATE INDEX IF NOT EXISTS klaim_listing_user_idx
    ON klaim_listing(user_id,created_at DESC);
