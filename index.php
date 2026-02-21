<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Home - Reservation System</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    body {
      background: #f4f7fc;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* Navigation Bar */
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

    /* Main Container */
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

    /* Home Page Specific */
    .hero-title {
      font-size: 2.5rem;
      font-weight: 800;
      background: linear-gradient(130deg, #00337e, #1b6ec2);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: 2rem;
    }

    .search-panel {
      background: #eef3fa;
      border-radius: 2rem;
      padding: 2rem;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
    }

    .input-group {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }

    .input-group label {
      font-weight: 600;
      color: #113a63;
    }

    .input-group input, .input-group select {
      background: white;
      border: 1px solid #cbd5e1;
      border-radius: 60px;
      padding: 0.8rem 1.2rem;
      font-size: 1rem;
      outline: none;
    }

    .input-group input:focus {
      border-color: #00337e;
      box-shadow: 0 0 0 3px rgba(0, 80, 160, 0.2);
    }

    .search-btn {
      background: #00337e;
      border: none;
      color: white;
      font-weight: 700;
      font-size: 1.2rem;
      padding: 0.8rem 2rem;
      border-radius: 60px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 12px;
      grid-column: 1 / -1;
      margin-top: 1rem;
    }

    .offer-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
      margin: 2rem 0;
    }

    .offer {
      background: #e6f0ff;
      border-radius: 1.5rem;
      padding: 1.2rem;
      font-weight: 600;
      color: #00337e;
      border-left: 6px solid #ffb700;
      text-align: center;
    }

    .features {
      background: #dceaf8;
      border-radius: 2rem;
      padding: 1.5rem;
      display: flex;
      justify-content: space-around;
      flex-wrap: wrap;
      gap: 1rem;
      margin-top: 2rem;
    }

    .welcome-message {
      background: #f0f7fa;
      border-radius: 1.5rem;
      padding: 1.2rem;
      margin-top: 2rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .welcome-message i {
      color: #2a7f2a;
      font-size: 1.5rem;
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
      <a href="index.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
        <i class="fas fa-home"></i> Home
      </a>
      <a href="platform.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'platform.php' ? 'active' : ''; ?>">
        <i class="fas fa-map-signals"></i> Platform
      </a>
      <a href="ticket.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'ticket.php' ? 'active' : ''; ?>">
        <i class="fas fa-ticket"></i> Ticket Status
      </a>
      <a href="payment.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'payment.php' ? 'active' : ''; ?>">
        <i class="fas fa-credit-card"></i> Payment Status
      </a>
      <a href="grievance.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'grievance.php' ? 'active' : ''; ?>">
        <i class="fas fa-exclamation-circle"></i> Grievances
      </a>
      <a href="helpdesk.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'helpdesk.php' ? 'active' : ''; ?>">
        <i class="fas fa-headset"></i> Help Desk
      </a>
      
      <?php if (isLoggedIn()): ?>
        <!-- User Info and Logout for Logged-in Users -->
        <span class="user-info">
          <i class="fas fa-user-circle"></i> 
          <?php echo htmlspecialchars($_SESSION['username']); ?>
        </span>
        <a href="logout.php" class="nav-btn logout-btn">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      <?php else: ?>
        <!-- Login and Register for Guests -->
        <a href="login.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
          <i class="fas fa-sign-in-alt"></i> Login
        </a>
        <a href="register.php" class="nav-btn <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
          <i class="fas fa-user-plus"></i> Register
        </a>
      <?php endif; ?>
    </div>
</nav>

  <div class="page-container">
    <div class="page-card">
      <div class="hero-title">
        <i class="fas fa-ticket-alt"></i> Book Your Journey
      </div>
      
      <div class="search-panel">
        <div class="input-group">
          <label><i class="fas fa-map-pin"></i> From</label>
          <input type="text" placeholder="Enter city" value="Boston">
        </div>
        <div class="input-group">
          <label><i class="fas fa-location-dot"></i> To</label>
          <input type="text" placeholder="Enter city" value="New York">
        </div>
        <div class="input-group">
          <label><i class="fas fa-calendar"></i> Departure</label>
          <input type="date" value="2025-06-20">
        </div>
        <div class="input-group">
          <label><i class="fas fa-user"></i> Passengers</label>
          <select>
            <option>1 Passenger</option>
            <option selected>2 Passengers</option>
            <option>3 Passengers</option>
            <option>4+ Passengers</option>
          </select>
        </div>
        <button class="search-btn"><i class="fas fa-search"></i> Search Buses</button>
      </div>

      <h3 style="margin: 2rem 0 1rem; color: #113a63;">Today's Offers</h3>
      <div class="offer-cards">
        <div class="offer"><i class="fas fa-tag"></i> Boston → NY $19</div>
        <div class="offer"><i class="fas fa-tag"></i> NY → Washington $24</div>
        <div class="offer"><i class="fas fa-tag"></i> Philadelphia → Boston $29</div>
        <div class="offer"><i class="fas fa-clock"></i> Last Minute -20%</div>
      </div>

      <div class="features">
        <span><i class="fas fa-wifi"></i> Free WiFi</span>
        <span><i class="fas fa-plug"></i> Power Outlets</span>
        <span><i class="fas fa-restroom"></i> Restroom</span>
        <span><i class="fas fa-tv"></i> Entertainment</span>
        <span><i class="fas fa-water"></i> Water Bottle</span>
      </div>

      <?php if (isLoggedIn()): ?>
        <div class="welcome-message">
          <i class="fas fa-circle-check"></i>
          <strong>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</strong> 
          You have 1 upcoming trip on Jun 20, 2025
        </div>
      <?php else: ?>
        <div class="welcome-message">
          <i class="fas fa-info-circle"></i>
          <strong>Welcome to BusFlow!</strong> 
          <a href="login.php" style="color: #00337e; margin-left: 10px;">Login</a> or 
          <a href="register.php" style="color: #00337e;">Register</a> to book your tickets.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>
</body>
</html>