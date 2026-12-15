<?php
session_start();
require_once '../db/connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$message    = trim($_POST['message']     ?? '');
$navContext = json_decode($_POST['nav_context'] ?? '{}', true);
$navContext = is_array($navContext) ? $navContext : [];

if (!$message) {
    echo json_encode(['success' => false, 'message' => 'No message provided.']);
    exit;
}

$locations = [
    'main building' => ['Main Building', 'The Main Building has five floors. Ground-floor room labels include Rooms 101-110, such as the Audio Room Office, College and SHS Faculty Rooms, Admission Office, and Guidance Office. Room labels are listed for the Ground, 2nd, and 3rd Floors; the full 3D model also includes Floors 4 and 5.'],
    'registrar' => ['Registrar', 'The Registrar is on the ground floor of the Main Building.'],
    'cashier' => ['Cashier', 'The Cashier is on the ground floor of the Main Building.'],
    'faculty room' => ['Faculty Room', 'The Faculty Room is on the 1st floor of the Main Building.'],
    'computer lab 1' => ['Computer Lab 1', 'Computer Lab 1 is on the 2nd floor of the Main Building.'],
    'computer lab 2' => ['Computer Lab 2', 'Computer Lab 2 is on the 2nd floor of the Main Building.'],
    'computer lab' => ['Computer Labs', 'Computer Labs 1 and 2 are on the 2nd floor of the Main Building.'],
    'library' => ['Library', 'The Library is on the 3rd floor of the Main Building.'],
    'admin lounge' => ['Admin Lounge', 'The Admin Lounge is on the 4th floor of the Main Building.'],
    'basketball court' => ['Basketball Court', 'The Basketball Court is an outdoor campus area near the campus entrance.'],
    'activity court' => ['Activity Court', 'The Activity Court is an outdoor campus area near the campus entrance.'],
    'cafeteria' => ['Cafeteria', 'The Cafeteria is an outdoor campus venue near the student areas.'],
    'parking lot' => ['Parking Lot', 'The Parking Lot is outside the Main Building.'],
    'gate / guardhouse' => ['Gate / Guardhouse', 'The Gate / Guardhouse is the campus entrance.'],
    'main gate' => ['Main Gate', 'The Main Gate is the campus entrance.'],
];
$normalize = static function (string $value): string {
    return trim((string) preg_replace('/[^a-z0-9]+/i', ' ', strtolower($value)));
};
$contains = static function (string $value, string $part): bool {
    return $part !== '' && strpos($value, $part) !== false;
};
$normalizedMessage = $normalize($message);
$contextDestination = $normalize((string) ($navContext['destination'] ?? ''));
$contextType = strtolower((string) ($navContext['destinationType'] ?? ''));

$roomNumber = null;
$roomNames = [
    101 => ['audio room office', 'audio room', 'audio commission room', 'audio commission', 'audio comission room'],
    102 => ['college faculty room', 'collage faculty room', 'faculty room'],
    103 => ['shs faculty room', 'shs faculity room', 'senior high school faculty room'],
    104 => ['admission office', 'admissions office'],
    105 => ['conference room'],
    106 => ['finance room', 'finance office'],
    107 => ['school director room', 'school director', 'director office', 'director room'],
    108 => ['managing director room', 'managing director', 'managing room', 'management room'],
    109 => ['guidance office', 'guidance room'],
    110 => ['classroom 110'],
    201 => ['classroom 201'],
    202 => ['classroom 202'],
    203 => ['classroom 203'],
    204 => ['classroom 204'],
    205 => ['classroom 205'],
    206 => ['classroom 206'],
    207 => ['classroom 207'],
    208 => ['classroom 208'],
    209 => ['classroom 209'],
    210 => ['classroom 210'],
    211 => ['classroom 211'],
    212 => ['classroom 212'],
    303 => ['classroom 303'],
    305 => ['computer laboratory room 305', 'computer laboratory 305', 'classroom 305'],
    306 => ['classroom 306'],
    307 => ['ssd ssg office', 'ssd-ssg office', 'room 307'],
    308 => ['classroom 308', 'computer laboratory room 308', 'computer laboratory 308', 'computer lab 308'],
    309 => ['classroom 309'],
    310 => ['classroom 310'],
    311 => ['school publication room', 'school publication office'],
];
$roomFloors = [];
foreach (array_keys($roomNames) as $number) {
    $roomFloors[$number] = (int) floor($number / 100);
}
if (preg_match('/\b(?:room|classroom)\s*#?\s*(\d{3})\b/i', $message, $roomMatch)) {
    $roomNumber = (int) $roomMatch[1];
} elseif ($contextType === 'room' && preg_match('/\b(\d{3})\b/', $contextDestination, $roomMatch)) {
    $roomNumber = (int) $roomMatch[1];
} else {
    $matchedAliasLength = 0;
    foreach ($roomNames as $number => $aliases) {
        foreach ($aliases as $alias) {
            $normalizedAlias = $normalize($alias);
            if (($contains($normalizedMessage, $normalizedAlias) || $contains($contextDestination, $normalizedAlias))
                && strlen($normalizedAlias) > $matchedAliasLength) {
                $roomNumber = $number;
                $matchedAliasLength = strlen($normalizedAlias);
            }
        }
    }
}

