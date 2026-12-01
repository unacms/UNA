-- UNA-Migration-Min-System-Version: 15.0.0-RC4
-- Tasks: what a task waits for (bx_tasks_dependencies) and its named values (bx_tasks_task_meta),
-- as install.sql has them.
CREATE TABLE IF NOT EXISTS `bx_tasks_dependencies` (
  `task_id` int(11) NOT NULL,
  `depends_on` int(11) NOT NULL,
  `added` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`task_id`,`depends_on`),
  KEY `depends_on` (`depends_on`)
);

CREATE TABLE IF NOT EXISTS `bx_tasks_task_meta` (
  `task_id` int(11) NOT NULL,
  `name` varchar(64) NOT NULL,
  `value` varchar(255) NOT NULL DEFAULT '',
  `changed` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`task_id`,`name`),
  KEY `name_value` (`name`,`value`(100))
);
