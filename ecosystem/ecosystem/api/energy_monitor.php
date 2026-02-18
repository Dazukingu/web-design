<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userID = getCurrentUserID();

try {
    $conn = getDBConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Log new energy usage
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['usage'])) {
            echo json_encode(['success' => false, 'message' => 'Usage value is required']);
            exit();
        }
        
        $usage = floatval($data['usage']);
        $timestamp = date('Y-m-d H:i:s');
        
        $stmt = $conn->prepare("INSERT INTO energymonitor (userID, current_usage, timestamp) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $userID, $usage, $timestamp);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Energy usage logged successfully',
                'monitorID' => $conn->insert_id
            ]);
        } else {
            throw new Exception('Failed to log energy usage');
        }
        
        $stmt->close();
        
    } else {
        // Get energy monitoring data
        $period = $_GET['period'] ?? '7'; // days
        
        $stmt = $conn->prepare("
            SELECT 
                DATE(timestamp) as date,
                SUM(current_usage) as total_usage
            FROM energymonitor
            WHERE userID = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(timestamp)
            ORDER BY date ASC
        ");
        $stmt->bind_param("ii", $userID, $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
        
        $stmt->close();
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
