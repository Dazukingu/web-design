# Eco-Normies - Energy Management Dashboard

A comprehensive energy management system for campus sustainability initiatives.

## Features

### 🎯 User Dashboard
- Real-time energy monitoring with interactive charts
- Energy usage statistics and analytics
- CO2 reduction tracking
- Streak tracking for consistent energy saving
- Green points reward system

### 🏆 Energy Saving Challenges
- Join challenges with friends
- Track challenge progress
- Compete on leaderboards
- Earn achievements and badges

### 📊 Real-Time Energy Monitoring
- Live energy consumption tracking
- Energy waste detection
- Carbon footprint calculation
- Weekly usage charts
- Energy-saving tips based on usage patterns

### 🔔 Smart Notifications & Reminders
- Real-time notification system
- Customizable alerts
- Energy usage warnings
- Challenge updates
- Achievement notifications

### 📚 Educational Content
- Learn about energy conservation
- Best practices and tips
- Categorized content by topic
- Author and date information

### 👥 Community Features
- Post updates and share achievements
- Community feed
- Like and interact with posts
- User leaderboard rankings

### 🌓 Light/Dark Mode
- Toggle between light and dark themes
- Persistent theme preference
- Smooth transitions

## Technology Stack

- **Frontend**: HTML5, Tailwind CSS, JavaScript
- **Backend**: PHP 8.3+
- **Database**: MySQL 9.1+
- **Charts**: Chart.js
- **Icons**: Lucide Icons
- **Fonts**: Poppins, Space Mono

## Installation

### Prerequisites
- PHP 8.3 or higher
- MySQL 9.1 or higher
- Apache/Nginx web server
- Modern web browser

### Setup Steps

1. **Import Database**
   ```bash
   mysql -u root -p < energy.sql
   ```

2. **Configure Database Connection**
   Edit `config.php` and update the database credentials:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_NAME', 'energy');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');
   ```

3. **Place Logo File**
   - Place your `logo.png` file in the root directory
   - The system will use a fallback if logo is not found

4. **Set File Permissions**
   ```bash
   chmod 755 *.php
   chmod 755 api/*.php
   ```

5. **Configure Web Server**
   Point your web server document root to the application directory.

6. **Access the Application**
   - Login page: `http://localhost/login.php`
   - Dashboard: `http://localhost/dashboard.php`
   - Settings: `http://localhost/settings.html`
   - Challenges: `http://localhost/challenges.php`

## Default Test Data

To test the application, you'll need to create a user account. You can do this by:

1. Creating a user in the `userprofile` table
2. Creating login credentials in the `login` table (use `password_hash()` for passwords)
3. Assigning a role in the `role` table

Example SQL:
```sql
-- Create a role
INSERT INTO role (role_name, description) VALUES ('Student', 'Student user');

-- Create a user profile
INSERT INTO userprofile (first_name, last_name, email_address, phone_number, address, profile_image, rewardID, roleID) 
VALUES ('John', 'Doe', 'john@example.com', '1234567890', '123 Main St', 1, 1, 1);

-- Create login (password is 'password123')
INSERT INTO login (userID, roleID, username, password) 
VALUES (1, 1, 'johndoe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
```

## File Structure

```
eco-normies/
├── config.php              # Database configuration
├── dashboard.php           # Main dashboard
├── login.php              # Login page
├── challenges.php         # Challenges page
├── settings.html          # User settings
├── logo.png              # Application logo
├── api/
│   ├── create_post.php    # Community post creation
│   ├── energy_monitor.php # Energy monitoring endpoints
│   ├── notifications.php  # Notification management
│   ├── join_challenge.php # Join challenge
│   └── leave_challenge.php # Leave challenge
└── README.md             # This file
```

## API Endpoints

### POST /api/create_post.php
Create a new community post
```json
{
  "content": "Your post content here"
}
```

### GET /api/energy_monitor.php?period=7
Get energy monitoring data for the specified period (days)

### POST /api/energy_monitor.php
Log new energy usage
```json
{
  "usage": 45.5
}
```

### GET /api/notifications.php?status=all
Get user notifications (all, read, or unread)

### POST /api/join_challenge.php
Join an energy challenge
```json
{
  "challengeID": 1
}
```

### POST /api/leave_challenge.php
Leave an energy challenge
```json
{
  "challengeID": 1
}
```

## Features Breakdown

### Dashboard
- **Stats Cards**: Energy saved, CO2 reduced, current streak, green points
- **Real-Time Monitor**: Live energy consumption with charts
- **Monthly Progress**: Track goals and achievements
- **Community Feed**: See what others are sharing
- **Leaderboard**: Competition rankings
- **Educational Content**: Learn about energy conservation

### Settings (settings.html)
- Profile management
- Energy tracker
- Goals setting
- Calculator
- Achievements
- Community posts
- Feedback system

### Challenges
- Browse all challenges
- Join/leave challenges
- Track participation
- See participant counts

## Color Scheme

### Light Mode
- Primary Green: #22c55e
- Dark Green: #16a34a
- Light Green: #dcfce7
- Background: #ffffff
- Secondary BG: #f9fafb

### Dark Mode
- Primary Green: #22c55e
- Light Green: #052e16
- Background: #1a1a1a
- Secondary BG: #0f0f0f

## Browser Support

- Chrome/Edge 90+
- Firefox 88+
- Safari 14+

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared statements for SQL queries
- Session-based authentication
- CSRF protection recommended for production
- Input validation and sanitization

## Future Enhancements

- Real-time energy device integration
- Mobile app version
- Advanced analytics and reports
- Team challenges
- Energy consumption predictions
- Social sharing features
- Gamification elements
- API for third-party integrations

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

© 2025 Eco-Normies. Built for APU Sustainability Initiative.

## Support

For issues or questions, please contact the development team or create an issue in the repository.

## Credits

- Design: Eco-Normies Team
- Development: Eco-Normies Team
- Icons: Lucide Icons
- Fonts: Google Fonts (Poppins, Space Mono)
- Charts: Chart.js
