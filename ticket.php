<?php
require_once 'config.php';

// Require login to view ticket status
requireLogin();

$search_query = '';
$search_term = '';
$filter_status = '';
$results_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $results_per_page;

// Handle search
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = mysqli_real_escape_string($conn, $_GET['search']);
    $search_query = " AND (pnr LIKE '%$search_term%' 
                          OR passenger_name LIKE '%$search_term%' 
                          OR passenger_email LIKE '%$search_term%'
                          OR route_from LIKE '%$search_term%'
                          OR route_to LIKE '%$search_term%')";
}

// Handle status filter
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $filter_status = mysqli_real_escape_string($conn, $_GET['status']);
    $search_query .= " AND status = '$filter_status'";
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM tickets WHERE user_id = '{$_SESSION['user_id']}' $search_query";
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $results_per_page);

// Get tickets for current user with pagination
$query = "SELECT * FROM tickets 
          WHERE user_id = '{$_SESSION['user_id']}' 
          $search_query 
          ORDER BY 
            CASE status
                WHEN 'pending' THEN 1
                WHEN 'confirmed' THEN 2
                WHEN 'completed' THEN 3
                WHEN 'cancelled' THEN 4
            END,
            journey_date DESC 
          LIMIT $offset, $results_per_page";

$result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_tickets,
    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
    COALESCE(SUM(CASE WHEN status IN ('confirmed', 'completed') THEN total_fare ELSE 0 END), 0) as total_spent
    FROM tickets WHERE user_id = '{$_SESSION['user_id']}'";

