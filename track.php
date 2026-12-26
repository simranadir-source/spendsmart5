<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get total income
$income_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_income FROM income WHERE userid = ?");
$income_stmt->execute([$user_id]);
$total_income = $income_stmt->fetch()['total_income'];

// Get total expense
$expense_stmt = $pdo->prepare("SELECT COALESCE(SUM(expenseamount), 0) as total_expense FROM expense WHERE userid = ?");
$expense_stmt->execute([$user_id]);
$total_expense = $expense_stmt->fetch()['total_expense'];

// Calculate remaining amount
$remaining = $total_income - $total_expense;

// Get income by category for bar chart
$income_by_category = $pdo->prepare("SELECT category, SUM(amount) as total FROM income WHERE userid = ? GROUP BY category");
$income_by_category->execute([$user_id]);
$income_data = $income_by_category->fetchAll();

// Get expense by category for pie chart
$expense_by_category = $pdo->prepare("SELECT expensecategory, SUM(expenseamount) as total FROM expense WHERE userid = ? GROUP BY expensecategory");
$expense_by_category->execute([$user_id]);
$expense_data = $expense_by_category->fetchAll();

// Get daily expenses for calendar
$daily_expenses = $pdo->prepare("SELECT expensedate, SUM(expenseamount) as daily_total FROM expense WHERE userid = ? GROUP BY expensedate ORDER BY expensedate");
$daily_expenses->execute([$user_id]);
$daily_data = $daily_expenses->fetchAll();

// Calculate average daily expense
$avg_daily_expense = 0;
if (count($daily_data) > 0) {
    $total_days = count($daily_data);
    $total_daily_expense = array_sum(array_column($daily_data, 'daily_total'));
    $avg_daily_expense = $total_daily_expense / $total_days;
}

// Calendar month navigation
$current_month = $_GET['month'] ?? date('Y-m');
$selected_date = $_GET['date'] ?? date('Y-m-d');

// Get previous and next months
$prev_month = date('Y-m', strtotime($current_month . ' -1 month'));
$next_month = date('Y-m', strtotime($current_month . ' +1 month'));

// Get expense details for selected date
$date_expenses = $pdo->prepare("SELECT expensecategory, expenseamount, expensedescription FROM expense WHERE userid = ? AND expensedate = ? ORDER BY expenseamount DESC");
$date_expenses->execute([$user_id, $selected_date]);
$date_expense_data = $date_expenses->fetchAll();