if ($roomNumber !== null) {
    if (!isset($roomNames[$roomNumber])) {
        echo json_encode([
            'success' => true,
            'reply' => "Room {$roomNumber} is not in the room guide yet. Room labels are listed for Rooms 101-110, 201-212, 303, and 305-311; use the floor controls to explore all five floors.",
            'source' => 'local'
        ]);
        exit;
    }

    $floorNumber = $roomFloors[$roomNumber];
    if ($floorNumber === 1) {
        $floorLabel = 'Ground Floor';
    } else {
        $lastTwoDigits = $floorNumber % 100;
        $lastDigit = $floorNumber % 10;
        $suffix = 'th';
        if ($lastTwoDigits < 11 || $lastTwoDigits > 13) {
            if ($lastDigit === 1) {
                $suffix = 'st';
            } elseif ($lastDigit === 2) {
                $suffix = 'nd';
            } elseif ($lastDigit === 3) {
                $suffix = 'rd';
            }
        }
        $floorLabel = $floorNumber . $suffix . ' Floor';
    }
    $currentLocation = trim((string) ($navContext['currentLocation'] ?? ''));
    $currentFloor = trim((string) ($navContext['floor'] ?? ''));

    if (strcasecmp($currentLocation, 'Main Building') === 0) {
        $start = $currentFloor !== '' ? "From the {$currentFloor} of the Main Building, " : '';
        $sameFloor = strcasecmp($currentFloor, $floorLabel) === 0;
        $direction = $sameFloor
            ? "follow the room signs to Room {$roomNumber}"
            : "go to the {$floorLabel} and follow the room signs to Room {$roomNumber}";
        $reply = "{$start}{$direction}. Room {$roomNumber} is on the {$floorLabel}.";
    } elseif ($currentLocation !== '') {
        $reply = "From {$currentLocation}, head to the Main Building and go to the {$floorLabel}. Follow the room signs to Room {$roomNumber}; it is on the {$floorLabel}.";
    } else {
        $reply = "Room {$roomNumber} is on the {$floorLabel} of the Main Building.";
    }

    echo json_encode([
        'success' => true,
        'reply' => $reply,
        'source' => 'local',
        'destination' => "Room {$roomNumber}",
        'destinationFloor' => $floorLabel
    ]);
    exit;
}

$matchedLocation = null;
foreach ($locations as $key => $location) {
    $normalizedKey = $normalize($key);
    if ($contains($normalizedMessage, $normalizedKey) || ($contextDestination !== '' && $contains($contextDestination, $normalizedKey))) {
        $matchedLocation = $location;
        break;
    }
}

if ($matchedLocation !== null) {
    $reply = $matchedLocation[1];
    $currentLocation = trim((string) ($navContext['currentLocation'] ?? ''));
    if ($currentLocation !== '') {
        $reply = "From {$currentLocation}, head toward the Main Building entrance and follow the floor signs to {$matchedLocation[0]}. {$reply}";
    }
    echo json_encode(['success' => true, 'reply' => $reply, 'source' => 'local']);
    exit;
}

