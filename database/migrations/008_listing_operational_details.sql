ALTER TABLE tempat_wisata
    ADD COLUMN IF NOT EXISTS jam_operasional_detail JSONB NOT NULL DEFAULT '{}'::jsonb,
    ADD COLUMN IF NOT EXISTS fasilitas TEXT[] NOT NULL DEFAULT '{}'::text[],
    ADD COLUMN IF NOT EXISTS ramah_muslim BOOLEAN NOT NULL DEFAULT false;

ALTER TABLE umkm
    ADD COLUMN IF NOT EXISTS jam_operasional_detail JSONB NOT NULL DEFAULT '{}'::jsonb,
    ADD COLUMN IF NOT EXISTS fasilitas TEXT[] NOT NULL DEFAULT '{}'::text[],
    ADD COLUMN IF NOT EXISTS ramah_muslim BOOLEAN NOT NULL DEFAULT false;
