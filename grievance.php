<?php
require_once 'config.php';

// Require login to access grievances
requireLogin();

$error = '';
$success = '';
$complaint_number = '';

// Generate unique complaint number
function generateComplaintNumber($conn) {
    $prefix = 'CMP';
    $year = date('Y');
    $month = date('m');
    
    $query = "SELECT COUNT(*) as count FROM grievances WHERE complaint_number LIKE '$prefix$year$month%'";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $count = $row['count'] + 1;
    
    return $prefix . $year . $month . str_pad($count, 4, '0', STR_PAD_LEFT);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pnr = mysqli_real_escape_string($conn, $_POST['pnr']);
    $complaint_type = mysqli_real_escape_string($conn, $_POST['complaint_type']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $contact_email = mysqli_real_escape_string($conn, $_POST['contact_email']);
    $user_id = $_SESSION['user_id'];
    
    // Validation
    if (empty($complaint_type) || empty($description) || empty($contact_email)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        // Generate unique complaint number
        $complaint_number = generateComplaintNumber($conn);
        
        // Insert grievance
        $query = "INSERT INTO grievances (complaint_number, pnr, complaint_type, description, contact_email, user_id) 
                  VALUES ('$complaint_number', " . ($pnr ? "'$pnr'" : "NULL") . ", '$complaint_type', '$description', '$contact_email', '$user_id')";
        
        if (mysqli_query($conn, $query)) {
            $success = "Your grievance has been submitted successfully. Complaint Number: " . $complaint_number;
        } else {
            $error = "Failed to submit grievance: " . mysqli_error($conn);
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Build query for user's grievances
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM grievances WHERE user_id = '$user_id'";

if (!empty($status_filter)) {
    $query .= " AND status = '$status_filter'";
}

$query .= " ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open_count,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_count,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count
    FROM grievances WHERE user_id = '$user_id'";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Grievances</title>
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

    .header-section {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 2rem;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .title-section {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .title-section i {
      font-size: 2.5rem;
      color: #ffb700;
    }

    .title-section h2 {
      color: #002152;
    }

    .stats-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 1rem;
      margin: 2rem 0;
    }

    .stat-card {
      background: linear-gradient(145deg, #f5f9ff, #e8f0fd);
      border-radius: 1rem;
      padding: 1.2rem;
      text-align: center;
    }

    .stat-number {
      font-size: 1.8rem;
      font-weight: 700;
      color: #00337e;
    }

    .stat-label {
      color: #4a5568;
      font-size: 0.9rem;
    }

    .message {
      padding: 1rem;
      border-radius: 10px;
      margin-bottom: 1.5rem;
    }

    .success {
      background: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    .error {
      background: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }

    .grievance-form {
      background: #f8faff;
      border-radius: 2rem;
      padding: 2rem;
      margin: 2rem 0;
      border: 1px solid #e0e9f0;
    }

    .form-group {
      margin-bottom: 1.5rem;
    }

    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 600;
      color: #113a63;
    }

    .form-group label i {
      color: #ffb700;
      margin-right: 5px;
    }

    .form-group input, .form-group select, .form-group textarea {
      width: 100%;
      padding: 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 60px;
      font-size: 1rem;
      transition: border-color 0.3s;
    }

    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
      outline: none;
      border-color: #00337e;
      box-shadow: 0 0 0 3px rgba(0, 80, 160, 0.2);
    }

    .form-group textarea {
      border-radius: 30px;
      min-height: 120px;
      resize: vertical;
    }

    .submit-btn {
      background: #00337e;
      color: white;
      border: none;
      padding: 1rem 3rem;
      border-radius: 60px;
      font-weight: 700;
      font-size: 1.2rem;
      cursor: pointer;
      transition: background 0.3s, transform 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    .submit-btn:hover {
      background: #002b6a;
      transform: translateY(-2px);
    }

    .filter-section {
      display: flex;
      gap: 1rem;
      align-items: center;
      margin: 2rem 0;
      flex-wrap: wrap;
    }

    .filter-select {
      padding: 0.5rem 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 30px;
      font-size: 0.9rem;
    }

    .clear-filter {
      color: #6c757d;
      text-decoration: none;
      font-size: 0.9rem;
    }

    .complaint-list {
      margin-top: 2rem;
    }

    .complaint-item {
      background: #f8f9fa;
      border-left: 4px solid #ffb700;
      padding: 1.5rem;
      margin: 1rem 0;
      border-radius: 1rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: transform 0.2s;
    }

    .complaint-item:hover {
      transform: translateX(5px);
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .complaint-details {
      flex: 1;
    }

    .complaint-details strong {
      font-size: 1.1rem;
      color: #00337e;
    }

    .complaint-details p {
      color: #4a5568;
      margin: 0.5rem 0;
    }

    .complaint-meta {
      font-size: 0.85rem;
      color: #6c757d;
      display: flex;
      gap: 1rem;
      margin-top: 0.5rem;
    }

    .complaint-status {
      min-width: 120px;
      text-align: right;
    }

    .status-badge {
      padding: 0.4rem 1rem;
      border-radius: 30px;
      font-weight: 600;
      font-size: 0.9rem;
      display: inline-block;
    }

    .status-open { 
      background: #f8d7da; 
      color: #721c24; 
    }

    .status-in_progress { 
      background: #fff3cd; 
      color: #856404; 
    }

    .status-resolved { 
      background: #d4edda; 
      color: #155724; 
    }

    .status-closed { 
      background: #e2e3e5; 
      color: #383d41; 
    }

    .complaint-number {
      font-family: monospace;
      background: #e9ecef;
      padding: 0.2rem 0.5rem;
      border-radius: 4px;
      font-size: 0.9rem;
    }

    .no-data {
      text-align: center;
      padding: 3rem;
      color: #6c757d;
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
      <a href="platform.php" class="nav-btn"><i class="fas fa-map-signals"></i> Platform</a>
      <a href="ticket.php" class="nav-btn"><i class="fas fa-ticket"></i> Ticket Status</a>
      <a href="payment.php" class="nav-btn"><i class="fas fa-credit-card"></i> Payment Status</a>
      <a href="grievance.php" class="nav-btn active"><i class="fas fa-exclamation-circle"></i> Grievances</a>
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
      <div class="header-section">
        <div class="title-section">
          <i class="fas fa-exclamation-triangle"></i>
          <h2>Grievance Redressal</h2>
        </div>
      </div>

      <!-- Statistics Cards -->
      <div class="stats-cards">
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
          <div class="stat-label">Total Complaints</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['open_count'] ?? 0; ?></div>
          <div class="stat-label">Open</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['in_progress_count'] ?? 0; ?></div>
          <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card">
          <div class="stat-number"><?php echo $stats['resolved_count'] ?? 0; ?></div>
          <div class="stat-label">Resolved</div>
        </div>
      </div>

      <!-- Success/Error Messages -->
      <?php if ($success): ?>
        <div class="message success">
          <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="message error">
          <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
      <?php endif; ?>

      <!-- Grievance Form -->
      <div class="grievance-form">
        <h3 style="margin-bottom: 1.5rem; color: #00337e;">
          <i class="fas fa-plus-circle"></i> Register New Complaint
        </h3>
        <form method="POST" action="">
          <div class="form-group">
            <label><i class="fas fa-ticket-alt"></i> PNR Number (Optional)</label>
            <input type="text" name="pnr" placeholder="e.g., PNR123" value="<?php echo isset($_POST['pnr']) ? htmlspecialchars($_POST['pnr']) : ''; ?>">
          </div>
          
          <div class="form-group">
            <label><i class="fas fa-tag"></i> Complaint Type *</label>
            <select name="complaint_type" required>
              <option value="">Select Complaint Type</option>
              <option value="Bus Delay" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Bus Delay') ? 'selected' : ''; ?>>Bus Delay</option>
              <option value="Cleanliness Issue" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Cleanliness Issue') ? 'selected' : ''; ?>>Cleanliness Issue</option>
              <option value="Staff Behavior" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Staff Behavior') ? 'selected' : ''; ?>>Staff Behavior</option>
              <option value="Lost & Found" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Lost & Found') ? 'selected' : ''; ?>>Lost & Found</option>
              <option value="Refund Issue" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Refund Issue') ? 'selected' : ''; ?>>Refund Issue</option>
              <option value="Other" <?php echo (isset($_POST['complaint_type']) && $_POST['complaint_type'] == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
          </div>
          
          <div class="form-group">
            <label><i class="fas fa-align-left"></i> Description *</label>
            <textarea name="description" placeholder="Describe your issue in detail..." required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
          </div>
          
          <div class="form-group">
            <label><i class="fas fa-envelope"></i> Contact Email *</label>
            <input type="email" name="contact_email" placeholder="your@email.com" value="<?php echo isset($_POST['contact_email']) ? htmlspecialchars($_POST['contact_email']) : htmlspecialchars($_SESSION['email']); ?>" required>
          </div>
          
          <button type="submit" class="submit-btn">
            <i class="fas fa-paper-plane"></i> Submit Grievance
          </button>
        </form>
      </div>

      <!-- Filter Section -->
      <div class="filter-section">
        <label style="font-weight: 600;">Filter by Status:</label>
        <select class="filter-select" onchange="window.location.href='grievance.php?status='+this.value">
          <option value="">All Complaints</option>
          <option value="open" <?php echo $status_filter == 'open' ? 'selected' : ''; ?>>Open</option>
          <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
          <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
          <option value="closed" <?php echo $status_filter == 'closed' ? 'selected' : ''; ?>>Closed</option>
        </select>
        
        <?php if (!empty($status_filter)): ?>
          <a href="grievance.php" class="clear-filter"><i class="fas fa-times"></i> Clear Filter</a>
        <?php endif; ?>
      </div>

      <!-- Complaints List -->
      <div class="complaint-list">
        <h3 style="margin-bottom: 1.5rem; color: #00337e;">
          <i class="fas fa-list"></i> Your Recent Complaints
        </h3>
        
        <?php if (mysqli_num_rows($result) > 0): ?>
          <?php while($row = mysqli_fetch_assoc($result)): ?>
            <div class="complaint-item">
              <div class="complaint-details">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                  <strong><?php echo htmlspecialchars($row['complaint_type']); ?></strong>
                  <?php if ($row['pnr']): ?>
                    <span class="complaint-number"><?php echo htmlspecialchars($row['pnr']); ?></span>
                  <?php endif; ?>
                </div>
                <p><?php echo htmlspecialchars($row['description']); ?></p>
                <div class="complaint-meta">
                  <span><i class="far fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($row['created_at'])); ?></span>
                  <span><i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($row['complaint_number']); ?></span>
                </div>
              </div>
              <div class="complaint-status">
                <span class="status-badge status-<?php echo $row['status']; ?>">
                  <?php 
                    $status_icons = [
                      'open' => 'fa-exclamation-circle',
                      'in_progress' => 'fa-spinner',
                      'resolved' => 'fa-check-circle',
                      'closed' => 'fa-times-circle'
                    ];
                    $icon = $status_icons[$row['status']] ?? 'fa-circle';
                  ?>
                  <i class="fas <?php echo $icon; ?>"></i>
                  <?php echo ucwords(str_replace('_', ' ', $row['status'])); ?>
                </span>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="no-data">
            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; display: block; color: #cbd5e1;"></i>
            <p style="font-size: 1.1rem;">No complaints found</p>
            <?php if (!empty($status_filter)): ?>
              <p style="margin-top: 0.5rem;">Try clearing the filter or submit a new complaint</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>
</body>
</html>