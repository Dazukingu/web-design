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
        // Create new notification
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['message'])) {
            echo json_encode(['success' => false, 'message' => 'Message is required']);
            exit();
        }
        
        $message = trim($data['message']);
        $status = $data['status'] ?? 'unread';
        $date = date('Y-m-d');
        
        $stmt = $conn->prepare("INSERT INTO notifications (userID, message, date_sent, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $userID, $message, $date, $status);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Notification created successfully',
                'notificationID' => $conn->insert_id
            ]);
        } else {
            throw new Exception('Failed to create notification');
        }
        
        $stmt->close();
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Mark notification as read
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['notificationID'])) {
            echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
            exit();
        }
        
        $notificationID = intval($data['notificationID']);
        
        $stmt = $conn->prepare("UPDATE notifications SET status = 'read' WHERE notificationID = ? AND userID = ?");
        $stmt->bind_param("ii", $notificationID, $userID);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } else {
            throw new Exception('Failed to update notification');
        }
        
        $stmt->close();
        
    } else {
        // Get notifications
        $status = $_GET['status'] ?? 'all';
        
        $query = "SELECT * FROM notifications WHERE userID = ?";
        if ($status !== 'all') {
            $query .= " AND status = ?";
        }
        $query .= " ORDER BY date_sent DESC LIMIT 20";
        
        $stmt = $conn->prepare($query);
        if ($status !== 'all') {
            $stmt->bind_param("is", $userID, $status);
        } else {
            $stmt->bind_param("i", $userID);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'notifications' => $notifications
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
