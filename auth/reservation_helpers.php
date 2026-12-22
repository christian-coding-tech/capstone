<?php

function hasApprovedReservationConflict(
    PDO $pdo,
    int $venueId,
    string $date,
    string $timeStart,
    string $timeEnd,
    ?int $excludeReservationId = null
): bool {
    $sql = "SELECT 1 FROM reservations
            WHERE venue_id = ? AND date_of_use = ? AND status = 'approved'
              AND time_start < ? AND time_end > ?";
    $params = [$venueId, $date, $timeEnd, $timeStart];
    if ($excludeReservationId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeReservationId;
    }

    $statement = $pdo->prepare($sql . ' LIMIT 1');
    $statement->execute($params);

    return (bool) $statement->fetchColumn();
}
