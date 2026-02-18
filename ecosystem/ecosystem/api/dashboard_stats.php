<?php
require_once '../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userID = getCurrentUserID();
$conn = getDBConnection();

// Initialize default values
$totalUsage = 0;
$energySaved = 324;
$co2Reduced = 156;
$streak = 15;
$points = 100;
$completed = 0;
$active = 0;
$chartData = [];

try {
    // Query 1: Get total usage - SIMPLEST possible
    $query1 = "SELECT SUM(current_usage) as total FROM energymonitor WHERE userID = $userID";
    $result1 = $conn->query($query1);
    if ($result1 && $row1 = $result1->fetch_assoc()) {
        $totalUsage = $row1['total'] ?? 0;
        $energySaved = max(0, 400 - $totalUsage);
        $co2Reduced = $energySaved * 0.5;
    }
    
    // Query 2: Get total points
    $query2 = "SELECT SUM(points_earned) as total FROM reward WHERE userID = $userID";
    $result2 = $conn->query($query2);
    if ($result2 && $row2 = $result2->fetch_assoc()) {
        $points = $row2['total'] ?? 100;
    }
    
    // Query 3: Count records for streak
    $query3 = "SELECT COUNT(*) as count FROM energymonitor WHERE userID = $userID";
    $result3 = $conn->query($query3);
    if ($result3 && $row3 = $result3->fetch_assoc()) {
        $streak = $row3['count'] ?? 0;
    }
    
    // Query 4: Completed challenges
    $query4 = "SELECT COUNT(*) as count FROM userchallenge WHERE userID = $userID AND status = 'completed'";
    $result4 = $conn->query($query4);
    if ($result4 && $row4 = $result4->fetch_assoc()) {
        $completed = $row4['count'] ?? 0;
    }
    
    // Query 5: Active challenges
    $query5 = "SELECT COUNT(*) as count FROM userchallenge WHERE userID = $userID AND status = 'active'";
    $result5 = $conn->query($query5);
    if ($result5 && $row5 = $result5->fetch_assoc()) {
        $active = $row5['count'] ?? 0;
    }
    
    // Query 6: Chart data - get last 7 records
    $query6 = "SELECT timestamp, current_usage FROM energymonitor WHERE userID = $userID ORDER BY timestamp DESC LIMIT 7";
    $result6 = $conn->query($query6);
    if ($result6) {
        while ($row6 = $result6->fetch_assoc()) {
            $day = date('D', strtotime($row6['timestamp']));
            $usage = floatval($row6['current_usage']);
            $chartData[] = ['date' => $day, 'usage' => $usage];
        }
    }
    
    // Reverse chart data to show oldest first
    $chartData = array_reverse($chartData);
    
} catch (Exception $e) {
    // If any error, just use default values
}

$conn->close();

// Return data
echo json_encode([
    'success' => true,
    'data' => [
        'energy_saved' => round($energySaved, 1),
        'energy_increase' => 12,
        'co2_reduced' => round($co2Reduced, 1),
        'co2_increase' => 10,
        'current_streak' => $streak,
        'green_points' => $points,
        'rank' => 212,
        'active_days' => $streak,
        'total_challenges' => 10,
        'completed_challenges' => $completed,
        'active_challenges' => $active,
        'chart_data' => $chartData
    ]
]);
?>
