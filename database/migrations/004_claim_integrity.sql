CREATE UNIQUE INDEX IF NOT EXISTS uq_claim_pending_user_target ON klaim_listing(user_id,jenis,target_id) WHERE status='pending';
