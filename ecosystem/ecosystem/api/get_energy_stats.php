<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$userID = getCurrentUserID();
$conn = getDBConnection();

try {
    // Get today's usage
    $todayQuery = "SELECT COALESCE(SUM(current_usage), 0) as today_usage 
                   FROM energymonitor 
                   WHERE userID = ? AND DATE(timestamp) = CURDATE()";
    $stmt = $conn->prepare($todayQuery);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $todayResult = $stmt->get_result()->fetch_assoc();
    $todayUsage = round($todayResult['today_usage'], 2);
    $stmt->close();
    
    // Get this week's usage (last 7 days)
    $weekQuery = "SELECT COALESCE(SUM(current_usage), 0) as week_usage 
                  FROM energymonitor 
                  WHERE userID = ? AND timestamp >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $conn->prepare($weekQuery);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $weekResult = $stmt->get_result()->fetch_assoc();
    $weekUsage = round($weekResult['week_usage'], 2);
    $stmt->close();
    
    // Get total points earned from reward table
    $pointsQuery = "SELECT COALESCE(SUM(points_earned), 0) as total_points 
                    FROM reward 
                    WHERE userID = ?";
    $stmt = $conn->prepare($pointsQuery);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $pointsResult = $stmt->get_result()->fetch_assoc();
    $pointsEarned = $pointsResult['total_points'];
    $stmt->close();
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'today_usage' => $todayUsage,
        'week_usage' => $weekUsage,
        'points_earned' => $pointsEarned
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading stats: ' . $e->getMessage()
    ]);
}
