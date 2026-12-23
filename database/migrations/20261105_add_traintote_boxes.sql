-- Run before deploying the TrainTote box feature. Safe to run again.
CREATE TABLE IF NOT EXISTS traintote_boxes (
    id INT NOT NULL AUTO_INCREMENT,
    railroad_id INT NOT NULL,
    box_label VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY traintote_boxes_railroad_label (railroad_id, box_label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @tt_box_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'equipment' AND COLUMN_NAME = 'traintote_box_id'),
    'SELECT 1',
    'ALTER TABLE equipment ADD COLUMN traintote_box_id INT NULL'
);
PREPARE tt_box_stmt FROM @tt_box_sql;
EXECUTE tt_box_stmt;
DEALLOCATE PREPARE tt_box_stmt;

SET @tt_box_sql = IF(
    EXISTS (SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'equipment' AND INDEX_NAME = 'idx_equipment_traintote_box'),
    'SELECT 1',
    'ALTER TABLE equipment ADD INDEX idx_equipment_traintote_box (railroad_id, traintote_box_id)'
);
PREPARE tt_box_stmt FROM @tt_box_sql;
EXECUTE tt_box_stmt;
DEALLOCATE PREPARE tt_box_stmt;
