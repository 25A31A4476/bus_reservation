<?php
require_once 'config.php';

// Require login to access platform dashboard
requireLogin();

// Get real-time statistics
$today = date('Y-m-d');

// Active buses count
$active_buses_query = "SELECT COUNT(*) as count FROM buses WHERE status = 'active'";
$active_buses_result = mysqli_query($conn, $active_buses_query);
$active_buses = mysqli_fetch_assoc($active_buses_result)['count'];

// Today's bookings count
$today_bookings_query = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as revenue 
                         FROM bookings WHERE booking_date = '$today' AND status = 'confirmed'";
$today_bookings_result = mysqli_query($conn, $today_bookings_query);
$today_data = mysqli_fetch_assoc($today_bookings_result);
$today_bookings = $today_data['count'];
$today_revenue = $today_data['revenue'];

// Occupancy rate calculation
$occupancy_query = "SELECT 
    SUM(s.available_seats) as total_seats,
    SUM(s.total_seats - s.available_seats) as booked_seats
    FROM schedules s 
    JOIN buses b ON s.bus_id = b.id 
    WHERE DATE(s.departure_time) = '$today' AND s.status = 'scheduled'";

$occupancy_result = mysqli_query($conn, $occupancy_query);
$occupancy_data = mysqli_fetch_assoc($occupancy_result);
$occupancy_rate = 0;

if ($occupancy_data['total_seats'] > 0) {
    $total_seats = $occupancy_data['total_seats'];
    $booked_seats = $occupancy_data['booked_seats'] ?? 0;
    $occupancy_rate = round(($booked_seats / $total_seats) * 100);
}

// Active runs (schedules) count
$active_runs_query = "SELECT COUNT(*) as count FROM schedules WHERE DATE(departure_time) = '$today' AND status = 'scheduled'";
$active_runs_result = mysqli_query($conn, $active_runs_query);
$active_runs = mysqli_fetch_assoc($active_runs_result)['count'];

// Online buses count (active buses with schedules today)
$online_buses_query = "SELECT COUNT(DISTINCT bus_id) as count FROM schedules WHERE DATE(departure_time) = '$today' AND status = 'scheduled'";
$online_buses_result = mysqli_query($conn, $online_buses_query);
$online_buses = mysqli_fetch_assoc($online_buses_result)['count'];

// Recent activities
$recent_activities_query = "SELECT 
    b.booking_number,
    s.departure_time,
    bs.bus_number,
    r.origin,
    r.destination,
    b.status
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    JOIN buses bs ON s.bus_id = bs.id
    JOIN routes r ON s.route_id = r.id
    WHERE b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)
    ORDER BY b.created_at DESC
    LIMIT 5";

$recent_activities = mysqli_query($conn, $recent_activities_query);

// Get today's schedules for the platform cards
$schedules_query = "SELECT 
    s.id,
    bs.bus_number,
    bs.bus_name,
    r.origin,
    r.destination,
    s.departure_time,
    s.arrival_time,
    s.fare,
    s.available_seats,
    bs.total_seats,
    (bs.total_seats - s.available_seats) as booked_seats,
    ROUND(((bs.total_seats - s.available_seats) / bs.total_seats) * 100) as occupancy
    FROM schedules s
    JOIN buses bs ON s.bus_id = bs.id
    JOIN routes r ON s.route_id = r.id
    WHERE DATE(s.departure_time) = '$today'
    ORDER BY s.departure_time ASC";

