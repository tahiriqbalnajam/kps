-- =====================================================================
-- Add permissions for every web menu + grant them to the admin role.
--
-- Safe to run multiple times (idempotent).
-- Run against EACH tenant DB, e.g.:
--   mysql -u root -p subidlschoolnew < database/sql/add_all_menu_permissions.sql
--
-- Loop over every tenant listed in the super DB (adjust credentials):
--   for db in $(mysql -N -B -u root -p -e \
--       "SELECT \`db\` FROM idlschoolnew.databases WHERE is_active = 1"); do
--     echo "== $db =="
--     mysql -u root -p "$db" < database/sql/add_all_menu_permissions.sql
--   done
--
-- After running on all tenants, clear the Spatie permission cache once
-- on the app server so the new rows are picked up immediately:
--   php artisan permission:cache-reset
-- =====================================================================

-- 1) Insert any missing permission rows (guard: api).
--    The tenant `permissions` table has no unique key on (name, guard_name),
--    so this uses NOT EXISTS instead of INSERT IGNORE to stay idempotent.
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT `v`.`name`, 'api', NOW(), NOW()
FROM (
              SELECT 'view menu ai'            AS `name`
    UNION ALL SELECT 'view menu students'
    UNION ALL SELECT 'view menu parents'
    UNION ALL SELECT 'view menu teachers'
    UNION ALL SELECT 'view menu classes'
    UNION ALL SELECT 'view menu attendance'
    UNION ALL SELECT 'view menu finance'
    UNION ALL SELECT 'view menu fee'
    UNION ALL SELECT 'view menu accounting'
    UNION ALL SELECT 'view menu accounts'
    UNION ALL SELECT 'view menu exam'
    UNION ALL SELECT 'view menu communication'
    UNION ALL SELECT 'view menu diary'
    UNION ALL SELECT 'view menu timetable'
    UNION ALL SELECT 'view menu administrator'
    UNION ALL SELECT 'view menu charts'
    UNION ALL SELECT 'view menu permission'
    UNION ALL SELECT 'manage students'
    UNION ALL SELECT 'use ai agent'
    UNION ALL SELECT 'manage user'
    UNION ALL SELECT 'manage permission'
    UNION ALL SELECT 'manage article'
) AS `v`
WHERE NOT EXISTS (
    SELECT 1
    FROM `permissions` `p`
    WHERE `p`.`name` = `v`.`name`
      AND `p`.`guard_name` = 'api'
);

-- 2) Grant every permission to the admin role so all menus are visible.
INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT `p`.`id`, `r`.`id`
FROM `permissions` `p`
JOIN `roles` `r`
  ON `r`.`name` = 'admin'
 AND `r`.`guard_name` = 'api'
WHERE NOT EXISTS (
    SELECT 1
    FROM `role_has_permissions` `rhp`
    WHERE `rhp`.`permission_id` = `p`.`id`
      AND `rhp`.`role_id` = `r`.`id`
);

-- 3) Report the result.
SELECT `r`.`name` AS `role`, COUNT(*) AS `permission_count`
FROM `role_has_permissions` `rhp`
JOIN `roles` `r` ON `r`.`id` = `rhp`.`role_id`
GROUP BY `r`.`id`, `r`.`name`
ORDER BY `r`.`name`;
