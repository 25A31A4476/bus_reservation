<?php
require_once 'config.php';

// Require login to access help desk
requireLogin();

$success = '';
$error = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_contact'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $user_id = $_SESSION['user_id'];
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } else {
        $query = "INSERT INTO contact_messages (name, email, subject, message, category, user_id) 
                  VALUES ('$name', '$email', '$subject', '$message', '$category', '$user_id')";
        
        if (mysqli_query($conn, $query)) {
            $success = "Your message has been sent successfully. Our support team will respond within 24 hours.";
        } else {
            $error = "Failed to send message: " . mysqli_error($conn);
        }
    }
}

// Handle chat initiation
if (isset($_POST['start_chat'])) {
    $session_id = uniqid('chat_', true);
    $user_name = mysqli_real_escape_string($conn, $_SESSION['username']);
    $user_email = mysqli_real_escape_string($conn, $_SESSION['email']);
    
    $query = "INSERT INTO chat_sessions (session_id, user_id, user_name, user_email, status) 
              VALUES ('$session_id', '{$_SESSION['user_id']}', '$user_name', '$user_email', 'waiting')";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['chat_session'] = $session_id;
        // In a real app, you would redirect to chat page
        $success = "Connecting you to a support agent. Please wait...";
    }
}

// Fetch FAQs from database
$faq_query = "SELECT * FROM faqs WHERE is_active = TRUE ORDER BY faq_order ASC";
$faq_result = mysqli_query($conn, $faq_query);

// Fetch support categories
$categories_query = "SELECT * FROM support_categories WHERE is_active = TRUE ORDER BY id ASC";
$categories_result = mysqli_query($conn, $categories_query);

// Get user's recent contact messages
$user_messages_query = "SELECT * FROM contact_messages 
                        WHERE user_id = '{$_SESSION['user_id']}' 
                        ORDER BY created_at DESC 
                        LIMIT 5";
