-- Existing deployments: restore contest columns expected by legacy contest
-- checks, problem statistics and judge result updates. Fresh installations get
-- these columns from schema.sql; rebuilding or restarting the db container
-- never upgrades an existing volume.
--
-- Additive only, no contest data is rewritten, and reapplying is safe. The
-- defaults keep current contests out of the old contest_type & 16 exclusion.
ALTER TABLE `contest`
  ADD COLUMN IF NOT EXISTS `contest_type` smallint(5) unsigned NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `subnet` varchar(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS `user_id` varchar(48) NOT NULL DEFAULT 'admin';
