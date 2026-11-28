-- School subscriptions (CENTRAL DB ONLY).
-- Run ONCE against the central/super database `idlschoolnew`, NOT against tenant DBs.
-- Do not paste this into the /super "Run SQL" box: that box runs on every tenant DB.
--
--   mysql -u <user> -p idlschoolnew < database/sql/central_add_school_subscriptions.sql
--
-- Rules (see app/Support/SchoolSubscription.php):
--   subscription_ends_at NULL       -> no expiry, school always has access
--   today <= ends_at                -> active
--   ends_at < today <= ends_at+grace -> grace period: access allowed, warning banner shown
--   today > ends_at + grace_days    -> expired: web shows an "expired" page, API returns HTTP 402 JSON
--
-- Default on deploy: existing schools get NULL (no expiry) so nobody is locked out;
-- set their dates from /super. New rows inserted later get a 30-day trial automatically
-- via the column default (needs MySQL 8.0.13+).

ALTER TABLE `databases`
  ADD COLUMN `plan` VARCHAR(50) NULL AFTER `password`,
  ADD COLUMN `subscription_starts_at` DATE NULL DEFAULT (CURRENT_DATE) AFTER `plan`,
  ADD COLUMN `subscription_ends_at` DATE NULL DEFAULT (CURRENT_DATE + INTERVAL 30 DAY) AFTER `subscription_starts_at`,
  ADD COLUMN `grace_days` SMALLINT UNSIGNED NOT NULL DEFAULT 7 AFTER `subscription_ends_at`,
  ADD COLUMN `subscription_notes` VARCHAR(255) NULL AFTER `grace_days`;

-- ADD COLUMN fills existing rows with the defaults above; reset them to "no expiry".
UPDATE `databases` SET `subscription_starts_at` = NULL, `subscription_ends_at` = NULL;