$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Ticket Status</title>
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

    .status-header {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .status-header i {
      font-size: 2.5rem;
      color: #ffb700;
    }

    .status-header h2 {
      color: #002152;
    }

    .stats-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 1rem;
      margin: 2rem 0;
    }

    .stat-card {
      background: linear-gradient(135deg, #f8faff, #eef3fc);
      border-radius: 1.2rem;
      padding: 1.2rem;
      text-align: center;
      border: 1px solid #e0e9f0;
    }

    .stat-value {
      font-size: 1.8rem;
      font-weight: 700;
      color: #00337e;
    }

    .stat-label {
      color: #4a5568;
      font-size: 0.9rem;
      margin-top: 0.3rem;
    }

    .search-section {
      background: #f8faff;
      border-radius: 2rem;
      padding: 1.5rem;
      margin: 2rem 0;
    }

    .search-box {
      background: white;
      border-radius: 60px;
      padding: 0.3rem 0.3rem 0.3rem 1.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      border: 1px solid #cbd5e1;
    }

    .search-box input {
      flex: 1;
      padding: 0.8rem;
      border: none;
      background: transparent;
      font-size: 1rem;
      outline: none;
    }

    .search-box button {
      background: #00337e;
      color: white;
      border: none;
      padding: 0.8rem 2rem;
      border-radius: 60px;
      cursor: pointer;
      font-weight: 600;
      transition: background 0.3s;
    }

    .search-box button:hover {
      background: #002b6a;
    }

    .filter-tabs {
      display: flex;
      gap: 0.5rem;
      margin: 1.5rem 0;
      flex-wrap: wrap;
    }

    .filter-tab {
      padding: 0.5rem 1.5rem;
      border-radius: 30px;
      background: #eef3fa;
      color: #4a5568;
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 500;
      transition: all 0.2s;
    }

    .filter-tab:hover {
      background: #ffb700;
      color: #002b6a;
    }

    .filter-tab.active {
      background: #00337e;
      color: white;
    }

    .ticket-table-container {
      overflow-x: auto;
      margin: 2rem 0;
    }

    .ticket-table {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }

    .ticket-table th {
      text-align: left;
      padding: 1rem;
      background: #f0f7fa;
      color: #00337e;
      font-weight: 600;
    }

    .ticket-table td {
      padding: 1rem;
      border-bottom: 1px solid #e0e9f0;
    }

    .ticket-table tr:hover {
      background: #f8fafc;
    }

    .status-badge {
      padding: 0.3rem 1rem;
      border-radius: 30px;
      font-weight: 600;
      font-size: 0.9rem;
      display: inline-block;
    }

    .confirmed { background: #d4edda; color: #155724; }
    .pending { background: #fff3cd; color: #856404; }
    .cancelled { background: #f8d7da; color: #721c24; }
    .completed { background: #cce5ff; color: #004085; }

    .action-btn {
      background: none;
      border: none;
      color: #00337e;
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 50%;
      transition: background 0.2s;
    }

    .action-btn:hover {
      background: #e9ecef;
    }

    .pagination {
      display: flex;
      justify-content: center;
      gap: 0.5rem;
      margin: 2rem 0;
      flex-wrap: wrap;
    }

    .page-link {
      padding: 0.5rem 1rem;
      border-radius: 8px;
      background: white;
      border: 1px solid #cbd5e1;
      color: #4a5568;
      text-decoration: none;
      transition: all 0.2s;
    }

    .page-link:hover {
      background: #ffb700;
      color: #002b6a;
      border-color: #ffb700;
    }

    .page-link.active {
      background: #00337e;
      color: white;
      border-color: #00337e;
    }

    .info-box {
      margin-top: 2rem;
      background: #f8f9fa;
      padding: 1rem 1.5rem;
      border-radius: 1rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .print-ticket {
      display: none;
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
      <a href="ticket.php" class="nav-btn active"><i class="fas fa-ticket"></i> Ticket Status</a>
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
      <div class="header-section">
        <div class="status-header">
          <i class="fas fa-ticket-alt"></i>
          <h2>Ticket Status</h2>
        </div>
        <div>
          <span style="background: #e9ecef; padding: 0.5rem 1rem; border-radius: 30px;">
            <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>'s Tickets
          </span>
        </div>
      </div>

      <!-- Statistics Cards -->
      <div class="stats-cards">
        <div class="stat-card">
          <div class="stat-value"><?php echo $stats['total_tickets'] ?? 0; ?></div>
          <div class="stat-label">Total Tickets</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo $stats['confirmed_count'] ?? 0; ?></div>
          <div class="stat-label">Confirmed</div>
        </div>
        <div class="stat-card">
          <div class="stat-value"><?php echo $stats['pending_count'] ?? 0; ?></div>
          <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
          <div class="stat-value">$<?php echo number_format($stats['total_spent'] ?? 0, 2); ?></div>
          <div class="stat-label">Total Spent</div>
        </div>
      </div>

      <!-- Search Section -->
      <div class="search-section">
        <form method="GET" action="">
          <div class="search-box">
            <i class="fas fa-search" style="color: #00337e;"></i>
            <input type="text" name="search" placeholder="Search by PNR, passenger name, or route..." value="<?php echo htmlspecialchars($search_term); ?>">
            
            <?php if (!empty($filter_status)): ?>
              <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter_status); ?>">
            <?php endif; ?>
            
            <button type="submit">Search</button>
          </div>
        </form>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
          <a href="ticket.php<?php echo !empty($search_term) ? '?search='.urlencode($search_term) : ''; ?>" 
             class="filter-tab <?php echo empty($filter_status) ? 'active' : ''; ?>">
            All Tickets
          </a>
          <a href="ticket.php?status=confirmed<?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?>" 
             class="filter-tab <?php echo $filter_status == 'confirmed' ? 'active' : ''; ?>">
            Confirmed
          </a>
          <a href="ticket.php?status=pending<?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?>" 
             class="filter-tab <?php echo $filter_status == 'pending' ? 'active' : ''; ?>">
            Pending
          </a>
          <a href="ticket.php?status=completed<?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?>" 
             class="filter-tab <?php echo $filter_status == 'completed' ? 'active' : ''; ?>">
            Completed
          </a>
          <a href="ticket.php?status=cancelled<?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?>" 
             class="filter-tab <?php echo $filter_status == 'cancelled' ? 'active' : ''; ?>">
            Cancelled
          </a>
          
          <?php if (!empty($search_term) || !empty($filter_status)): ?>
            <a href="ticket.php" class="filter-tab" style="background: #dc3545; color: white;">
              <i class="fas fa-times"></i> Clear Filters
            </a>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tickets Table -->
      <div class="ticket-table-container">
        <table class="ticket-table">
          <thead>
            <tr>
              <th>PNR</th>
              <th>Passenger</th>
              <th>Route</th>
              <th>Date</th>
              <th>Bus</th>
              <th>Seats</th>
              <th>Fare</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
              <?php while($ticket = mysqli_fetch_assoc($result)): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($ticket['pnr']); ?></strong></td>
                  <td>
                    <?php echo htmlspecialchars($ticket['passenger_name']); ?>
                    <?php if (!empty($ticket['passenger_email'])): ?>
                      <br><small><?php echo htmlspecialchars($ticket['passenger_email']); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($ticket['route_from'] . ' → ' . $ticket['route_to']); ?></td>
                  <td>
                    <?php echo date('M j, Y', strtotime($ticket['journey_date'])); ?>
                    <?php if (!empty($ticket['departure_time'])): ?>
                      <br><small><?php echo date('g:i A', strtotime($ticket['departure_time'])); ?></small>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($ticket['bus_number'] ?? 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($ticket['seat_numbers'] ?? 'N/A'); ?></td>
                  <td>$<?php echo number_format($ticket['total_fare'], 2); ?></td>
                  <td>
                    <span class="status-badge <?php echo $ticket['status']; ?>">
                      <?php echo ucfirst($ticket['status']); ?>
                    </span>
                  </td>
                  <td>
                    <button class="action-btn" onclick="printTicket('<?php echo $ticket['pnr']; ?>')" title="Print Ticket">
                      <i class="fas fa-print"></i>
                    </button>
                    <?php if ($ticket['status'] == 'confirmed'): ?>
                      <button class="action-btn" onclick="cancelTicket('<?php echo $ticket['pnr']; ?>')" title="Cancel Ticket">
                        <i class="fas fa-times-circle"></i>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" style="text-align: center; padding: 3rem;">
                  <i class="fas fa-ticket-alt" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem; display: block;"></i>
                  <p style="font-size: 1.1rem; color: #4a5568;">No tickets found</p>
                  <?php if (!empty($search_term) || !empty($filter_status)): ?>
                    <p style="margin-top: 0.5rem;">Try clearing your filters</p>
                  <?php else: ?>
                    <p style="margin-top: 0.5rem;">Book your first ticket now!</p>
                    <a href="index.php" style="display: inline-block; margin-top: 1rem; background: #ffb700; color: #002b6a; text-decoration: none; padding: 0.8rem 2rem; border-radius: 30px; font-weight: 600;">
                      <i class="fas fa-search"></i> Search Buses
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <?php if ($total_pages > 1): ?>
        <div class="pagination">
          <?php if ($page > 1): ?>
            <a href="?page=<?php echo ($page - 1); ?><?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?><?php echo !empty($filter_status) ? '&status='.urlencode($filter_status) : ''; ?>" class="page-link">
              <i class="fas fa-chevron-left"></i>
            </a>
          <?php endif; ?>
          
          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?><?php echo !empty($filter_status) ? '&status='.urlencode($filter_status) : ''; ?>" 
               class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
              <?php echo $i; ?>
            </a>
          <?php endfor; ?>
          
          <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo ($page + 1); ?><?php echo !empty($search_term) ? '&search='.urlencode($search_term) : ''; ?><?php echo !empty($filter_status) ? '&status='.urlencode($filter_status) : ''; ?>" class="page-link">
              <i class="fas fa-chevron-right"></i>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <!-- Info Box -->
      <div class="info-box">
        <div>
          <i class="fas fa-info-circle" style="color: #00337e;"></i>
          Showing <?php echo mysqli_num_rows($result); ?> of <?php echo $total_records; ?> tickets
        </div>
        <div>
          <a href="#" onclick="exportToCSV()" style="color: #00337e; text-decoration: none; margin-right: 1rem;">
            <i class="fas fa-download"></i> Export
          </a>
          <a href="#" style="color: #ffb700; text-decoration: none; font-weight: 600;">
            <i class="fas fa-calendar-alt"></i> View All
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Hidden Print Templates -->
  <div style="display: none;" id="print-template"></div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>

  <script>
  function printTicket(pnr) {
    // In a real application, you would redirect to a print-friendly page
    // or generate a PDF. For now, we'll just show an alert
    alert('Printing ticket for PNR: ' + pnr + '\nThis would open a print-friendly ticket view in a real application.');
    
    // You could also open a new window with print-friendly version
    // window.open('print_ticket.php?pnr=' + pnr, '_blank');
  }

  function cancelTicket(pnr) {
    if (confirm('Are you sure you want to cancel this ticket? This action cannot be undone.')) {
      // In a real application, you would make an AJAX call to cancel the ticket
      alert('Cancellation request for PNR: ' + pnr + '\nThis would process ticket cancellation in a real application.');
      // window.location.href = 'cancel_ticket.php?pnr=' + pnr;
    }
  }

  function exportToCSV() {
    // In a real application, you would generate a CSV file
    alert('Exporting tickets to CSV...\nThis would download a CSV file in a real application.');
    
    // You could redirect to an export script
    // window.location.href = 'export_tickets.php';
  }
  </script>
</body>
</html>