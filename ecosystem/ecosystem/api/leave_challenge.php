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

try {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("DELETE FROM userchallenge WHERE userID = ? AND challengeID = ?");
    $stmt->bind_param("ii", $userID, $challengeID);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Successfully left challenge'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Challenge participation not found'
            ]);
        }
    } else {
        throw new Exception('Failed to leave challenge');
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