$selected_date_total = 0;
foreach ($date_expense_data as $expense) {
    $selected_date_total += $expense['expenseamount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --secondary-blue: #3b82f6;
            --accent-purple: #a855f7;
            --deep-purple: #7c3aed;
            --light-purple: #c4b5fd;
            --location-red: #ff4757;
            --dark-bg: #0f0f23;
            --darker-bg: #0a0a1a;
            --card-bg: #1a1a2e;
            --card-hover: #252547;
            --white: #ffffff;
            --light-text: #e2e8f0;
            --text-primary: #ffffff;
            --text-secondary: #f1f5f9;
            --gradient: linear-gradient(135deg, var(--primary-purple) 0%, var(--deep-purple) 100%);
            --gradient-hover: linear-gradient(135deg, var(--accent-purple) 0%, var(--primary-purple) 100%);
            --glow: 0 0 20px rgba(139, 92, 246, 0.5);
            --success-glow: 0 0 20px rgba(34, 197, 94, 0.5);
            --error-glow: 0 0 20px rgba(239, 68, 68, 0.5);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: var(--dark-bg);
            color: var(--text-primary);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Advanced Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: 
                radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(168, 85, 247, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(124, 58, 237, 0.15) 0%, transparent 50%);
        }

        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .particle {
            position: absolute;
            background: var(--gradient);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
            opacity: 0.3;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.3;
            }
            90% {
                opacity: 0.3;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }

        /* Navbar Styles */
        .navbar {
            background: rgba(10, 10, 26, 0.95) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(139, 92, 246, 0.4);
            padding: 1rem 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .navbar-scrolled {
            background: rgba(10, 10, 26, 0.98) !important;
            box-shadow: 0 4px 30px rgba(139, 92, 246, 0.3);
            padding: 0.5rem 0;
        }
        
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
            filter: drop-shadow(var(--glow));
        }

        .nav-link {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
            border-radius: 25px;
        }
        
        .nav-link:hover::before {
            left: 0;
        }
        
        .nav-link:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--glow);
        }

        /* Active nav link for track page */
        .nav-link.active {
            background: var(--gradient) !important;
            color: var(--white) !important;
            box-shadow: var(--glow);
            transform: translateY(-3px) scale(1.05);
        }

        .nav-link.active::before {
            display: none;
        }

        .user-welcome {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            background: rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.4);
            transition: all 0.3s ease;
        }

        .user-welcome:hover {
            background: rgba(139, 92, 246, 0.3);
            transform: translateY(-2px);
        }

        .logout-btn {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            background: rgba(255, 71, 87, 0.2);
            border: 1px solid rgba(255, 71, 87, 0.4);
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 71, 87, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 0 15px rgba(255, 71, 87, 0.4);
        }

        /* Enhanced Stats Cards */
        .stats-card {
            background: rgba(26, 26, 46, 0.8);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            margin-bottom: 2rem;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0%, 100% { 
                opacity: 1;
                transform: scaleX(1);
            }
            50% { 
                opacity: 0.8;
                transform: scaleX(1.02);
            }
        }

        .stats-card:hover {
            transform: translateY(-10px) scale(1.05);
            border-color: var(--primary-purple);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.3),
                var(--glow);
        }

        .stats-number {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .income-color { 
            color: #10b981;
            text-shadow: 0 0 20px rgba(16, 185, 129, 0.5);
        }
        .expense-color { 
            color: #ef4444;
            text-shadow: 0 0 20px rgba(239, 68, 68, 0.5);
        }
        .remaining-color { 
            color: #3b82f6;
            text-shadow: 0 0 20px rgba(59, 130, 246, 0.5);
        }

        .stats-card i {
            font-size: 3rem;
            margin-bottom: 1rem;
            transition: all 0.5s ease;
        }

        .stats-card:hover i {
            transform: scale(1.2) rotate(10deg);
        }

        /* Enhanced Chart Containers */
        .chart-container {
            background: rgba(26, 26, 46, 0.8);
            border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(139, 92, 246, 0.3);
            backdrop-filter: blur(20px);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .chart-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
        }

        .chart-container:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.3),
                var(--glow);
        }

        /* Enhanced Calendar */
        .calendar-section {
            background: rgba(26, 26, 46, 0.8);
            border-radius: 20px;
            padding: 2.5rem;
            border: 1px solid rgba(139, 92, 246, 0.3);
            backdrop-filter: blur(20px);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .calendar-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
        }

        .calendar-section:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.3),
                var(--glow);
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .month-navigation {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-arrow {
            background: rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.4);
            color: var(--white);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }

        .nav-arrow:hover {
            background: var(--gradient);
            transform: scale(1.1);
            box-shadow: var(--glow);
        }

        .current-month {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--white);
            min-width: 200px;
            text-align: center;
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
            margin-bottom: 2rem;
        }

        .calendar-day {
            padding: 15px 10px;
            text-align: center;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 2px solid transparent;
            background: rgba(255, 255, 255, 0.05);
            position: relative;
            overflow: hidden;
        }

        .calendar-day:hover {
            background: rgba(139, 92, 246, 0.2);
            transform: translateY(-3px) scale(1.05);
            border-color: rgba(139, 92, 246, 0.5);
        }

        .calendar-day.selected {
            background: var(--gradient);
            border-color: transparent;
            box-shadow: var(--glow);
            transform: translateY(-3px) scale(1.08);
        }

        .calendar-day.above-average {
            background: rgba(239, 68, 68, 0.3);
            border-color: rgba(239, 68, 68, 0.5);
        }

        .calendar-day.below-average {
            background: rgba(16, 185, 129, 0.3);
            border-color: rgba(16, 185, 129, 0.5);
        }

        .calendar-day-header {
            padding: 15px 10px;
            text-align: center;
            font-weight: 700;
            color: var(--primary-purple);
            background: rgba(139, 92, 246, 0.1);
            border-radius: 12px;
            font-size: 0.9rem;
        }

        /* Expense List */
        .expense-list {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid rgba(255, 255, 255, 0.1);
        }

        .expense-item {
            background: rgba(255, 255, 255, 0.07);
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-purple);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(10px);
        }

        .expense-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(10px) scale(1.02);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        /* Footer Styles */
        footer {
            background: var(--darker-bg);
            color: var(--white);
            padding: 50px 0;
            border-top: 1px solid rgba(139, 92, 246, 0.3);
            position: relative;
            margin-top: 4rem;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gradient);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .fade-in {
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) both;
        }

        /* Sparkle Effects */
        .sparkle {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: sparkle 2s infinite;
            pointer-events: none;
        }

        @keyframes sparkle {
            0%, 100% {
                opacity: 0;
                transform: scale(0) rotate(0deg);
            }
            50% {
                opacity: 1;
                transform: scale(1) rotate(180deg);
            }
        }

        /* Scroll Position Anchor */
        #calendar-section {
            scroll-margin-top: 120px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-number {
                font-size: 2.2rem;
            }
            
            .stats-card {
                padding: 2rem 1.5rem;
            }
            
            .chart-container,
            .calendar-section {
                padding: 2rem 1.5rem;
            }
            
            .calendar-day {
                padding: 10px 5px;
                font-size: 0.9rem;
            }
            
            .current-month {
                font-size: 1.1rem;
                min-width: 150px;
            }
            
            .container {
                padding-top: 100px;
            }

            #calendar-section {
                scroll-margin-top: 100px;
            }
        }
    </style>
