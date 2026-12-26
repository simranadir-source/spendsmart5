<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user ID
$user_id = $_SESSION['user_id'];

// Get selected month from query parameter or default to current month
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Fetch available months with data for this user from both income and expense tables
$income_months_query = "SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') as month 
                       FROM income 
                       WHERE userid = ?";
$expense_months_query = "SELECT DISTINCT DATE_FORMAT(expensedate, '%Y-%m') as month 
                        FROM expense 
                        WHERE userid = ?";

$stmt_income = $pdo->prepare($income_months_query);
$stmt_income->execute([$user_id]);
$income_months = $stmt_income->fetchAll(PDO::FETCH_ASSOC);

$stmt_expense = $pdo->prepare($expense_months_query);
$stmt_expense->execute([$user_id]);
$expense_months = $stmt_expense->fetchAll(PDO::FETCH_ASSOC);

// Combine and deduplicate months
$all_months = array_merge(
    array_column($income_months, 'month'),
    array_column($expense_months, 'month')
);
$available_months = array_unique($all_months);
rsort($available_months); // Sort descending (newest first)

// Fetch income data for selected month
$income_query = "SELECT COALESCE(SUM(amount), 0) as total_income 
                FROM income 
                WHERE userid = ? 
                AND DATE_FORMAT(date, '%Y-%m') = ?";
$stmt = $pdo->prepare($income_query);
$stmt->execute([$user_id, $selected_month]);
$income_data = $stmt->fetch(PDO::FETCH_ASSOC);
$total_income = $income_data['total_income'];

// Fetch expense data for selected month
$expense_query = "SELECT COALESCE(SUM(expenseamount), 0) as total_expense 
                 FROM expense 
                 WHERE userid = ? 
                 AND DATE_FORMAT(expensedate, '%Y-%m') = ?";
$stmt = $pdo->prepare($expense_query);
$stmt->execute([$user_id, $selected_month]);
$expense_data = $stmt->fetch(PDO::FETCH_ASSOC);
$total_expense = $expense_data['total_expense'];

$remaining_amount = $total_income - $total_expense;

// Fetch daily expense data for the selected month
$daily_query = "SELECT DATE(expensedate) as day, SUM(expenseamount) as daily_total 
               FROM expense 
               WHERE userid = ? 
               AND DATE_FORMAT(expensedate, '%Y-%m') = ? 
               GROUP BY DATE(expensedate) 
               ORDER BY day";
$stmt = $pdo->prepare($daily_query);
$stmt->execute([$user_id, $selected_month]);
$daily_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch income by category for the selected month
$income_categories_query = "SELECT category, SUM(amount) as total 
                           FROM income 
                           WHERE userid = ? 
                           AND DATE_FORMAT(date, '%Y-%m') = ? 
                           GROUP BY category";
$stmt = $pdo->prepare($income_categories_query);
$stmt->execute([$user_id, $selected_month]);
$income_by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch expense by category for the selected month
$expense_categories_query = "SELECT expensecategory as category, SUM(expenseamount) as total 
                            FROM expense 
                            WHERE userid = ? 
                            AND DATE_FORMAT(expensedate, '%Y-%m') = ? 
                            GROUP BY expensecategory";
$stmt = $pdo->prepare($expense_categories_query);
$stmt->execute([$user_id, $selected_month]);
$expense_by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format month for display
$display_month = date('F Y', strtotime($selected_month . '-01'));

