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

if (!isset($data['usage']) || !is_numeric($data['usage'])) {
    echo json_encode(['success' => false, 'message' => 'Valid usage value is required']);
    exit();
}

$userID = getCurrentUserID();
$usage = floatval($data['usage']);
$timestamp = date('Y-m-d H:i:s');

try {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("INSERT INTO energymonitor (userID, current_usage, timestamp) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $userID, $usage, $timestamp);
    
    if ($stmt->execute()) {
        // Award points for logging (1 point per log)
        $rewardStmt = $conn->prepare("INSERT INTO reward (userID, achievement_title, points_earned, date_earned) VALUES (?, 'Energy Logged', 1, CURDATE())");
        $rewardStmt->bind_param("i", $userID);
        $rewardStmt->execute();
        $rewardStmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Energy usage logged successfully',
            'monitorID' => $conn->insert_id,
            'points_earned' => 1
        ]);
    } else {
        throw new Exception('Failed to log energy usage');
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
