-- Run once on existing ACLC campus databases before deploying facility schedules.
CREATE TABLE facility_schedules (
    id INT NOT NULL AUTO_INCREMENT,
    facility_name VARCHAR(150) NOT NULL,
    title VARCHAR(150) NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    time_start TIME NOT NULL,
    time_end TIME NOT NULL,
    details TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY facility_schedule_lookup (facility_name, day_of_week, time_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE facility_schedule_history (
    id INT NOT NULL AUTO_INCREMENT,
    schedule_id INT DEFAULT NULL,
    facility_name VARCHAR(150) NOT NULL,
    action ENUM('created','updated','deleted','imported') NOT NULL,
    old_values LONGTEXT DEFAULT NULL,
    new_values LONGTEXT DEFAULT NULL,
    reason VARCHAR(1000) NOT NULL,
    changed_by INT DEFAULT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY facility_schedule_history_date (changed_at),
    KEY facility_schedule_history_facility (facility_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE event_calendar_links (
    reservation_id INT NOT NULL,
    calendar_url VARCHAR(2048) NOT NULL,
    link_label VARCHAR(120) DEFAULT NULL,
    updated_by INT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (reservation_id),
    CONSTRAINT event_calendar_links_reservation_fk
        FOREIGN KEY (reservation_id) REFERENCES reservations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO facility_schedules (facility_name, title, day_of_week, time_start, time_end, details)
SELECT 'Room 101', 'Demonstration schedule', 'Monday', '09:00:00', '11:00:00',
       'Sample schedule for demonstration. Admins can edit or replace this entry.'
WHERE NOT EXISTS (
    SELECT 1 FROM facility_schedules WHERE facility_name = 'Room 101'
);

INSERT INTO facility_schedule_history
    (schedule_id, facility_name, action, old_values, new_values, reason, changed_by)
SELECT id, facility_name, 'created', NULL,
       '{"facility_name":"Room 101","title":"Demonstration schedule","day_of_week":"Monday","time_start":"09:00:00","time_end":"11:00:00","details":"Sample schedule for demonstration. Admins can edit or replace this entry."}',
       'Initial demonstration schedule', NULL
FROM facility_schedules
WHERE facility_name = 'Room 101'
  AND title = 'Demonstration schedule'
  AND NOT EXISTS (
      SELECT 1 FROM facility_schedule_history
      WHERE facility_name = 'Room 101' AND reason = 'Initial demonstration schedule'
  )
LIMIT 1;
