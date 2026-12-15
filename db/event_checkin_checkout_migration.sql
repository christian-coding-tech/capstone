-- Run once on databases that already have the event_attendees table.
ALTER TABLE event_attendees
    ADD COLUMN checked_out_at DATETIME DEFAULT NULL AFTER checked_in_at,
    ADD COLUMN late_reason VARCHAR(500) DEFAULT NULL AFTER checked_out_at;
