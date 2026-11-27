-- Widen existing submission tables to match contest_problem.num.
-- Run in a dedicated connection after backing up the existing database.
SET SESSION lock_wait_timeout = 5;
SET @oj_contest_num_ddl = (
    SELECT IF(COUNT(*) = 1,
        'ALTER TABLE `solution` MODIFY COLUMN `num` INT NOT NULL DEFAULT -1, ALGORITHM=COPY, LOCK=SHARED',
        'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'solution'
      AND COLUMN_NAME = 'num'
      AND DATA_TYPE IN ('tinyint', 'smallint', 'mediumint')
);
PREPARE oj_contest_num_stmt FROM @oj_contest_num_ddl;
EXECUTE oj_contest_num_stmt;
DEALLOCATE PREPARE oj_contest_num_stmt;
