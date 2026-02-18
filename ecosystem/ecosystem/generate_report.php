<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();

// Check if user is admin or officer
if ($user['roleID'] != 2 && $user['roleID'] != 3) {
    header('Location: dashboard.php');
    exit();
}

// Get form data
$reportType = $_GET['report_type'] ?? 'Usage Analysis';
$dateRange = $_GET['date_range'] ?? 'Last 7 Days';
$buildingID = isset($_GET['building_id']) ? intval($_GET['building_id']) : 0;
$sections = $_GET['sections'] ?? 'Full Report';

$conn = getDBConnection();

// Get building name if selected
$buildingName = 'All Buildings';
$buildingLocation = 'All Locations';
if ($buildingID > 0) {
    $buildingQuery = $conn->query("SELECT building_name, location FROM building WHERE buildingID = $buildingID");
    if ($buildingData = $buildingQuery->fetch_assoc()) {
        $buildingName = $buildingData['building_name'];
        $buildingLocation = $buildingData['location'];
    }
}

// Determine date condition
$dateCondition = "";
$dateLabel = "";
$actualDate = date('F j, Y'); // Current actual date
switch ($dateRange) {
    case 'Today':
        $dateCondition = "DATE(timestamp) = CURDATE()";
        $dateLabel = $actualDate;
        break;
    case 'Yesterday':
        $dateCondition = "DATE(timestamp) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $dateLabel = date('F j, Y', strtotime('-1 day'));
        break;
    case 'Last 7 Days':
        $dateCondition = "timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $dateLabel = date('F j', strtotime('-7 days')) . ' - ' . date('F j, Y');
        break;
    case 'Last 30 Days':
        $dateCondition = "timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $dateLabel = date('F j', strtotime('-30 days')) . ' - ' . date('F j, Y');
        break;
    case 'Last Month':
        $dateCondition = "MONTH(timestamp) = MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) AND YEAR(timestamp) = YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))";
        $dateLabel = date('F Y', strtotime('-1 month'));
        break;
    default:
        $dateCondition = "1=1";
        $dateLabel = 'All Time';
}

// Get energy statistics
$energyQuery = "SELECT 
    COUNT(*) as total_logs,
    SUM(current_usage) as total_usage,
    AVG(current_usage) as avg_usage,
    MIN(current_usage) as min_usage,
    MAX(current_usage) as max_usage,
    DATE(timestamp) as log_date
    FROM energymonitor 
    WHERE $dateCondition";

if ($buildingID > 0) {
    $energyQuery .= " AND buildingID = $buildingID";
}

$energyQuery .= " GROUP BY DATE(timestamp) ORDER BY log_date DESC";

$energyData = $conn->query($energyQuery);

// Get overall statistics
$overallQuery = "SELECT 
    COUNT(*) as total_logs,
    SUM(current_usage) as total_usage,
    AVG(current_usage) as avg_usage,
    MIN(current_usage) as min_usage,
    MAX(current_usage) as max_usage
    FROM energymonitor 
    WHERE $dateCondition";

if ($buildingID > 0) {
    $overallQuery .= " AND buildingID = $buildingID";
}

$overallStats = $conn->query($overallQuery)->fetch_assoc();

// If no data found for selected range, get all available data as fallback
$hasData = ($overallStats['total_logs'] ?? 0) > 0;
if (!$hasData) {
    $fallbackQuery = "SELECT 
        COUNT(*) as total_logs,
        SUM(current_usage) as total_usage,
        AVG(current_usage) as avg_usage,
        MIN(current_usage) as min_usage,
        MAX(current_usage) as max_usage,
        MIN(timestamp) as earliest_date,
        MAX(timestamp) as latest_date
        FROM energymonitor";
    
    if ($buildingID > 0) {
        $fallbackQuery .= " WHERE buildingID = $buildingID";
    }
    
    $fallbackStats = $conn->query($fallbackQuery)->fetch_assoc();
    $hasFallbackData = ($fallbackStats['total_logs'] ?? 0) > 0;
}

// Get carbon data
$carbonQuery = "SELECT SUM(carbon_saved) as total_carbon FROM userdashboard";
$carbonStats = $conn->query($carbonQuery)->fetch_assoc();

// Get user count
$userCount = $conn->query("SELECT COUNT(*) as count FROM userprofile")->fetch_assoc()['count'];

// Calculate estimated carbon based on energy usage
$estimatedCarbon = ($overallStats['total_usage'] ?? 0) * 0.92; // 0.92 kg CO2 per kWh average