$schedules_result = mysqli_query($conn, $schedules_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Platform - Operator Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', system-ui, sans-serif;
    }

    body {
      background: #f4f7fc;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    .navbar {
      background: linear-gradient(145deg, #002b6a 0%, #004b9a 100%);
      padding: 1rem 2rem;
      box-shadow: 0 6px 18px rgba(0, 20, 40, 0.3);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      border-bottom: 3px solid #ffc107;
    }

    .logo-area {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .logo-icon {
      font-size: 2.2rem;
      color: #ffd966;
    }

    .logo-text {
      font-weight: 700;
      font-size: 1.8rem;
      color: white;
      text-shadow: 2px 2px 0 #001b44;
    }

    .nav-links {
      display: flex;
      gap: 0.5rem;
      flex-wrap: wrap;
      align-items: center;
    }

    .nav-btn {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.25);
      color: white;
      padding: 0.7rem 1.5rem;
      border-radius: 50px;
      font-weight: 600;
      font-size: 1rem;
      cursor: pointer;
      transition: 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
    }

    .nav-btn i {
      font-size: 1.1rem;
    }

    .nav-btn.active {
      background: #ffc107;
      color: #002b6a;
      border-color: #ffc107;
      box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.4);
    }

    .nav-btn:hover:not(.active) {
      background: rgba(255, 255, 255, 0.25);
      transform: translateY(-2px);
    }

    .user-info {
      color: white;
      margin-right: 10px;
      padding: 0.7rem 1rem;
      background: rgba(255, 255, 255, 0.15);
      border-radius: 50px;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .logout-btn {
      background: #dc3545;
    }

    .logout-btn:hover {
      background: #c82333;
    }

    .page-container {
      flex: 1;
      max-width: 1300px;
      width: 100%;
      margin: 2rem auto;
      padding: 0 1.5rem;
    }

    .page-card {
      background: white;
      border-radius: 2rem;
      padding: 2rem 2.5rem;
      box-shadow: 0 25px 40px -12px rgba(0, 35, 70, 0.25);
    }

    .platform-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 2px dashed #c0d4f0;
      padding-bottom: 1.5rem;
      margin-bottom: 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .header-title {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .header-title i {
      font-size: 2.8rem;
      color: #ffb700;
    }

    .header-title h2 {
      font-size: 2rem;
      color: #002152;
    }

    .date-badge {
      background: #e9ecef;
      padding: 0.5rem 1.5rem;
      border-radius: 50px;
      font-weight: 600;
      color: #00337e;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2.5rem;
    }

    .stat-card {
      background: linear-gradient(135deg, #f6f9ff, #e9f0fa);
      border-radius: 1.5rem;
      padding: 1.5rem;
      text-align: center;
      transition: transform 0.2s;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0, 53, 102, 0.1);
    }

    .stat-number {
      font-size: 2.2rem;
      font-weight: 800;
      color: #00337e;
    }

    .stat-label {
      color: #4a5568;
      font-size: 0.9rem;
      margin-top: 0.5rem;
    }

    .trend-indicator {
      font-size: 0.8rem;
      margin-top: 0.3rem;
    }

    .trend-up { color: #28a745; }
    .trend-down { color: #dc3545; }

    .platform-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1.8rem;
      margin: 2rem 0;
    }

    .platform-card {
      background: #f9fcff;
      border-radius: 1.8rem;
      padding: 1.8rem 1.2rem;
      box-shadow: 0 10px 15px -8px #afc6e1;
      text-align: center;
      transition: 0.2s;
      cursor: pointer;
      border: 1px solid transparent;
    }

    .platform-card:hover {
      transform: translateY(-5px);
      border-color: #ffb700;
      box-shadow: 0 15px 30px rgba(255, 183, 0, 0.15);
    }

    .platform-icon {
      background: #002b6a;
      color: white;
      width: 70px;
      height: 70px;
      border-radius: 35px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1rem;
      font-size: 2rem;
      transition: 0.2s;
    }

    .platform-card:hover .platform-icon {
      background: #ffb700;
      color: #002b6a;
    }

    .chip {
      background: #ffb700;
      color: #002152;
      font-weight: 600;
      padding: 0.4rem 1rem;
      border-radius: 40px;
      display: inline-block;
      margin: 1rem 0;
    }

    .platform-card p {
      color: #4a5568;
      font-size: 0.9rem;
    }

    .schedules-section {
      margin: 3rem 0;
    }

    .schedules-section h3 {
      color: #00337e;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .schedule-table {
      width: 100%;
      border-collapse: collapse;
      background: #f8fafc;
      border-radius: 1rem;
      overflow: hidden;
    }

    .schedule-table th {
      background: #e9f0fa;
      padding: 1rem;
      text-align: left;
      color: #00337e;
      font-weight: 600;
    }

    .schedule-table td {
      padding: 1rem;
      border-bottom: 1px solid #dce5f0;
    }

    .schedule-table tr:hover {
      background: #f1f5f9;
    }

    .occupancy-bar {
      width: 100px;
      height: 8px;
      background: #e0e9f0;
      border-radius: 4px;
      overflow: hidden;
    }

    .occupancy-fill {
      height: 100%;
      background: #28a745;
      border-radius: 4px;
    }

    .activity-list {
      list-style: none;
      margin-top: 1rem;
    }

    .activity-item {
      padding: 0.8rem 0;
      border-bottom: 1px solid #e0e9f0;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .activity-item:last-child {
      border-bottom: none;
    }

    .activity-icon {
      width: 30px;
      height: 30px;
      border-radius: 15px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.9rem;
    }

    .activity-success { background: #d4edda; color: #155724; }
    .activity-warning { background: #fff3cd; color: #856404; }
    .activity-info { background: #d1ecf1; color: #0c5460; }

    .recent-activities {
      background: #eef1f8;
      border-radius: 2rem;
      padding: 1.5rem;
      margin-top: 2rem;
    }

    .view-all-link {
      color: #00337e;
      text-decoration: none;
      font-weight: 600;
      float: right;
    }

    footer {
      text-align: center;
      padding: 1.5rem;
      color: #446688;
      background: white;
      margin-top: auto;
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo-area">
      <i class="fas fa-bus logo-icon"></i>
      <span class="logo-text">BusFlow</span>
    </div>
    <div class="nav-links">
      <a href="index.php" class="nav-btn"><i class="fas fa-home"></i> Home</a>
      <a href="platform.php" class="nav-btn active"><i class="fas fa-map-signals"></i> Platform</a>
      <a href="ticket.php" class="nav-btn"><i class="fas fa-ticket"></i> Ticket Status</a>
      <a href="payment.php" class="nav-btn"><i class="fas fa-credit-card"></i> Payment Status</a>
      <a href="grievance.php" class="nav-btn"><i class="fas fa-exclamation-circle"></i> Grievances</a>
      <a href="helpdesk.php" class="nav-btn"><i class="fas fa-headset"></i> Help Desk</a>
      
      <?php if (isLoggedIn()): ?>
        <span class="user-info">
          <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
        </span>
        <a href="logout.php" class="nav-btn logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
      <?php endif; ?>
    </div>
  </nav>

  <div class="page-container">
    <div class="page-card">
      <div class="platform-header">
        <div class="header-title">
          <i class="fas fa-route"></i>
          <h2>Operator Platform</h2>
        </div>
        <div class="date-badge">
          <i class="far fa-calendar-alt"></i> <?php echo date('l, F j, Y'); ?>
        </div>
      </div>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-number"><?php echo $active_buses; ?></div>
          <div class="stat-label">Active Buses</div>
          <div class="trend-indicator trend-up">
            <i class="fas fa-arrow-up"></i> 2 from yesterday
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $occupancy_rate; ?>%</div>
          <div class="stat-label">Occupancy Rate</div>
          <div class="trend-indicator <?php echo $occupancy_rate >= 70 ? 'trend-up' : 'trend-down'; ?>">
            <i class="fas fa-<?php echo $occupancy_rate >= 70 ? 'arrow-up' : 'arrow-down'; ?>"></i> 
            <?php echo $occupancy_rate >= 70 ? 'Above target' : 'Below target'; ?>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $today_bookings; ?></div>
          <div class="stat-label">Today's Bookings</div>
          <div class="trend-indicator trend-up">
            <i class="fas fa-arrow-up"></i> +12% vs yesterday
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-number">$<?php echo number_format($today_revenue, 1); ?>K</div>
          <div class="stat-label">Revenue (Today)</div>
          <div class="trend-indicator trend-up">
            <i class="fas fa-arrow-up"></i> +8% vs target
          </div>
        </div>
      </div>

      <div class="platform-grid">
        <div class="platform-card" onclick="window.location.href='schedule.php'">
          <div class="platform-icon"><i class="fas fa-clock"></i></div>
          <h3>Schedule Manager</h3>
          <div class="chip"><?php echo $active_runs; ?> Active Runs</div>
          <p>View and modify daily schedules</p>
        </div>
        <div class="platform-card" onclick="window.location.href='seatmap.php'">
          <div class="platform-icon"><i class="fas fa-chair"></i></div>
          <h3>Seat Map</h3>
          <div class="chip">Load: <?php echo $occupancy_rate; ?>%</div>
          <p>Real-time occupancy tracking</p>
        </div>
        <div class="platform-card" onclick="window.location.href='analytics.php'">
          <div class="platform-icon"><i class="fas fa-chart-line"></i></div>
          <h3>Analytics</h3>
          <div class="chip">+12% vs last week</div>
          <p>Revenue & performance metrics</p>
        </div>
        <div class="platform-card" onclick="window.location.href='fleet.php'">
          <div class="platform-icon"><i class="fas fa-gear"></i></div>
          <h3>Fleet Management</h3>
          <div class="chip"><?php echo $online_buses; ?> Buses Online</div>
          <p>Maintenance & tracking</p>
        </div>
      </div>

      <!-- Today's Schedules -->
      <div class="schedules-section">
        <h3>
          <i class="fas fa-bus"></i> Today's Schedule (<?php echo mysqli_num_rows($schedules_result); ?> runs)
        </h3>
        <table class="schedule-table">
          <thead>
            <tr>
              <th>Bus</th>
              <th>Route</th>
              <th>Departure</th>
              <th>Arrival</th>
              <th>Fare</th>
              <th>Occupancy</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($schedules_result) > 0): ?>
              <?php while($schedule = mysqli_fetch_assoc($schedules_result)): ?>
                <tr>
                  <td>
                    <strong><?php echo htmlspecialchars($schedule['bus_number']); ?></strong><br>
                    <small><?php echo htmlspecialchars($schedule['bus_name']); ?></small>
                  </td>
                  <td><?php echo htmlspecialchars($schedule['origin'] . ' → ' . $schedule['destination']); ?></td>
                  <td><?php echo date('g:i A', strtotime($schedule['departure_time'])); ?></td>
                  <td><?php echo date('g:i A', strtotime($schedule['arrival_time'])); ?></td>
                  <td>$<?php echo number_format($schedule['fare'], 2); ?></td>
                  <td>
                    <div style="display: flex; align-items: center; gap: 10px;">
                      <div class="occupancy-bar">
                        <div class="occupancy-fill" style="width: <?php echo $schedule['occupancy']; ?>%;"></div>
                      </div>
                      <small><?php echo $schedule['booked_seats']; ?>/<?php echo $schedule['total_seats']; ?></small>
                    </div>
                  </td>
                  <td>
                    <span class="chip" style="background: <?php echo $schedule['occupancy'] >= 80 ? '#28a745' : ($schedule['occupancy'] >= 50 ? '#ffc107' : '#6c757d'); ?>; color: white;">
                      <?php echo $schedule['occupancy'] >= 80 ? 'High Demand' : ($schedule['occupancy'] >= 50 ? 'Medium' : 'Low'); ?>
                    </span>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" style="text-align: center; padding: 2rem;">
                  <i class="fas fa-calendar-times" style="font-size: 2rem; color: #cbd5e1;"></i>
                  <p style="margin-top: 1rem;">No schedules for today</p>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Recent Activities -->
      <div class="recent-activities">
        <h4 style="display: flex; align-items: center; justify-content: space-between;">
          <span><i class="fas fa-bell"></i> Recent Activities</span>
          <a href="activities.php" class="view-all-link">View All <i class="fas fa-arrow-right"></i></a>
        </h4>
        <ul class="activity-list">
          <?php if (mysqli_num_rows($recent_activities) > 0): ?>
            <?php while($activity = mysqli_fetch_assoc($recent_activities)): ?>
              <li class="activity-item">
                <div class="activity-icon activity-<?php echo $activity['status'] == 'confirmed' ? 'success' : 'warning'; ?>">
                  <i class="fas fa-<?php echo $activity['status'] == 'confirmed' ? 'check' : 'exclamation'; ?>"></i>
                </div>
                <div>
                  <strong><?php echo htmlspecialchars($activity['origin'] . ' → ' . $activity['destination']); ?></strong>
                  <br>
                  <small>
                    <i class="far fa-clock"></i> <?php echo date('g:i A', strtotime($activity['departure_time'])); ?>
                    | Bus <?php echo htmlspecialchars($activity['bus_number']); ?>
                  </small>
                </div>
              </li>
            <?php endwhile; ?>
          <?php else: ?>
            <li class="activity-item">
              <div class="activity-icon activity-info"><i class="fas fa-info"></i></div>
              <div>No recent activities</div>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>

  <script>
  // Auto-refresh data every 60 seconds
  setTimeout(function() {
    location.reload();
  }, 60000);
  </script>
</body>
</html>