CREATE TABLE IF NOT EXISTS admin_activity_log (
    id_log BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    admin_id INT NOT NULL REFERENCES admin(id_admin) ON DELETE RESTRICT,
    aksi VARCHAR(40) NOT NULL,
    target_jenis VARCHAR(30) NOT NULL,
    target_id BIGINT NOT NULL,
    target_nama VARCHAR(200) NOT NULL,
    keputusan VARCHAR(30) NOT NULL,
    alasan TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT admin_activity_reason_for_rejection CHECK (
        keputusan NOT IN ('ditolak','rejected','hide','dismiss') OR length(trim(COALESCE(alasan,''))) >= 5
    )
);

CREATE INDEX IF NOT EXISTS admin_activity_log_created_idx ON admin_activity_log(created_at DESC);
CREATE INDEX IF NOT EXISTS admin_activity_log_target_idx ON admin_activity_log(target_jenis,target_id,created_at DESC);