// Set headers for PDF-ready HTML download
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="Energy_Report_' . str_replace(' ', '_', $reportType) . '_' . date('Y-m-d_His') . '.html"');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($reportType); ?> Report</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fa;
            padding: 20px;
            color: #333;
        }
        
        .report-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        
        .report-header {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            padding: 50px;
            text-align: center;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            margin: 0 auto 20px auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
        }
        
        .report-header h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .report-header p {
            font-size: 16px;
            opacity: 0.95;
            margin: 5px 0;
        }
        
        .report-body {
            padding: 50px;
        }
        
        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
            margin: 40px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid #22c55e;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid #22c55e;
        }
        
        .info-card label {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .info-card .value {
            font-size: 18px;
            font-weight: 600;
            color: #111827;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 14px;
            opacity: 0.95;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .data-table thead {
            background: #22c55e;
            color: white;
        }
        
        .data-table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        
        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }
        
        .data-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .data-table tbody tr:hover {
            background: #dcfce7;
        }
        
        .summary-text {
            line-height: 1.8;
            color: #4b5563;
            font-size: 15px;
        }
        
        .report-footer {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            border-top: 3px solid #22c55e;
        }
        
        .report-footer p {
            margin: 5px 0;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #22c55e;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #16a34a;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .report-container {
                box-shadow: none;
            }
            
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">🖨️ Print / Save as PDF</button>
    
    <div class="report-container">
        <div class="report-header">
            <div class="logo">🌿</div>
            <h1><?php echo htmlspecialchars($reportType); ?></h1>
            <p>Eco-Normies Campus Energy Management System</p>
            <p>Generated on <?php echo date('F j, Y g:i A'); ?></p>
        </div>
        
        <div class="report-body">
            <h2 class="section-title">Report Information</h2>
            <div class="info-grid">
                <div class="info-card">
                    <label>Report Period</label>
                    <div class="value"><?php echo htmlspecialchars($dateLabel); ?></div>
                </div>
                
                <div class="info-card">
                    <label>Building</label>
                    <div class="value"><?php echo htmlspecialchars($buildingName); ?></div>
                </div>
                
                <div class="info-card">
                    <label>Location</label>
                    <div class="value"><?php echo htmlspecialchars($buildingLocation); ?></div>
                </div>
                
                <div class="info-card">
                    <label>Report Type</label>
                    <div class="value"><?php echo htmlspecialchars($reportType); ?></div>
                </div>
                
                <div class="info-card">
                    <label>Sections Included</label>
                    <div class="value"><?php echo htmlspecialchars($sections); ?></div>
                </div>
                
                <div class="info-card">
                    <label>Generated By</label>
                    <div class="value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                </div>
            </div>
            
            <h2 class="section-title">Key Statistics</h2>
            
            <?php if (!$hasData && $hasFallbackData): ?>
            <div style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 15px; margin-bottom: 20px; border-radius: 8px;">
                <p style="margin: 0; color: #92400e; font-size: 14px;">
                    <strong>⚠️ Note:</strong> No data found for <strong><?php echo htmlspecialchars($dateLabel); ?></strong>. 
                    Showing available data from <strong><?php echo date('M j, Y', strtotime($fallbackStats['earliest_date'])); ?></strong> to 
                    <strong><?php echo date('M j, Y', strtotime($fallbackStats['latest_date'])); ?></strong> instead.
                </p>
            </div>
            <?php elseif (!$hasData): ?>
            <div style="background: #fee2e2; border-left: 4px solid #ef4444; padding: 15px; margin-bottom: 20px; border-radius: 8px;">
                <p style="margin: 0; color: #991b1b; font-size: 14px;">
                    <strong>❌ No Data:</strong> No energy monitoring data available for the selected criteria.
                </p>
            </div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo number_format($hasData ? ($overallStats['total_usage'] ?? 0) : ($hasFallbackData ? ($fallbackStats['total_usage'] ?? 0) : 0), 2); ?></h3>
                    <p>Total Energy Usage (kWh)</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo number_format($hasData ? ($overallStats['avg_usage'] ?? 0) : ($hasFallbackData ? ($fallbackStats['avg_usage'] ?? 0) : 0), 2); ?></h3>
                    <p>Average Usage (kWh)</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo number_format($hasData ? ($overallStats['total_logs'] ?? 0) : ($hasFallbackData ? ($fallbackStats['total_logs'] ?? 0) : 0)); ?></h3>
                    <p>Total Monitoring Logs</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php 
                    $totalUsage = $hasData ? ($overallStats['total_usage'] ?? 0) : ($hasFallbackData ? ($fallbackStats['total_usage'] ?? 0) : 0);
                    $estimatedCarbon = $totalUsage * 0.92;
                    echo number_format($estimatedCarbon, 2); 
                    ?></h3>
                    <p>Estimated CO₂ Impact (kg)</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo number_format($hasData ? ($overallStats['min_usage'] ?? 0) : ($hasFallbackData ? ($fallbackStats['min_usage'] ?? 0) : 0), 2); ?></h3>
                    <p>Minimum Usage (kWh)</p>
                </div>
                
                <div class="stat-card">
                    <h3><?php echo number_format($hasData ? ($overallStats['max_usage'] ?? 0) : ($hasFallbackData ? ($fallbackStats['max_usage'] ?? 0) : 0), 2); ?></h3>
                    <p>Maximum Usage (kWh)</p>
                </div>
            </div>
            
            <?php if ($sections == 'Full Report' || $sections == 'Tables Only'): ?>
            <h2 class="section-title">Daily Energy Breakdown</h2>
            <?php if ($hasData || $hasFallbackData): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Total (kWh)</th>
                        <th>Average (kWh)</th>
                        <th>Min (kWh)</th>
                        <th>Max (kWh)</th>
                        <th>Logs</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // If no data for selected range, get all data for table
                    if (!$hasData && $hasFallbackData) {
                        $tableQuery = "SELECT 
                            DATE(timestamp) as log_date,
                            SUM(current_usage) as total_usage,
                            AVG(current_usage) as avg_usage,
                            MIN(current_usage) as min_usage,
                            MAX(current_usage) as max_usage,
                            COUNT(*) as total_logs
                            FROM energymonitor";
                        if ($buildingID > 0) {
                            $tableQuery .= " WHERE buildingID = $buildingID";
                        }
                        $tableQuery .= " GROUP BY DATE(timestamp) ORDER BY log_date DESC LIMIT 30";
                        $energyData = $conn->query($tableQuery);
                    }
                    
                    if ($energyData && $energyData->num_rows > 0):
                        mysqli_data_seek($energyData, 0);
                        while ($row = $energyData->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo date('M j, Y', strtotime($row['log_date'])); ?></td>
                        <td><?php echo number_format($row['total_usage'], 2); ?></td>
                        <td><?php echo number_format($row['avg_usage'], 2); ?></td>
                        <td><?php echo number_format($row['min_usage'], 2); ?></td>
                        <td><?php echo number_format($row['max_usage'], 2); ?></td>
                        <td><?php echo number_format($row['total_logs']); ?></td>
                    </tr>
                    <?php 
                        endwhile;
                    else:
                    ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #6b7280;">
                            No energy data available
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div style="text-align: center; padding: 40px; background: #f9fafb; border-radius: 8px;">
                <p style="color: #6b7280; margin: 0;">No daily breakdown data available</p>
            </div>
            <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($sections == 'Full Report' || $sections == 'Summary'): ?>
            <h2 class="section-title">Executive Summary</h2>
            <p class="summary-text">
                This <strong><?php echo strtolower($reportType); ?></strong> covers the period of 
                <strong><?php echo $dateLabel; ?></strong> for 
                <strong><?php echo htmlspecialchars($buildingName); ?></strong>.
                
                <?php if ($overallStats['total_usage'] > 0): ?>
                During this period, a total of <strong><?php echo number_format($overallStats['total_usage'], 2); ?> kWh</strong> 
                of energy was consumed across <strong><?php echo number_format($overallStats['total_logs']); ?> monitoring events</strong>.
                The average consumption per event was <strong><?php echo number_format($overallStats['avg_usage'], 2); ?> kWh</strong>.
                
                The energy usage ranged from a minimum of <strong><?php echo number_format($overallStats['min_usage'], 2); ?> kWh</strong> 
                to a maximum of <strong><?php echo number_format($overallStats['max_usage'], 2); ?> kWh</strong>, 
                indicating variability in consumption patterns.
                
                Based on standard carbon emission factors, the estimated environmental impact from this energy usage 
                is approximately <strong><?php echo number_format($estimatedCarbon, 2); ?> kg of CO₂</strong> emissions.
                <?php else: ?>
                No energy consumption data was recorded during this period for the selected criteria.
                <?php endif; ?>
            </p>
            <?php endif; ?>
        </div>
        
        <div class="report-footer">
            <p><strong>Eco-Normies</strong> - Campus Energy Management System</p>
            <p>This report is confidential and intended for authorized personnel only.</p>
            <p>Generated: <?php echo date('F j, Y g:i A'); ?> | Report ID: <?php echo date('YmdHis'); ?></p>
        </div>
    </div>
    
    <script>
        // Auto-save instructions
        console.log('To save as PDF: Press Ctrl+P (Windows) or Cmd+P (Mac), then select "Save as PDF"');
    </script>
</body>
</html>
<?php $conn->close(); ?>
