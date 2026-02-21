<?php
require_once 'config.php';

// Require login to view payment status
requireLogin();

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$date_filter = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';

// Build query based on filters
$query = "SELECT * FROM payments WHERE 1=1";

if (!empty($status_filter)) {
    $query .= " AND status = '$status_filter'";
}

if (!empty($date_filter)) {
    $query .= " AND payment_date = '$date_filter'";
}

$query .= " ORDER BY payment_date DESC, id DESC";

$result = mysqli_query($conn, $query);

// Calculate summary statistics
$summary_query = "SELECT 
    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_collected,
    SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
    COUNT(CASE WHEN status = 'paid' THEN 1 END) as successful_transactions,
    COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_transactions,
    COUNT(CASE WHEN status = 'refunded' THEN 1 END) as refunded_transactions
    FROM payments WHERE payment_date = CURDATE()";

$summary_result = mysqli_query($conn, $summary_query);
$summary = mysqli_fetch_assoc($summary_result);

// Get today's date for display
$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Payment Status</title>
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

    .filter-section {
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .filter-select, .filter-date {
      padding: 0.5rem 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 30px;
      font-size: 0.9rem;
      outline: none;
    }

    .filter-select:focus, .filter-date:focus {
      border-color: #00337e;
      box-shadow: 0 0 0 3px rgba(0, 80, 160, 0.2);
    }

    .clear-filter {
      background: #6c757d;
      color: white;
      border: none;
      padding: 0.5rem 1.5rem;
      border-radius: 30px;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 5px;
    }

    .summary-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1.5rem;
      margin: 2rem 0;
    }

    .summary-card {
      background: linear-gradient(145deg, #f5f9ff, #e8f0fd);
      border-radius: 1.5rem;
      padding: 1.5rem;
      text-align: center;
      transition: transform 0.2s;
    }

    .summary-card:hover {
      transform: translateY(-5px);
    }

    .amount {
      font-size: 2rem;
      font-weight: 700;
      color: #00337e;
    }

    .summary-label {
      color: #4a5568;
      margin-top: 0.5rem;
    }

    .payment-table-container {
      overflow-x: auto;
    }

    .payment-table {
      width: 100%;
      border-collapse: collapse;
      margin: 2rem 0;
      min-width: 800px;
    }

    .payment-table th {
      background: #f0f7fa;
      padding: 1rem;
      text-align: left;
      color: #00337e;
      font-weight: 600;
    }

    .payment-table td {
      padding: 1rem;
      border-bottom: 1px solid #e0e9f0;
    }

    .payment-table tr:hover {
      background: #f8fafc;
    }

    .payment-badge {
      padding: 0.3rem 1rem;
      border-radius: 30px;
      font-weight: 600;
      font-size: 0.9rem;
      display: inline-block;
    }

    .paid { background: #d4edda; color: #155724; }
    .pending { background: #fff3cd; color: #856404; }
    .failed { background: #f8d7da; color: #721c24; }
    .refunded { background: #e2d5f1; color: #4a2c7a; }

    .no-data {
      text-align: center;
      padding: 3rem;
      color: #6c757d;
    }

    .update-info {
      background: #e3f2fd;
      border-radius: 1rem;
      padding: 1rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .export-btn {
      background: #28a745;
      color: white;
      border: none;
      padding: 0.5rem 1.5rem;
      border-radius: 30px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      margin-left: auto;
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
      <a href="payment.php" class="nav-btn active"><i class="fas fa-credit-card"></i> Payment Status</a>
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
        <div class="title-section">
          <i class="fas fa-credit-card"></i>
          <h2>Payment Status</h2>
        </div>
        
        <div class="filter-section">
          <form method="GET" action="" style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <select name="status" class="filter-select" onchange="this.form.submit()">
              <option value="">All Status</option>
              <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
              <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
              <option value="failed" <?php echo $status_filter == 'failed' ? 'selected' : ''; ?>>Failed</option>
              <option value="refunded" <?php echo $status_filter == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
            </select>
            
            <input type="date" name="date" class="filter-date" value="<?php echo $date_filter; ?>" onchange="this.form.submit()">
            
            <?php if (!empty($status_filter) || !empty($date_filter)): ?>
              <a href="payment.php" class="clear-filter"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
          </form>
          
          <button class="export-btn" onclick="exportToCSV()"><i class="fas fa-download"></i> Export</button>
        </div>
      </div>

      <div class="summary-cards">
        <div class="summary-card">
          <div class="amount">$<?php echo number_format($summary['total_collected'] ?? 0, 2); ?></div>
          <div class="summary-label">Total Collected (Today)</div>
        </div>
        <div class="summary-card">
          <div class="amount">$<?php echo number_format($summary['total_pending'] ?? 0, 2); ?></div>
          <div class="summary-label">Pending Payments</div>
        </div>
        <div class="summary-card">
          <div class="amount"><?php echo $summary['successful_transactions'] ?? 0; ?></div>
          <div class="summary-label">Successful Transactions</div>
        </div>
        <div class="summary-card">
          <div class="amount"><?php echo ($summary['failed_transactions'] ?? 0) + ($summary['refunded_transactions'] ?? 0); ?></div>
          <div class="summary-label">Failed/Refunded</div>
        </div>
      </div>

      <div class="payment-table-container">
        <table class="payment-table">
          <thead>
            <tr>
              <th>Transaction ID</th>
              <th>PNR</th>
              <th>Passenger</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Status</th>
              <th>Method</th>
            </tr>
          </thead>
          <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
              <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($row['transaction_id']); ?></strong></td>
                  <td><?php echo htmlspecialchars($row['pnr']); ?></td>
                  <td><?php echo htmlspecialchars($row['passenger_name']); ?></td>
                  <td>$<?php echo number_format($row['amount'], 2); ?></td>
                  <td><?php echo date('M j, Y', strtotime($row['payment_date'])); ?></td>
                  <td>
                    <span class="payment-badge <?php echo $row['status']; ?>">
                      <?php echo ucfirst($row['status']); ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="7" class="no-data">
                  <i class="fas fa-inbox" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                  No payment records found
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="update-info">
        <i class="fas fa-clock"></i> 
        Last updated: <?php echo date('F j, Y g:i A'); ?>
        
        <?php if (!empty($status_filter) || !empty($date_filter)): ?>
          <span style="margin-left: auto; color: #00337e;">
            <i class="fas fa-filter"></i> Filtered results
          </span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>

  <script>
  function exportToCSV() {
    // Get table data
    const table = document.querySelector('.payment-table');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    // Get headers
    const headers = [];
    table.querySelectorAll('thead th').forEach(th => {
      headers.push(th.textContent);
    });
    csv.push(headers.join(','));
    
    // Get data rows
    rows.forEach((row, index) => {
      if (index === 0) return; // Skip header row as we already added it
      const rowData = [];
      row.querySelectorAll('td').forEach(td => {
        // Clean the data (remove HTML tags if any)
        let text = td.textContent.replace(/\$/g, '').trim();
        rowData.push('"' + text + '"');
      });
      if (rowData.length) {
        csv.push(rowData.join(','));
      }
    });
    
    // Create and download CSV file
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'payment_status_<?php echo date('Y-m-d'); ?>.csv';
    a.click();
    window.URL.revokeObjectURL(url);
  }
  </script>
</body>
</html>