</head>
<body>
    <!-- Advanced Animated Background -->
    <div class="bg-animation"></div>
    <div class="floating-particles" id="particles"></div>
    
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="spendsmart_logo_2-removebg-preview.png" 
                 alt="SpendSmart Logo" 
                 style="height: 40px; margin-right: 10px;
                        filter: brightness(0) saturate(100%) invert(24%) sepia(97%) saturate(2135%) hue-rotate(250deg) brightness(93%) contrast(93%);">
            <span style="color:#8b5cf6">SpendSmart</span>
        </a>

        <div class="navbar-nav ms-auto">
            <?php if(isset($_SESSION['user_id'])): ?>
                <!-- Show when user is logged in -->
                <a class="nav-link" href="record.php">
                    <i class="fas fa-plus-circle me-2"></i>Record
                </a>
                <a class="nav-link active" href="track.php">
                    <i class="fas fa-chart-line me-2"></i>Track
                </a>
                <a class="nav-link" href="report.php">
                    <i class="fas fa-chart-bar me-2"></i>Report
                </a>
                <a class="nav-link" href="generate_budget.php">
                    <i class="fas fa-calculator me-2"></i>Generate Budget
                </a>
                <span class="nav-link user-welcome">
                    <i class="fas fa-user me-2"></i>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a class="nav-link logout-btn" href="logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            <?php else: ?>
                <!-- Show when user is not logged in -->
                <a class="nav-link" href="record.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-plus-circle me-2"></i>Record
                </a>
                <a class="nav-link" href="track.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-chart-line me-2"></i>Track
                </a>
                <a class="nav-link" href="report.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-chart-bar me-2"></i>Report
                </a>
                <a class="nav-link" href="generate_budget.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-calculator me-2"></i>Generate Budget
                </a>
                <a class="nav-link" href="login.php">Login</a>
                <a class="nav-link" href="signup.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

    <div class="container" style="padding-top: 120px; min-height: 100vh;">
        <!-- Animated Header -->
        <div class="text-center mb-5 fade-in" data-aos="fade-down">
            <h1 class="display-4 fw-bold mb-3" style="
                background: linear-gradient(45deg, var(--primary-purple), var(--secondary-blue));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                text-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
            ">Track Your Finances</h1>
            <p class="lead text-light">Visualize your financial journey with interactive charts and insights</p>
        </div>

        <!-- Summary Cards -->
        <div class="row">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="stats-card">
                    <i class="fas fa-arrow-up income-color"></i>
                    <h3>Total Income</h3>
                    <div class="stats-number income-color">PKR <?php echo number_format($total_income, 2); ?></div>
                    <p class="text-light">Your total earnings</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="stats-card">
                    <i class="fas fa-arrow-down expense-color"></i>
                    <h3>Total Expense</h3>
                    <div class="stats-number expense-color">PKR <?php echo number_format($total_expense, 2); ?></div>
                    <p class="text-light">Your total spending</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="stats-card">
                    <i class="fas fa-wallet remaining-color"></i>
                    <h3>Remaining</h3>
                    <div class="stats-number remaining-color">PKR <?php echo number_format($remaining, 2); ?></div>
                    <p class="text-light">Available balance</p>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="row">
            <div class="col-md-6" data-aos="fade-right" data-aos-delay="400">
                <div class="chart-container">
                    <h3 class="text-center mb-4" style="color: white;">
                        <i class="fas fa-chart-bar me-2"></i>Income by Category
                    </h3>
                    <canvas id="incomeChart"></canvas>
                </div>
            </div>
            <div class="col-md-6" data-aos="fade-left" data-aos-delay="400">
                <div class="chart-container">
                    <h3 class="text-center mb-4" style="color: white;">
                        <i class="fas fa-chart-pie me-2"></i>Expense Distribution
                    </h3>
                    <canvas id="expenseChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Calendar View Section -->
        <div id="calendar-section" class="calendar-section" data-aos="fade-up" data-aos-delay="500">
            <div class="calendar-header">
                <h3 style="color: white;">
                    <i class="fas fa-calendar-alt me-2"></i>Calendar View
                </h3>
                <div class="month-navigation">
                    <a href="track.php?month=<?php echo $prev_month; ?>&date=<?php echo $selected_date; ?>#calendar-section" class="nav-arrow">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <div class="current-month">
                        <?php echo date('F Y', strtotime($current_month)); ?>
                    </div>
                    <a href="track.php?month=<?php echo $next_month; ?>&date=<?php echo $selected_date; ?>#calendar-section" class="nav-arrow">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
                <div class="legend">
                    <small class="me-3"><span style="color: #ef4444;">●</span> Above Average</small>
                    <small><span style="color: #10b981;">●</span> Below Average</small>
                </div>
            </div>
            
            <!-- Calendar Grid -->
            <div class="calendar-grid">
                <?php
                $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                foreach ($days as $day): 
                ?>
                    <div class="calendar-day-header"><?php echo $day; ?></div>
                <?php endforeach; ?>
                
                <?php
                // Create calendar view for the selected month
                $first_day = date('N', strtotime($current_month . '-01'));
                $days_in_month = date('t', strtotime($current_month . '-01'));
                
                // Fill empty days
                for ($i = 1; $i < $first_day; $i++) {
                    echo '<div class="calendar-day"></div>';
                }
                
                // Fill days of the month
                for ($day = 1; $day <= $days_in_month; $day++) {
                    $current_date = $current_month . '-' . sprintf('%02d', $day);
                    $is_selected = $current_date === $selected_date;
                    
                    // Find daily expense for this date
                    $daily_expense = 0;
                    $day_class = '';
                    foreach ($daily_data as $daily) {
                        if ($daily['expensedate'] === $current_date) {
                            $daily_expense = $daily['daily_total'];
                            $day_class = $daily_expense > $avg_daily_expense ? 'above-average' : 'below-average';
                            break;
                        }
                    }
                    
                    echo '<div class="calendar-day ' . $day_class . ($is_selected ? ' selected' : '') . '" 
                          data-date="' . $current_date . '">';
                    echo '<strong>' . $day . '</strong>';
                    if ($daily_expense > 0) {
                        echo '<br><small style="font-size: 0.7rem; opacity: 0.8;">PKR ' . number_format($daily_expense) . '</small>';
                    }
                    echo '</div>';
                }
                ?>
            </div>

            <!-- Selected Date Expenses -->
            <div class="expense-list">
                <h4 class="mb-4" style="color: white;">
                    <i class="fas fa-receipt me-2"></i>Expenses for <?php echo date('F j, Y', strtotime($selected_date)); ?>
                </h4>
                <div class="mb-4">
                    <strong style="font-size: 1.2rem; color: var(--primary-purple);">
                        Total: PKR <?php echo number_format($selected_date_total, 2); ?>
                    </strong>
                </div>
                
                <?php if (count($date_expense_data) > 0): ?>
                    <?php foreach ($date_expense_data as $expense): ?>
                        <div class="expense-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong style="color: white;"><?php echo ucfirst($expense['expensecategory']); ?></strong>
                                    <?php if (!empty($expense['expensedescription'])): ?>
                                        <br><small style="color: var(--light-text);"><?php echo htmlspecialchars($expense['expensedescription']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <div style="color: #ef4444; font-weight: 700; font-size: 1.1rem;">
                                    PKR <?php echo number_format($expense['expenseamount'], 2); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-receipt fa-3x mb-3" style="color: rgba(255,255,255,0.3);"></i>
                        <p style="color: rgba(255,255,255,0.5);">No expenses recorded for this date</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer data-aos="fade-up">
        <div class="container text-center">
            <p style="color: white !important; font-size: 1.1rem;">
                SpendSmart, Empowering your financial journey.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Create floating particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                const size = Math.random() * 8 + 2;
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 20 + 10;
                const animationDelay = Math.random() * 5;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.animationDuration = `${animationDuration}s`;
                particle.style.animationDelay = `${animationDelay}s`;
                
                particlesContainer.appendChild(particle);
            }
        }

        // Create sparkle effects
        function createSparkles() {
            const containers = document.querySelectorAll('.stats-card, .chart-container, .calendar-section');
            
            containers.forEach(container => {
                container.addEventListener('mouseenter', function(e) {
                    for (let i = 0; i < 3; i++) {
                        const sparkle = document.createElement('div');
                        sparkle.className = 'sparkle';
                        
                        const size = Math.random() * 4 + 2;
                        const left = Math.random() * 100;
                        const top = Math.random() * 100;
                        
                        sparkle.style.width = `${size}px`;
                        sparkle.style.height = `${size}px`;
                        sparkle.style.left = `${left}%`;
                        sparkle.style.top = `${top}%`;
                        
                        this.appendChild(sparkle);
                        
                        setTimeout(() => {
                            sparkle.remove();
                        }, 2000);
                    }
                });
            });
        }

        // Navbar scroll effect
        $(window).scroll(function() {
            if ($(window).scrollTop() > 50) {
                $('.navbar').addClass('navbar-scrolled');
            } else {
                $('.navbar').removeClass('navbar-scrolled');
            }
        });

        // Save scroll position before page reload
        let calendarSection = document.getElementById('calendar-section');
        let shouldScrollToCalendar = false;

        // Check if we should scroll to calendar section after page load
        if (window.location.hash === '#calendar-section') {
            shouldScrollToCalendar = true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            createSparkles();
            
            // Scroll to calendar section if needed
            if (shouldScrollToCalendar) {
                setTimeout(() => {
                    calendarSection.scrollIntoView({ behavior: 'smooth' });
                }, 100);
            }
            
            // Income Bar Chart
            const incomeCtx = document.getElementById('incomeChart').getContext('2d');
            const incomeChart = new Chart(incomeCtx, {
                type: 'bar',
                data: {
                    labels: [<?php echo implode(',', array_map(function($item) { return "'" . ucfirst($item['category']) . "'"; }, $income_data)); ?>],
                    datasets: [{
                        label: 'Income (PKR)',
                        data: [<?php echo implode(',', array_column($income_data, 'total')); ?>],
                        backgroundColor: [
                            '#8b5cf6', '#3b82f6', '#a855f7', '#6366f1', '#06b6d4'
                        ],
                        borderColor: [
                            '#7c3aed', '#2563eb', '#9333ea', '#4f46e5', '#0891b2'
                        ],
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(26, 26, 46, 0.9)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#8b5cf6',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    return `PKR ${context.parsed.y.toLocaleString()}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: 'rgba(255, 255, 255, 0.7)',
                                callback: function(value) {
                                    return 'PKR ' + value.toLocaleString();
                                }
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(255, 255, 255, 0.1)'
                            },
                            ticks: {
                                color: 'rgba(255, 255, 255, 0.7)'
                            }
                        }
                    }
                }
            });

            // Expense Pie Chart
            const expenseCtx = document.getElementById('expenseChart').getContext('2d');
            
            // Prepare data for pie chart including remaining amount
            const expenseLabels = [<?php echo implode(',', array_map(function($item) { return "'" . ucfirst($item['expensecategory']) . "'"; }, $expense_data)); ?>];
            const expenseValues = [<?php echo implode(',', array_column($expense_data, 'total')); ?>];
            
            // Add remaining amount to the pie chart
            if (<?php echo $remaining; ?> > 0) {
                expenseLabels.push('Remaining');
                expenseValues.push(<?php echo $remaining; ?>);
            }

            const expenseChart = new Chart(expenseCtx, {
                type: 'pie',
                data: {
                    labels: expenseLabels,
                    datasets: [{
                        data: expenseValues,
                        backgroundColor: [
                            '#ef4444', '#f59e0b', '#10b981', '#3b82f6', 
                            '#8b5cf6', '#ec4899', '#6b7280', '#22c55e'
                        ],
                        borderWidth: 2,
                        borderColor: 'rgba(26, 26, 46, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: 'rgba(255, 255, 255, 0.7)',
                                padding: 20,
                                usePointStyle: true,
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(26, 26, 46, 0.9)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#8b5cf6',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: PKR ${value.toLocaleString()} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });

            // Calendar date selection
            const calendarDays = document.querySelectorAll('.calendar-day[data-date]');
            calendarDays.forEach(day => {
                day.addEventListener('click', function() {
                    const date = this.getAttribute('data-date');
                    const currentMonth = '<?php echo $current_month; ?>';
                    // Add hash to maintain scroll position
                    window.location.href = `track.php?month=${currentMonth}&date=${date}#calendar-section`;
                });
            });
        });
    </script>
</body>
</html>