$user_messages_result = mysqli_query($conn, $user_messages_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BusFlow · Help Desk</title>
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

    .availability-badge {
      background: #28a745;
      color: white;
      padding: 0.5rem 1.5rem;
      border-radius: 50px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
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

    .help-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 2rem;
      margin: 2rem 0;
    }

    .help-card {
      background: #f8faff;
      border-radius: 1.8rem;
      padding: 2rem 1.5rem;
      text-align: center;
      transition: 0.2s;
      cursor: pointer;
      border: 1px solid transparent;
    }

    .help-card:hover {
      transform: translateY(-5px);
      border-color: #ffb700;
      box-shadow: 0 15px 30px rgba(255, 183, 0, 0.1);
    }

    .help-icon {
      font-size: 3rem;
      color: #ffb700;
      margin-bottom: 1rem;
    }

    .help-card h3 {
      color: #00337e;
      margin-bottom: 0.5rem;
    }

    .help-card p {
      color: #4a5568;
      font-size: 0.95rem;
    }

    .chat-section {
      background: linear-gradient(135deg, #002b6a, #004b9a);
      border-radius: 2rem;
      padding: 2rem;
      margin: 2rem 0;
      color: white;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .chat-btn {
      background: #ffb700;
      color: #002b6a;
      border: none;
      padding: 1rem 2.5rem;
      border-radius: 50px;
      font-weight: 700;
      font-size: 1.1rem;
      cursor: pointer;
      transition: transform 0.2s;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    .chat-btn:hover {
      transform: scale(1.05);
    }

    .faq-section {
      background: #eef3fa;
      border-radius: 2rem;
      padding: 2rem;
      margin: 2rem 0;
    }

    .faq-item {
      border-bottom: 1px solid #cbd5e1;
      padding: 1rem 0;
    }

    .faq-question {
      font-weight: 700;
      color: #00337e;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .faq-answer {
      margin-top: 0.5rem;
      color: #4a5568;
      display: none;
      padding-left: 1rem;
    }

    .faq-item.active .faq-answer {
      display: block;
    }

    .faq-item.active .faq-question i {
      transform: rotate(180deg);
    }

    .contact-section {
      margin: 2rem 0;
    }

    .contact-tabs {
      display: flex;
      gap: 1rem;
      margin-bottom: 2rem;
      flex-wrap: wrap;
    }

    .tab-btn {
      padding: 0.8rem 2rem;
      border: none;
      background: #eef3fa;
      border-radius: 50px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
    }

    .tab-btn.active {
      background: #ffb700;
      color: #002b6a;
    }

    .tab-content {
      display: none;
    }

    .tab-content.active {
      display: block;
    }

    .contact-form {
      background: #f8faff;
      border-radius: 2rem;
      padding: 2rem;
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

    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 60px;
      font-size: 1rem;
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
      font-size: 1.1rem;
      cursor: pointer;
      transition: background 0.3s;
    }

    .submit-btn:hover {
      background: #002b6a;
    }

    .messages-list {
      background: #f8faff;
      border-radius: 2rem;
      padding: 2rem;
    }

    .message-item {
      background: white;
      border-radius: 1rem;
      padding: 1.2rem;
      margin-bottom: 1rem;
      border-left: 4px solid #ffb700;
    }

    .message-header {
      display: flex;
      justify-content: space-between;
      margin-bottom: 0.5rem;
      color: #4a5568;
      font-size: 0.9rem;
    }

    .message-subject {
      font-weight: 700;
      color: #00337e;
    }

    .message-status {
      padding: 0.2rem 1rem;
      border-radius: 30px;
      font-size: 0.8rem;
      font-weight: 600;
    }

    .status-new { background: #f8d7da; color: #721c24; }
    .status-in_progress { background: #fff3cd; color: #856404; }
    .status-resolved { background: #d4edda; color: #155724; }

    .contact-info {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      justify-content: center;
      margin-top: 2rem;
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      background: white;
      padding: 1rem 2rem;
      border-radius: 60px;
      box-shadow: 0 5px 10px rgba(0,0,0,0.05);
      transition: transform 0.2s;
    }

    .contact-item:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .support-time {
      background: #d4edda;
      border-radius: 1rem;
      padding: 1rem;
      margin-top: 2rem;
      text-align: center;
      font-weight: 600;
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
      <a href="grievance.php" class="nav-btn"><i class="fas fa-exclamation-circle"></i> Grievances</a>
      <a href="helpdesk.php" class="nav-btn active"><i class="fas fa-headset"></i> Help Desk</a>
      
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
          <i class="fas fa-headset"></i>
          <h2>Help Desk & Support</h2>
        </div>
        <div class="availability-badge">
          <i class="fas fa-circle" style="font-size: 0.8rem;"></i> 24/7 Support Available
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

      <!-- Support Categories Grid -->
      <div class="help-grid">
        <?php while($category = mysqli_fetch_assoc($categories_result)): ?>
          <div class="help-card" onclick="openContactForm('<?php echo $category['name']; ?>')">
            <div class="help-icon"><i class="fas <?php echo $category['icon']; ?>"></i></div>
            <h3><?php echo htmlspecialchars($category['name']); ?></h3>
            <p><?php echo htmlspecialchars($category['description']); ?></p>
          </div>
        <?php endwhile; ?>
      </div>

      <!-- Live Chat Section -->
      <div class="chat-section">
        <div>
          <h3 style="margin-bottom: 0.5rem;"><i class="fas fa-comment-dots"></i> Need immediate help?</h3>
          <p>Chat with our support agents for instant assistance</p>
        </div>
        <form method="POST" action="">
          <button type="submit" name="start_chat" class="chat-btn">
            <i class="fas fa-comment"></i> Start Live Chat
          </button>
        </form>
      </div>

      <!-- FAQ Section -->
      <div class="faq-section">
        <h3 style="margin-bottom: 1.5rem; color: #00337e;">
          <i class="fas fa-question-circle"></i> Frequently Asked Questions
        </h3>
        
        <?php while($faq = mysqli_fetch_assoc($faq_result)): ?>
          <div class="faq-item">
            <div class="faq-question" onclick="toggleFAQ(this)">
              <?php echo htmlspecialchars($faq['question']); ?>
              <i class="fas fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
              <?php echo htmlspecialchars($faq['answer']); ?>
            </div>
          </div>
        <?php endwhile; ?>
      </div>

      <!-- Contact Section with Tabs -->
      <div class="contact-section">
        <div class="contact-tabs">
          <button class="tab-btn active" onclick="switchTab('contact')">Contact Us</button>
          <button class="tab-btn" onclick="switchTab('messages')">My Messages</button>
        </div>

        <!-- Contact Form Tab -->
        <div id="contact-tab" class="tab-content active">
          <div class="contact-form">
            <h4 style="margin-bottom: 1.5rem; color: #00337e;">Send us a message</h4>
            <form method="POST" action="">
              <div class="form-group">
                <label>Your Name *</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required>
              </div>
              
              <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['email']); ?>" required>
              </div>
              
              <div class="form-group">
                <label>Category</label>
                <select name="category">
                  <option value="booking">Booking Issue</option>
                  <option value="payment">Payment Issue</option>
                  <option value="travel">Travel Information</option>
                  <option value="technical">Technical Support</option>
                  <option value="baggage">Baggage Issue</option>
                  <option value="other">Other</option>
                </select>
              </div>
              
              <div class="form-group">
                <label>Subject *</label>
                <input type="text" name="subject" required>
              </div>
              
              <div class="form-group">
                <label>Message *</label>
                <textarea name="message" required></textarea>
              </div>
              
              <button type="submit" name="submit_contact" class="submit-btn">
                <i class="fas fa-paper-plane"></i> Send Message
              </button>
            </form>
          </div>
        </div>

        <!-- My Messages Tab -->
        <div id="messages-tab" class="tab-content">
          <div class="messages-list">
            <h4 style="margin-bottom: 1.5rem; color: #00337e;">Your Recent Messages</h4>
            
            <?php if (mysqli_num_rows($user_messages_result) > 0): ?>
              <?php while($msg = mysqli_fetch_assoc($user_messages_result)): ?>
                <div class="message-item">
                  <div class="message-header">
                    <span><i class="far fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?></span>
                    <span class="message-status status-<?php echo $msg['status']; ?>">
                      <?php echo ucwords(str_replace('_', ' ', $msg['status'])); ?>
                    </span>
                  </div>
                  <div class="message-subject">
                    <?php echo htmlspecialchars($msg['subject']); ?>
                  </div>
                  <div style="margin: 0.5rem 0; color: #4a5568;">
                    <?php echo htmlspecialchars(substr($msg['message'], 0, 100)) . '...'; ?>
                  </div>
                  <div style="font-size: 0.85rem; color: #6c757d;">
                    <i class="fas fa-tag"></i> <?php echo ucfirst($msg['category']); ?>
                  </div>
                </div>
              <?php endwhile; ?>
            <?php else: ?>
              <div style="text-align: center; padding: 3rem; color: #6c757d;">
                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                <p>No messages yet</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Contact Information -->
      <div class="contact-info">
        <div class="contact-item">
          <i class="fas fa-phone" style="color: #00337e;"></i>
          <span>1800-123-4567 (Toll Free)</span>
        </div>
        <div class="contact-item">
          <i class="fas fa-envelope" style="color: #00337e;"></i>
          <span>support@busflow.com</span>
        </div>
        <div class="contact-item">
          <i class="fas fa-comment" style="color: #00337e;"></i>
          <span>Live Chat (24/7)</span>
        </div>
        <div class="contact-item">
          <i class="fas fa-whatsapp" style="color: #25D366;"></i>
          <span>+1 234-567-8900</span>
        </div>
      </div>

      <!-- Support Time -->
      <div class="support-time">
        <i class="fas fa-clock"></i> Customer Support Available 24/7 · Average response time: 
        <strong>5 minutes</strong> for chat, <strong>2 hours</strong> for email
      </div>
    </div>
  </div>

  <footer>
    <i class="fas fa-bus"></i> BusFlow Reservation System © 2025
  </footer>

  <script>
  // Toggle FAQ answers
  function toggleFAQ(element) {
    const faqItem = element.parentElement;
    faqItem.classList.toggle('active');
  }

  // Switch between tabs
  function switchTab(tabName) {
    // Update tab buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
      btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Update tab content
    document.querySelectorAll('.tab-content').forEach(content => {
      content.classList.remove('active');
    });
    
    if (tabName === 'contact') {
      document.getElementById('contact-tab').classList.add('active');
    } else {
      document.getElementById('messages-tab').classList.add('active');
    }
  }

  // Open contact form with pre-selected category
  function openContactForm(category) {
    switchTab('contact');
    const categorySelect = document.querySelector('select[name="category"]');
    if (categorySelect) {
      const option = Array.from(categorySelect.options).find(opt => 
        opt.text.toLowerCase().includes(category.toLowerCase())
      );
      if (option) {
        categorySelect.value = option.value;
      }
    }
  }

  // Auto-expand first FAQ item
  document.addEventListener('DOMContentLoaded', function() {
    const firstFaq = document.querySelector('.faq-item');
    if (firstFaq) {
      firstFaq.classList.add('active');
    }
  });
  </script>
</body>
</html>