$venueRows = $pdo->query('SELECT name, description FROM venues ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
foreach ($venueRows as $venue) {
    $venueName = $normalize((string) $venue['name']);
    if ($venueName !== '' && ($contains($normalizedMessage, $venueName) || ($contextDestination !== '' && $contains($contextDestination, $venueName)))) {
        $description = trim((string) ($venue['description'] ?? ''));
        $reply = $description !== ''
            ? "{$venue['name']}: {$description}"
            : "{$venue['name']} is listed as a campus venue in the local database, but its floor or detailed directions aren't recorded.";
        echo json_encode(['success' => true, 'reply' => $reply, 'source' => 'local']);
        exit;
    }
}

$directoryRole = $contextType === 'teacher' || preg_match('/\bteacher\b/', $normalizedMessage)
    ? 'teacher'
    : ($contextType === 'student' || preg_match('/\bstudent\b/', $normalizedMessage) ? 'student' : null);
$searchName = trim((string) ($navContext['destination'] ?? ''));
if ($searchName === '' || in_array($normalize($searchName), ['teacher', 'student', 'find teacher', 'find student'], true)) {
    $searchName = preg_replace('/^.*?\b(?:teacher|student)\b\s*/i', '', $message);
}
$searchName = ltrim(trim($searchName), " \t\n\r\0\x0B?.!,:-");

if ($directoryRole !== null) {
    $accountRole = $_SESSION['role'] ?? '';
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => true, 'reply' => 'Sign in to search the campus directory.', 'source' => 'local']);
        exit;
    }
    if (!in_array($accountRole, ['admin', 'teacher'], true)) {
        echo json_encode(['success' => true, 'reply' => 'Directory searches are available to signed-in teachers and administrators.', 'source' => 'local']);
        exit;
    }
    if ($searchName === '') {
        echo json_encode(['success' => true, 'reply' => "Enter the {$directoryRole}'s full name to search active campus accounts.", 'source' => 'local']);
        exit;
    }

    $personQuery = $pdo->prepare('SELECT full_name, course, section, department, id_photo FROM users WHERE role = ? AND status = \'active\' AND LOWER(full_name) = LOWER(?) LIMIT 1');
    $personQuery->execute([$directoryRole, $searchName]);
    $person = $personQuery->fetch(PDO::FETCH_ASSOC);
    if (!$person) {
        echo json_encode(['success' => true, 'reply' => "No active {$directoryRole} account matched that full name.", 'source' => 'local']);
        exit;
    }

    $profile = [
        'name' => $person['full_name'],
        'role' => ucfirst($directoryRole),
        'program' => $person['course'],
        'section' => $person['section'],
        'department' => $person['department'],
        'id_photo' => $person['id_photo'],
    ];
    $details = array_filter([$person['course'], $person['section'], $person['department']]);
    $reply = $person['full_name'] . ' is an active ' . $directoryRole . ' account.'
        . ($details ? ' Recorded details: ' . implode(' · ', $details) . '.' : ' No additional profile details are recorded.');
    echo json_encode(['success' => true, 'reply' => $reply, 'source' => 'local', 'profile' => $profile]);
    exit;
}

if (preg_match('/\b(event|events|reservation|reservations|today)\b/', $normalizedMessage)) {
    $stmt = $pdo->prepare("SELECT r.event_name, r.date_of_use, r.time_start, r.time_end, v.name AS venue
        FROM reservations r JOIN venues v ON v.id = r.venue_id
        WHERE r.status = 'approved' AND r.date_of_use = ?
        ORDER BY r.time_start");
    $stmt->execute([date('Y-m-d')]);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $reply = $events ? "Today's approved campus events:\\n" : 'There are no approved events listed for today in the local calendar.';
    foreach ($events as $event) {
        $reply .= "- {$event['event_name']} at {$event['venue']} ({$event['time_start']}–{$event['time_end']})\\n";
    }
    echo json_encode(['success' => true, 'reply' => trim($reply), 'source' => 'local']);
    exit;
}

$venueNames = array_column($venueRows, 'name');
$localKnowledge = "ACLC College Tacloban - Fatima Campus locations:\n";
foreach ($locations as $location) $localKnowledge .= "- {$location[0]}: {$location[1]}\n";
$localKnowledge .= "Rooms with available campus 3D models:\n";
foreach ($roomNames as $number => $aliases) $localKnowledge .= "- Room {$number}: " . ucfirst($aliases[0]) . "\n";
$localKnowledge .= "The room model files are available on the 1st, 2nd, and 3rd floors only.\n";
$localKnowledge .= 'Database venues: ' . implode(', ', $venueNames) . "\n";
$systemPrompt = "You are the ACLC Fatima Campus navigation assistant. Answer campus, room, facility, and direction questions using only this local campus information. If a detail is not listed, say so rather than inventing it. Give concise, practical directions. This assistant should answer known campus questions without relying on internet access.\n\n"
    . $localKnowledge . "\nCurrent location: " . ($navContext['currentLocation'] ?? 'Unknown')
    . "\nFloor: " . ($navContext['floor'] ?? 'Unknown')
    . "\nDestination type: " . ($navContext['destinationType'] ?? 'Unknown')
    . "\nDestination: " . ($navContext['destination'] ?? 'Unknown');

$configPath = dirname(__DIR__) . '/config.php';
$apiKey = '';
if (is_file($configPath)) {
    require_once $configPath;
    $apiKey = defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '';
}
if ($apiKey !== '' && function_exists('curl_init')) {
    $payload = json_encode([
        'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => $message]]]],
        'generationConfig' => ['maxOutputTokens' => 400, 'temperature' => 0.4]
    ]);
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=' . rawurlencode($apiKey));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 7
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    unset($ch);
    if ($response !== false && $httpCode === 200) {
        $data = json_decode($response, true);
        $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($reply) {
            echo json_encode(['success' => true, 'reply' => $reply, 'source' => 'ai']);
            exit;
        }
        error_log('Navigation assistant API returned an invalid response.');
    } else {
        error_log('Navigation assistant API request failed: ' . ($curlError ?: 'HTTP ' . $httpCode));
    }
}

echo json_encode(['success' => true, 'reply' => 'I can answer campus questions from the local directory. Try asking where a room or facility is, how to get somewhere, or what events are scheduled today.', 'source' => 'local']);
exit;
?>