# Making Dashboard Real-Time - Setup Guide

## 📊 New Features Added

### 1. Real-Time Dashboard Statistics
- Live energy usage tracking
- Automatic CO2 calculation
- Dynamic streak counting
- Real-time points and ranking
- Interactive charts with real data

### 2. Energy Logging System
- Quick-log buttons for common devices (AC, Lights, Computer, Fan)
- Manual energy entry
- Duration calculator
- Automatic points rewards
- Activity history

### 3. Challenge Games Added
10 new energy-saving challenges including:
- 30-Day Energy Saver
- Lights Out Challenge
- Unplug Everything
- AC Temperature Challenge
- Green Commute Week
- Zero Waste Day
- Energy Audit Master
- Solar Champion
- Phantom Power Slayer
- Early Bird Special

## 🔧 Setup Instructions

### Step 1: Import Sample Data

1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Select the `energy` database
3. Click "SQL" tab
4. Copy and paste the content from `sample_data.sql`
5. Click "Go"

This will add:
- ✅ 10 energy-saving challenges
- ✅ 10 educational content articles
- ✅ Sample structure for posts and notifications

### Step 2: Add User-Specific Data

After importing sample_data.sql, run this SQL (replace `1` with your actual userID if different):

```sql
-- Add initial dashboard data
INSERT INTO userdashboard (userID, energy_usage, carbon_saved, toolID) 
VALUES (1, 324.0, 156.0, 1)
ON DUPLICATE KEY UPDATE energy_usage = 324.0, carbon_saved = 156.0;

-- Add sample energy monitoring for the last 7 days
INSERT INTO energymonitor (userID, current_usage, timestamp) VALUES
(1, 45.5, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 52.3, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 48.7, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 51.2, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 46.8, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 49.5, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 47.3, NOW());

-- Add sample community posts
INSERT INTO communitypost (userID, content, date_posted) VALUES
(1, 'Just completed my first energy challenge! Saved 50 kWh this week! 🎉', '2025-01-07'),
(1, 'Tip: Unplugging your phone charger when not in use can save up to 5% on your energy bill!', '2025-01-06'),
(1, 'Who wants to join me in the 30-Day Energy Saver challenge?', '2025-01-05');

-- Add sample notifications
INSERT INTO notifications (userID, message, date_sent, status) VALUES
(1, 'You earned a new badge: Energy Saver!', '2025-01-07', 'unread'),
(1, 'Your energy usage is 15% below campus average!', '2025-01-07', 'unread'),
(1, 'New challenge available: AC Temperature Challenge', '2025-01-06', 'read');

-- Join some challenges
INSERT INTO userchallenge (userID, challengeID, date_joined, status) VALUES
(1, 1, '2025-01-01', 'active'),
(1, 2, '2025-01-03', 'active'),
(1, 3, '2024-12-28', 'completed');
```

### Step 3: Copy New Files

Copy these new files to your ecosystem folder:

1. **API Files** (to `/api` folder):
   - `dashboard_stats.php` - Real-time statistics API
   - `log_energy.php` - Energy logging API

2. **Pages** (to root folder):
   - `energy_tracker.php` - Energy logging interface

### Step 4: Test the System

#### Test Energy Logging:
1. Go to: http://localhost/ecosystem/energy_tracker.php
2. Click on any device button (AC, Lights, etc.)
3. Enter duration (e.g., 2 hours)
4. Click "Log Energy Usage"
5. You should see success message with points earned!

#### Test Real-Time Dashboard:
1. Go to: http://localhost/ecosystem/dashboard.php
2. The stats should now show real data from database
3. Chart should display your last 7 days of usage
4. All numbers should be dynamic and calculated from your actual data

## 📱 New API Endpoints

