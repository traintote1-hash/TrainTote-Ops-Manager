-- Permanent locomotive consists. Apply after the persistent operations migrations.
CREATE TABLE IF NOT EXISTS locomotive_consists (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    railroad_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_consist_name (railroad_id, name),
    KEY idx_consist_railroad (railroad_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS locomotive_consist_members (
    consist_id BIGINT UNSIGNED NOT NULL,
    equipment_id INT NOT NULL,
    position INT UNSIGNED NOT NULL,
    direction ENUM('forward','reverse') NOT NULL DEFAULT 'forward',
    PRIMARY KEY (consist_id, equipment_id),
    UNIQUE KEY uq_consist_equipment (equipment_id),
    UNIQUE KEY uq_consist_position (consist_id, position),
    CONSTRAINT fk_consist_member_consist FOREIGN KEY (consist_id) REFERENCES locomotive_consists(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Preserve the consist name and direction that were assigned, even if the roster changes later.
CREATE TABLE IF NOT EXISTS operation_assignment_consist_members (
    assignment_id BIGINT UNSIGNED NOT NULL,
    equipment_id INT NOT NULL,
    consist_name_snapshot VARCHAR(120) NOT NULL,
    direction ENUM('forward','reverse') NOT NULL,
    PRIMARY KEY (assignment_id, equipment_id),
    CONSTRAINT fk_assignment_consist_locomotive FOREIGN KEY (assignment_id, equipment_id)
        REFERENCES operation_assignment_locomotives(assignment_id, equipment_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