// Handle PDF generation
if (isset($_POST['generate_pdf'])) {
    generateSimplePDF($display_month, $total_income, $total_expense, $remaining_amount, $income_by_category, $expense_by_category, $daily_expenses, $selected_month);
    exit();
}
function generateSimplePDF($display_month, $total_income, $total_expense, $remaining_amount, $income_by_category, $expense_by_category, $daily_expenses, $selected_month) {
    // Create modern HTML report content
    $report_content = '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>SpendSmart Report - ' . $display_month . '</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                padding: 40px 20px;
                color: #333;
            }
            
            .report-container {
                max-width: 1000px;
                margin: 0 auto;
                background: white;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                overflow: hidden;
            }
            
            .report-header {
                background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
                color: white;
                padding: 40px;
                text-align: center;
                position: relative;
            }
            
            .report-header::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url("data:image/svg+xml,%3Csvg width="40" height="40" viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="%23ffffff" fill-opacity="0.1"%3E%3Cpath d="m0 40l40-40h-40v40zm40 0v-40h-40l40 40z"/%3E%3C/g%3E%3C/svg%3E");
            }
            
            .logo {
                font-size: 2.5rem;
                font-weight: 800;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 15px;
            }
            
            .logo-icon {
                width: 50px;
                height: 50px;
                background: rgba(255, 255, 255, 0.2);
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.5rem;
            }
            
            .report-title {
                font-size: 1.2rem;
                opacity: 0.9;
                margin-bottom: 20px;
            }
            
            .report-date {
                background: rgba(255, 255, 255, 0.2);
                padding: 10px 20px;
                border-radius: 25px;
                display: inline-block;
                font-weight: 600;
            }
            
            .report-body {
                padding: 40px;
            }
            
            .summary-cards {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 40px;
            }
            
            .summary-card {
                background: #f8fafc;
                padding: 25px;
                border-radius: 15px;
                text-align: center;
                border: 1px solid #e2e8f0;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            
            .summary-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            }
            
            .summary-icon {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 15px;
                font-size: 1.5rem;
            }
            
            .income .summary-icon { background: #dcfce7; color: #16a34a; }
            .expense .summary-icon { background: #fee2e2; color: #dc2626; }
            .remaining .summary-icon { background: #dbeafe; color: #2563eb; }
            
            .summary-label {
                font-size: 0.9rem;
                color: #64748b;
                margin-bottom: 8px;
                font-weight: 600;
            }
            
            .summary-value {
                font-size: 1.8rem;
                font-weight: 800;
                margin-bottom: 5px;
            }
            
            .income .summary-value { color: #16a34a; }
            .expense .summary-value { color: #dc2626; }
            .remaining .summary-value { color: #2563eb; }
            
            .section {
                margin-bottom: 40px;
            }
            
            .section-title {
                font-size: 1.4rem;
                font-weight: 700;
                color: #1e293b;
                margin-bottom: 25px;
                padding-bottom: 10px;
                border-bottom: 2px solid #e2e8f0;
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .section-title i {
                color: #8b5cf6;
            }
            
            .category-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                gap: 30px;
            }
            
            .category-list {
                background: #f8fafc;
                border-radius: 15px;
                padding: 25px;
                border: 1px solid #e2e8f0;
            }
            
            .category-item {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 0;
                border-bottom: 1px solid #e2e8f0;
            }
            
            .category-item:last-child {
                border-bottom: none;
            }
            
            .category-info {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            
            .category-icon {
                width: 40px;
                height: 40px;
                border-radius: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1rem;
            }
            
            .income-category .category-icon { background: #dcfce7; color: #16a34a; }
            .expense-category .category-icon { background: #fee2e2; color: #dc2626; }
            
            .category-name {
                font-weight: 600;
                color: #1e293b;
            }
            
            .category-amount {
                font-weight: 700;
                text-align: right;
            }
            
            .category-percentage {
                font-size: 0.85rem;
                color: #64748b;
                margin-top: 3px;
            }
            
            .daily-expenses-table {
                width: 100%;
                border-collapse: collapse;
                background: #f8fafc;
                border-radius: 15px;
                overflow: hidden;
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            }
            
            .daily-expenses-table th {
                background: #8b5cf6;
                color: white;
                padding: 15px 20px;
                text-align: left;
                font-weight: 600;
            }
            
            .daily-expenses-table td {
                padding: 15px 20px;
                border-bottom: 1px solid #e2e8f0;
            }
            
            .daily-expenses-table tr:last-child td {
                border-bottom: none;
            }
            
            .daily-expenses-table tr:hover {
                background: rgba(139, 92, 246, 0.05);
            }
            
            .date-cell {
                font-weight: 600;
                color: #1e293b;
            }
            
            .amount-cell {
                font-weight: 700;
                color: #dc2626;
                text-align: right;
            }
            
            .no-data {
                text-align: center;
                padding: 40px;
                color: #64748b;
                background: #f8fafc;
                border-radius: 15px;
                border: 2px dashed #e2e8f0;
            }
            
            .no-data i {
                font-size: 3rem;
                margin-bottom: 15px;
                color: #cbd5e1;
            }
            
            .report-footer {
                background: #1e293b;
                color: white;
                padding: 30px 40px;
                text-align: center;
            }
            
            .footer-text {
                opacity: 0.8;
                margin-bottom: 5px;
            }
            
            @media (max-width: 768px) {
                body {
                    padding: 20px 10px;
                }
                
                .report-header {
                    padding: 30px 20px;
                }
                
                .report-body {
                    padding: 30px 20px;
                }
                
                .summary-cards {
                    grid-template-columns: 1fr;
                }
                
                .category-grid {
                    grid-template-columns: 1fr;
                }
                
                .logo {
                    font-size: 2rem;
                }
            }
        </style>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>
    <body>
        <div class="report-container">
            <div class="report-header">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <span>SpendSmart</span>
                </div>
                <div class="report-title">Financial Analysis Report</div>
                <div class="report-date">
                    <i class="far fa-calendar-alt me-2"></i>' . $display_month . ' | Generated on ' . date('F j, Y g:i A') . '
                </div>
            </div>
            
            <div class="report-body">
                <!-- Financial Summary -->
                <div class="summary-cards">
                    <div class="summary-card income">
                        <div class="summary-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="summary-label">TOTAL INCOME</div>
                        <div class="summary-value">PKR ' . number_format($total_income, 2) . '</div>
                        <div class="summary-trend">Monthly Revenue</div>
                    </div>
                    
                    <div class="summary-card expense">
                        <div class="summary-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="summary-label">TOTAL EXPENSES</div>
                        <div class="summary-value">PKR ' . number_format($total_expense, 2) . '</div>
                        <div class="summary-trend">Monthly Spending</div>
                    </div>
                    
                    <div class="summary-card remaining">
                        <div class="summary-icon">
                            <i class="fas fa-piggy-bank"></i>
                        </div>
                        <div class="summary-label">REMAINING AMOUNT</div>
                        <div class="summary-value">PKR ' . number_format($remaining_amount, 2) . '</div>
                        <div class="summary-trend">Available Balance</div>
                    </div>
                </div>
                
                <!-- Category Breakdown -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-chart-pie"></i>
                        Category Breakdown
                    </h2>
                    <div class="category-grid">
                        <!-- Income Categories -->
                        <div class="category-list">
                            <h3 style="color: #16a34a; margin-bottom: 20px; font-size: 1.1rem;">
                                <i class="fas fa-arrow-up me-2"></i>Income Sources
                            </h3>';
    
    if (!empty($income_by_category)) {
        foreach ($income_by_category as $category) {
            $percentage = ($total_income > 0) ? round(($category['total'] / $total_income) * 100, 1) : 0;
            $icons = [
                'salary' => 'fa-briefcase',
                'allowance' => 'fa-gift',
                'freelancing' => 'fa-laptop-code',
                'bonus' => 'fa-star',
                'other' => 'fa-ellipsis-h'
            ];
            $icon = $icons[$category['category']] ?? 'fa-money-bill';
            
            $report_content .= '
                            <div class="category-item income-category">
                                <div class="category-info">
                                    <div class="category-icon">
                                        <i class="fas ' . $icon . '"></i>
                                    </div>
                                    <div>
                                        <div class="category-name">' . ucfirst($category['category']) . '</div>
                                        <div class="category-percentage">' . $percentage . '% of total</div>
                                    </div>
                                </div>
                                <div class="category-amount" style="color: #16a34a;">
                                    PKR ' . number_format($category['total'], 2) . '
                                </div>
                            </div>';
        }
    } else {
        $report_content .= '
                            <div class="no-data">
                                <i class="fas fa-coins"></i>
                                <div>No income recorded for this month</div>
                            </div>';
    }
    
    $report_content .= '
                        </div>
                        
                        <!-- Expense Categories -->
                        <div class="category-list">
                            <h3 style="color: #dc2626; margin-bottom: 20px; font-size: 1.1rem;">
                                <i class="fas fa-arrow-down me-2"></i>Expense Categories
                            </h3>';
    
    if (!empty($expense_by_category)) {
        foreach ($expense_by_category as $category) {
            $percentage = ($total_expense > 0) ? round(($category['total'] / $total_expense) * 100, 1) : 0;
            $icons = [
                'health' => 'fa-heartbeat',
                'education' => 'fa-graduation-cap',
                'food' => 'fa-utensils',
                'rent' => 'fa-home',
                'transport' => 'fa-car',
                'shopping' => 'fa-shopping-bag',
                'other' => 'fa-ellipsis-h'
            ];
            $icon = $icons[$category['category']] ?? 'fa-receipt';
            
            $report_content .= '
                            <div class="category-item expense-category">
                                <div class="category-info">
                                    <div class="category-icon">
                                        <i class="fas ' . $icon . '"></i>
                                    </div>
                                    <div>
                                        <div class="category-name">' . ucfirst($category['category']) . '</div>
                                        <div class="category-percentage">' . $percentage . '% of total</div>
                                    </div>
                                </div>
                                <div class="category-amount" style="color: #dc2626;">
                                    PKR ' . number_format($category['total'], 2) . '
                                </div>
                            </div>';
        }
    } else {
        $report_content .= '
                            <div class="no-data">
                                <i class="fas fa-receipt"></i>
                                <div>No expenses recorded for this month</div>
                            </div>';
    }
    
    $report_content .= '
                        </div>
                    </div>
                </div>
                
                <!-- Daily Expenses -->
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-calendar-day"></i>
                        Daily Expenses - ' . $display_month . '
                    </h2>';
    
    if (!empty($daily_expenses)) {
        $report_content .= '
                    <table class="daily-expenses-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th style="text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>';
        
        foreach ($daily_expenses as $expense) {
            $report_content .= '
                            <tr>
                                <td class="date-cell">
                                    <i class="far fa-calendar me-2"></i>
                                    ' . date('F j, Y', strtotime($expense['day'])) . '
                                </td>
                                <td class="amount-cell">
                                    PKR ' . number_format($expense['daily_total'], 2) . '
                                </td>
                            </tr>';
        }
        
        $report_content .= '
                        </tbody>
                    </table>';
    } else {
        $report_content .= '
                    <div class="no-data">
                        <i class="fas fa-chart-line"></i>
                        <h3>No Expense Data</h3>
                        <p>No daily expenses recorded for ' . $display_month . '</p>
                    </div>';
    }
    
    $report_content .= '
                </div>
            </div>
            
            <div class="report-footer">
                <div class="footer-text">Generated by SpendSmart - Your Personal Finance Manager</div>
                <div class="footer-text">Report ID: ' . uniqid() . ' | Confidential</div>
            </div>
        </div>
    </body>
    </html>';
    
    // Set headers for HTML file download
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="SpendSmart-Report-' . $selected_month . '.html"');
    header('Content-Length: ' . strlen($report_content));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output the content
    echo $report_content;
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpendSmart - Financial Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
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
        
        .logo-container {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--gradient);
            box-shadow: var(--glow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .logo-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient-hover);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }

        .navbar-brand:hover .logo-container::before {
            left: 0;
        }
        
        .logo-icon {
            color: white;
            font-size: 1.3rem;
            font-weight: 900;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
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

        /* Active nav link for current page */
        .nav-link.active {
            background: var(--gradient);
            box-shadow: var(--glow);
        }

        /* User Welcome Styles */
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
        
        /* Report Page Styles */
        .report-section {
            padding: 150px 0 100px;
            min-height: 100vh;
        }
        
        .month-selector {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(139, 92, 246, 0.4);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .month-btn {
            background: rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.4);
            color: var(--white);
            padding: 10px 20px;
            border-radius: 15px;
            margin: 5px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .month-btn:hover, .month-btn.active {
            background: var(--gradient);
            transform: translateY(-3px);
            box-shadow: var(--glow);
            color: white;
        }
        
        .summary-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(139, 92, 246, 0.4);
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(139, 92, 246, 0.3);
        }
        
        .summary-value {
            font-size: 2.5rem;
            font-weight: 800;
            margin: 15px 0;
        }
        
        .income-value {
            color: #10b981;
        }
        
        .expense-value {
            color: #ef4444;
        }
        
        .remaining-value {
            color: #3b82f6;
        }
        
        .daily-expenses, .category-breakdown {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(139, 92, 246, 0.4);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .expense-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .expense-item:last-child {
            border-bottom: none;
        }
        
        .category-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .category-item:last-child {
            border-bottom: none;
        }
        
        .category-name {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .category-icon {
            width: 40px;
            height: 40px;
            background: rgba(139, 92, 246, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-download {
            background: var(--gradient);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
        }
        
        .btn-download:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(139, 92, 246, 0.5);
        }
        
        .no-data {
            text-align: center;
            padding: 50px 0;
            color: var(--light-text);
        }
        
        .progress {
            height: 8px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .progress-bar {
            border-radius: 10px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .report-section {
                padding: 130px 0 50px;
            }
            
            .summary-value {
                font-size: 2rem;
            }
            
            .month-btn {
                padding: 8px 15px;
                font-size: 0.9rem;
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
                <a class="nav-link" href="track.php">
                    <i class="fas fa-chart-line me-2"></i>Track
                </a>
                <a class="nav-link active" href="report.php">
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
    <!-- Report Section -->
    <section class="report-section">
        <div class="container">
            <h1 class="text-center mb-5" data-aos="fade-up" style="color: white !important;">
                <i class="fas fa-chart-bar me-3"></i>Financial Reports
            </h1>
            
            <!-- Month Selector -->
            <div class="month-selector" data-aos="fade-up" data-aos-delay="200">
                <h4 class="mb-4" style="color: white !important;">Select Month</h4>
                <div class="d-flex flex-wrap">
                    <?php if (empty($available_months)): ?>
                        <p class="text-center w-100" style="color: var(--light-text);">No financial data available yet. Start recording your transactions to generate reports.</p>
                    <?php else: ?>
                        <?php foreach ($available_months as $month): ?>
                            <?php
                            $month_display = date('F Y', strtotime($month . '-01'));
                            $is_active = ($month == $selected_month) ? 'active' : '';
                            ?>
                            <a href="report.php?month=<?php echo $month; ?>" 
                               class="month-btn <?php echo $is_active; ?>">
                                <?php echo $month_display; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($available_months)): ?>
                <!-- Financial Summary -->
                <div class="row" data-aos="fade-up" data-aos-delay="300">
                    <div class="col-md-4">
                        <div class="summary-card text-center">
                            <i class="fas fa-money-bill-wave fa-3x" style="color: #10b981;"></i>
                            <h3 class="mt-3" style="color: white !important;">Total Income</h3>
                            <div class="summary-value income-value">PKR <?php echo number_format($total_income, 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card text-center">
                            <i class="fas fa-shopping-cart fa-3x" style="color: #ef4444;"></i>
                            <h3 class="mt-3" style="color: white !important;">Total Expenses</h3>
                            <div class="summary-value expense-value">PKR <?php echo number_format($total_expense, 2); ?></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-card text-center">
                            <i class="fas fa-piggy-bank fa-3x" style="color: #3b82f6;"></i>
                            <h3 class="mt-3" style="color: white !important;">Remaining Amount</h3>
                            <div class="summary-value remaining-value">PKR <?php echo number_format($remaining_amount, 2); ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Category Breakdown -->
                <div class="row" data-aos="fade-up" data-aos-delay="400">
                    <div class="col-md-6">
                        <div class="category-breakdown">
                            <h4 style="color: white !important; margin-bottom: 25px;">
                                <i class="fas fa-arrow-up text-success me-2"></i>Income by Category
                            </h4>
                            
                            <?php if (!empty($income_by_category)): ?>
                                <?php foreach ($income_by_category as $category): ?>
                                    <div class="category-item">
                                        <div class="category-name">
                                            <div class="category-icon">
                                                <?php
                                                $icons = [
                                                    'salary' => 'fa-briefcase',
                                                    'allowance' => 'fa-gift',
                                                    'freelancing' => 'fa-laptop-code',
                                                    'bonus' => 'fa-star',
                                                    'other' => 'fa-ellipsis-h'
                                                ];
                                                $icon = $icons[$category['category']] ?? 'fa-money-bill';
                                                ?>
                                                <i class="fas <?php echo $icon; ?> text-success"></i>
                                            </div>
                                            <span style="color: white !important; font-weight: 600;">
                                                <?php echo ucfirst($category['category']); ?>
                                            </span>
                                        </div>
                                        <div>
                                            <strong class="text-success">PKR <?php echo number_format($category['total'], 2); ?></strong>
                                            <?php if ($total_income > 0): ?>
                                                <div class="progress">
                                                    <div class="progress-bar bg-success" 
                                                         style="width: <?php echo ($category['total'] / $total_income) * 100; ?>%">
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-coins fa-2x mb-3" style="color: var(--light-purple);"></i>
                                    <p style="color: var(--light-text);">No income recorded for <?php echo $display_month; ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="category-breakdown">
                            <h4 style="color: white !important; margin-bottom: 25px;">
                                <i class="fas fa-arrow-down text-danger me-2"></i>Expenses by Category
                            </h4>
                            
                            <?php if (!empty($expense_by_category)): ?>
                                <?php foreach ($expense_by_category as $category): ?>
                                    <div class="category-item">
                                        <div class="category-name">
                                            <div class="category-icon">
                                                <?php
                                                $icons = [
                                                    'health' => 'fa-heartbeat',
                                                    'education' => 'fa-graduation-cap',
                                                    'food' => 'fa-utensils',
                                                    'rent' => 'fa-home',
                                                    'transport' => 'fa-car',
                                                    'shopping' => 'fa-shopping-bag',
                                                    'other' => 'fa-ellipsis-h'
                                                ];
                                                $icon = $icons[$category['category']] ?? 'fa-receipt';
                                                ?>
                                                <i class="fas <?php echo $icon; ?> text-danger"></i>
                                            </div>
                                            <span style="color: white !important; font-weight: 600;">
                                                <?php echo ucfirst($category['category']); ?>
                                            </span>
                                        </div>
                                        <div>
                                            <strong class="text-danger">PKR <?php echo number_format($category['total'], 2); ?></strong>
                                            <?php if ($total_expense > 0): ?>
                                                <div class="progress">
                                                    <div class="progress-bar bg-danger" 
                                                         style="width: <?php echo ($category['total'] / $total_expense) * 100; ?>%">
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-receipt fa-2x mb-3" style="color: var(--light-purple);"></i>
                                    <p style="color: var(--light-text);">No expenses recorded for <?php echo $display_month; ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Daily Expenses -->
                <div class="daily-expenses" data-aos="fade-up" data-aos-delay="500">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 style="color: white !important;">Daily Expenses - <?php echo $display_month; ?></h3>
                        <!-- PDF Download Form -->
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="generate_pdf" value="1">
                            <input type="hidden" name="month" value="<?php echo $selected_month; ?>">
                            <button type="submit" class="btn btn-download">
                                <i class="fas fa-download me-2"></i>Download PDF Report
                            </button>
                        </form>
                    </div>
                    
                    <?php if (!empty($daily_expenses)): ?>
                        <?php foreach ($daily_expenses as $expense): ?>
                            <div class="expense-item">
                                <div>
                                    <h5 style="color: white !important; margin: 0;">
                                        <?php echo date('F j, Y', strtotime($expense['day'])); ?>
                                    </h5>
                                </div>
                                <div>
                                    <span class="expense-value" style="font-weight: 700; font-size: 1.2rem; color: #ef4444;">
                                        PKR <?php echo number_format($expense['daily_total'], 2); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-chart-line fa-4x mb-3" style="color: var(--light-purple);"></i>
                            <h4 style="color: white !important;">No Expense Data</h4>
                            <p style="color: var(--light-text);">No expenses recorded for <?php echo $display_month; ?>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- No Data Message -->
                <div class="no-data" data-aos="fade-up">
                    <i class="fas fa-chart-bar fa-5x mb-4" style="color: var(--light-purple);"></i>
                    <h3 style="color: white !important;">No Financial Data Available</h3>
                    <p style="color: var(--light-text);">Start recording your income and expenses to generate financial reports.</p>
                    <a href="record.php" class="btn btn-download mt-3">
                        <i class="fas fa-plus-circle me-2"></i>Record Your First Transaction
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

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
                
                // Random properties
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

        $(document).ready(function() {
            createParticles();
            
            // Enhanced navbar scroll effect
            $(window).scroll(function() {
                if ($(window).scrollTop() > 50) {
                    $('.navbar').addClass('navbar-scrolled');
                } else {
                    $('.navbar').removeClass('navbar-scrolled');
                }
            });
        });
    </script>
</body>
</html>