-- One-time repair for the three active owner demo accounts whose stored
-- password hashes did not match the documented demo password.
-- Apply this in the Supabase SQL Editor (project lrfyucdegkpgwglkrhuf).
-- This changes only these named demo users; it does not touch real accounts.
UPDATE public.users
SET password_hash = '$2y$12$g4ypom5Bkxik2cl7KGmL9uAlylcmzi9LLfhFp8/E5AU/L/B4oOIge'
WHERE lower(username) IN ('demoowner', 'alexdemo', 'jamiedemo')
  AND role = 'Pet Owner'
  AND status = 'Active';
