<?php defined('BX_DOL') or die('hack attempt');
/*
 * UNA-Migration-Min-System-Version: 15.0.0-RC4
 * UNA-Migration-Scope: install
 *
 * Courses: the "Who can complete" field (Ticket #7155). The column is added here, because MySQL 5.7
 * has no `ADD COLUMN IF NOT EXISTS`; the helper adds it only when it is missing, so the migration
 * is safe to run twice.
 */

BxDolMigrationsHelper::addColumn('bx_courses_data', 'allow_pass_to', "varchar(16) NOT NULL DEFAULT 'p' AFTER `allow_post_to`");

/*
 * The posting privacy of a new course is the participants now, as in the install SQL. The courses
 * keep the value they have: a course that was open to everyone stays open to everyone.
 */
BxDolMigrationsHelper::sql("ALTER TABLE `bx_courses_data` MODIFY `allow_post_to` varchar(16) NOT NULL DEFAULT 'p'");
