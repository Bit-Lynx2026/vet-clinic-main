-- VETCARE appointment capacity integrity (safe preflight; run after reviewing any duplicates).
-- One active appointment per clinic slot and one active appointment per pet/day.
DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM appointments WHERE status <> 'Cancelled' GROUP BY appointment_date, appointment_time HAVING COUNT(*) > 1) THEN
    RAISE EXCEPTION 'Cannot add appointment slot constraint: active duplicate date/time slots exist. Resolve duplicates first.';
  END IF;
  IF EXISTS (SELECT 1 FROM appointments WHERE status IN ('Pending','Confirmed','In Progress') GROUP BY pet_id, appointment_date HAVING COUNT(*) > 1) THEN
    RAISE EXCEPTION 'Cannot add pet/day constraint: active pets have multiple appointments on the same date. Resolve duplicates first.';
  END IF;
END $$;
CREATE UNIQUE INDEX IF NOT EXISTS appointments_active_slot_unique
  ON appointments (appointment_date, appointment_time) WHERE status <> 'Cancelled';
CREATE UNIQUE INDEX IF NOT EXISTS appointments_active_pet_day_unique
  ON appointments (pet_id, appointment_date) WHERE status IN ('Pending','Confirmed','In Progress');

ALTER TABLE photo_cleanup_queue ADD COLUMN IF NOT EXISTS status TEXT NOT NULL DEFAULT 'pending'
  CHECK (status IN ('pending','dead_letter'));
UPDATE photo_cleanup_queue SET status='dead_letter' WHERE attempts >= 8;
CREATE INDEX IF NOT EXISTS photo_cleanup_queue_pending_idx
  ON photo_cleanup_queue (updated_at, created_at) WHERE status='pending' AND attempts < 8;
