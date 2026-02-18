<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['challengeID'])) {
    echo json_encode(['success' => false, 'message' => 'Challenge ID is required']);
    exit();
}

$userID = getCurrentUserID();
$challengeID = intval($data['challengeID']);
$dateJoined = date('Y-m-d');
$status = 'active';

try {
    $conn = getDBConnection();
    
    // Check if already joined
    $checkStmt = $conn->prepare("SELECT participationID FROM userchallenge WHERE userID = ? AND challengeID = ?");
    $checkStmt->bind_param("ii", $userID, $challengeID);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Already joined this challenge']);
        exit();
    }
    
    // Join challenge
    $stmt = $conn->prepare("INSERT INTO userchallenge (userID, challengeID, date_joined, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $userID, $challengeID, $dateJoined, $status);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Successfully joined challenge',
            'participationID' => $conn->insert_id
        ]);
    } else {
        throw new Exception('Failed to join challenge');
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
