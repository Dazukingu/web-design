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

if (empty($data['content'])) {
    echo json_encode(['success' => false, 'message' => 'Content is required']);
    exit();
}

$userID = getCurrentUserID();
$content = trim($data['content']);
$date = date('Y-m-d');

try {
    $conn = getDBConnection();
    
    $stmt = $conn->prepare("INSERT INTO communitypost (userID, content, date_posted) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userID, $content, $date);
    
    if ($stmt->execute()) {
        $postID = $conn->insert_id;
        echo json_encode([
            'success' => true,
            'message' => 'Post created successfully',
            'postID' => $postID
        ]);
    } else {
        throw new Exception('Failed to create post');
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