### 1. GET /api/dashboard_stats.php
Returns real-time dashboard statistics:
```json
{
  "success": true,
  "data": {
    "energy_saved": 324.0,
    "energy_increase": 12,
    "co2_reduced": 156.0,
    "co2_increase": 10,
    "current_streak": 15,
    "green_points": 1248,
    "rank": 212,
    "active_days": 22,
    "total_challenges": 8,
    "completed_challenges": 5,
    "active_challenges": 3,
    "chart_data": [...]
  }
}
```

### 2. POST /api/log_energy.php
Log energy usage:
```json
{
  "usage": 1.5
}
```

Response:
```json
{
  "success": true,
  "message": "Energy usage logged successfully",
  "monitorID": 123,
  "points_earned": 1
}
```

## 🎮 How to Use the System

### For Users:

1. **Track Energy Daily**
   - Go to Energy Tracker page
   - Click device buttons or enter manually
   - Log your usage to earn points

2. **Join Challenges**
   - Visit Challenges page
   - Click "Join Now" on any challenge
   - Track progress on dashboard

3. **Earn Points**
   - Log energy daily (+1 point per log)
   - Complete challenges
   - Participate in community
   - Unlock achievements

4. **Monitor Progress**
   - Dashboard shows real-time stats
   - View charts and analytics
   - Track your streak
   - Compare with others on leaderboard

### For Admins:

To add more challenges via SQL:
```sql
INSERT INTO energychallenge (challenge_name, description) 
VALUES ('Challenge Name', 'Challenge description here');
```

To manually award points:
```sql
INSERT INTO reward (userID, achievement_title, points_earned, date_earned) 
VALUES (1, 'Special Achievement', 50, CURDATE());
```

## 🔄 Making Dashboard Update Automatically

To make the dashboard refresh automatically, add this JavaScript to dashboard.php before the closing `</script>` tag:

```javascript
// Auto-refresh dashboard stats every 30 seconds
setInterval(function() {
    fetch('api/dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stats on page
                document.querySelector('#energy-saved').textContent = data.data.energy_saved + ' kWh';
                document.querySelector('#co2-reduced').textContent = data.data.co2_reduced + ' kg';
                // ... update other stats
            }
        })
        .catch(error => console.error('Error refreshing stats:', error));
}, 30000); // 30 seconds
```

## 📊 Database Calculations

The system automatically calculates:

- **Energy Saved** = Baseline (400 kWh) - Actual Usage
- **CO2 Reduced** = Energy Saved × 0.5 kg/kWh
- **Current Streak** = Consecutive days with logged activity
- **Rank** = Position based on total points earned
- **Active Days** = Days with at least 1 energy log in past 30 days

## 🎯 Gamification Features

1. **Points System**
   - +1 point per energy log
   - +50-100 points per completed challenge
   - Bonus points for streaks

2. **Achievements**
   - Automatic badge unlocking
   - Special rewards for milestones
   - Community recognition

3. **Leaderboard**
   - Real-time ranking
   - Competitive motivation
   - Top performers highlighted

4. **Challenges**
   - Time-bound goals
   - Group participation
   - Progress tracking

## 🐛 Troubleshooting

**Dashboard shows 0 for all stats:**
- Make sure you ran the user-specific SQL queries
- Check if userID matches your logged-in user

**Energy logging not working:**
- Verify API files are in `/api` folder
- Check browser console for errors
- Ensure database connection is working

**Charts not displaying:**
- Need at least 2 days of data for charts
- Run the sample energy monitoring SQL

**Challenges not showing:**
- Import sample_data.sql first
- Refresh the challenges page

## 📝 Next Steps

1. Import `sample_data.sql`
2. Run user-specific SQL queries
3. Test energy logging
4. Join some challenges
5. Check dashboard updates in real-time
6. Invite friends to compete!

## 🎉 You're All Set!

Your Eco-Normies dashboard is now fully functional with:
- ✅ Real-time data tracking
- ✅ Energy logging system
- ✅ 10 exciting challenges
- ✅ Points and rewards
- ✅ Leaderboard rankings
- ✅ Community features

Start logging your energy usage and climb the leaderboard! 🚀
