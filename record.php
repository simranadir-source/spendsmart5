<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle delete actions
if (isset($_GET['delete_income'])) {
    $income_id = $_GET['delete_income'];
    $stmt = $pdo->prepare("DELETE FROM income WHERE incomeid = ? AND userid = ?");
    if ($stmt->execute([$income_id, $user_id])) {
        // DELETE FROM MONGODB - FIXED FILTER
        deleteFromMongoDB('income', ['mysql_id' => (int)$income_id]); // Direct collection name
        $success = "Income record deleted successfully!";
    } else {
        $error = "Failed to delete income record.";
    }
}

if (isset($_GET['delete_expense'])) {
    $expense_id = $_GET['delete_expense'];
    $stmt = $pdo->prepare("DELETE FROM expense WHERE expenseid = ? AND userid = ?");
    if ($stmt->execute([$expense_id, $user_id])) {
        // DELETE FROM MONGODB - FIXED FILTER
        deleteFromMongoDB('expense', ['mysql_id' => (int)$expense_id]); // Direct collection name
        $success = "Expense record deleted successfully!";
    } else {
        $error = "Failed to delete expense record.";
    }
}

if ($_POST) {
    $user_id = $_SESSION['user_id'];
    $type = $_POST['type'];
    
    if ($type === 'income') {
        $amount = $_POST['amount'];
        $category = $_POST['category'];
        $date = date('Y-m-d');
        
        if ($amount <= 0) {
            $error = "Amount must be greater than 0";
        } else {
            $stmt = $pdo->prepare("INSERT INTO income (userid, amount, date, category) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $amount, $date, $category])) {
                $mysql_id = $pdo->lastInsertId();
                
                // SYNC TO MONGODB - FIXED COLLECTION NAME
                $mongoData = [
                    'mysql_id' => (int)$mysql_id,
                    'userid' => (int)$user_id,
                    'amount' => (float)$amount,
                    'category' => $category,
                    'date' => $date,
                    'type' => 'income',
                    'created_at' => date('Y-m-d H:i:s'),
                    'synced_to_mongo' => true
                ];
                syncToMongoDB('income', $mongoData); // Changed from 'transactions' to 'income'
                
                $success = "Income recorded successfully!";
            } else {
                $error = "Failed to record income. Please try again.";
            }
        }
    } elseif ($type === 'expense') {
        $amount = $_POST['expenseamount'];
        $category = $_POST['expensecategory'];
        $description = $_POST['expensedescription'] ?? '';
        $date = date('Y-m-d');
        
        $income_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total_income FROM income WHERE userid = ?");
        $income_stmt->execute([$user_id]);
        $total_income = $income_stmt->fetch()['total_income'];
        
        $expense_stmt = $pdo->prepare("SELECT COALESCE(SUM(expenseamount), 0) as total_expense FROM expense WHERE userid = ?");
        $expense_stmt->execute([$user_id]);
        $total_expense = $expense_stmt->fetch()['total_expense'];
        
        $remaining = $total_income - $total_expense;
        
        if ($amount <= 0) {
            $error = "Amount must be greater than 0";
        } elseif ($amount > $remaining) {
            $error = "Expense amount exceeds your remaining balance (PKR " . number_format($remaining, 2) . ")";
        } else {
            $stmt = $pdo->prepare("INSERT INTO expense (userid, expenseamount, expensedate, expensecategory, expensedescription) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $amount, $date, $category, $description])) {
                $mysql_id = $pdo->lastInsertId();
                
                // SYNC TO MONGODB - FIXED COLLECTION NAME
                $mongoData = [
                    'mysql_id' => (int)$mysql_id,
                    'userid' => (int)$user_id,
                    'expenseamount' => (float)$amount,
                    'expensecategory' => $category,
                    'expensedescription' => $description,
                    'expensedate' => $date,
                    'created_at' => date('Y-m-d H:i:s'),
                    'synced_to_mongo' => true
                ];
                syncToMongoDB('expense', $mongoData); // Changed from 'transactions' to 'expense'
                
                $success = "Expense recorded successfully!";
            } else {
                $error = "Failed to record expense. Please try again.";
            }
        }
    }
}

// Fetch recent income history
$income_history = $pdo->prepare("SELECT * FROM income WHERE userid = ? ORDER BY date DESC, incomeid DESC LIMIT 10");
$income_history->execute([$user_id]);
$recent_income = $income_history->fetchAll();

// Fetch recent expense history
$expense_history = $pdo->prepare("SELECT * FROM expense WHERE userid = ? ORDER BY expensedate DESC, expenseid DESC LIMIT 10");
$expense_history->execute([$user_id]);
$recent_expense = $expense_history->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        /* Navbar Styles (Same as index.php) */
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

        /* Active nav link for record page */
        .nav-link.active {
            background: var(--gradient) !important;
            color: var(--white) !important;
            box-shadow: var(--glow);
            transform: translateY(-3px) scale(1.05);
        }

        .nav-link.active::before {
            display: none;
        }

        /* Enhanced Type Selector */
        .type-selector {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 3rem;
            justify-content: center;
            position: relative;
        }

        .type-btn {
            padding: 1.2rem 2.5rem;
            border: 2px solid var(--primary-purple);
            background: transparent;
            color: var(--white);
            border-radius: 15px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .type-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }

        .type-btn.active {
            border-color: transparent;
            box-shadow: var(--glow);
            transform: translateY(-5px);
        }

        .type-btn.active::before {
            left: 0;
        }

        .type-btn:hover:not(.active) {
            background: rgba(139, 92, 246, 0.2);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
        }

        /* Enhanced Form Container */
        .form-container {
            background: rgba(26, 26, 46, 0.8);
            border-radius: 25px;
            padding: 3rem;
            border: 1px solid rgba(139, 92, 246, 0.4);
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            margin-bottom: 3rem;
            backdrop-filter: blur(20px);
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .form-container::before {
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

        .form-container:hover {
            transform: translateY(-10px) scale(1.01);
            border-color: var(--primary-purple);
            box-shadow: 
                0 30px 60px rgba(139, 92, 246, 0.3),
                var(--glow),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .form-group {
            margin-bottom: 2rem;
            position: relative;
        }

        .form-label {
            color: var(--light-text);
            font-weight: 700;
            margin-bottom: 0.75rem;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .form-label i {
            color: var(--primary-purple);
            transition: all 0.3s ease;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            color: var(--text-primary);
            padding: 1rem 1.5rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-size: 1rem;
            font-weight: 500;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--primary-purple);
            box-shadow: 
                0 0 0 4px rgba(139, 92, 246, 0.2),
                0 10px 20px rgba(139, 92, 246, 0.3);
            color: var(--text-primary);
            transform: translateY(-3px);
        }
        
        /* White placeholder color */
        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.7) !important;
            opacity: 1;
        }

        .form-control:focus::placeholder {
            color: rgba(255, 255, 255, 0.5) !important;
        }

        /* Enhanced Radio Group */
        .radio-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .radio-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 1.2rem 1.5rem;
            background: rgba(255, 255, 255, 0.08);
            border: 2px solid transparent;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-weight: 600;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .radio-label::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }

        .radio-label:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-3px) scale(1.05);
            border-color: rgba(139, 92, 246, 0.5);
            box-shadow: 0 10px 20px rgba(139, 92, 246, 0.2);
        }

        .radio-label.selected {
            border-color: transparent;
            box-shadow: var(--glow);
            transform: translateY(-5px) scale(1.08);
            color: var(--white);
        }

        .radio-label.selected::before {
            left: 0;
        }

        .radio-input {
            display: none;
        }

        /* Enhanced Buttons */
        .btn-primary {
            background: var(--gradient);
            border: none;
            border-radius: 15px;
            font-weight: 700;
            font-size: 1.1rem;
            padding: 1.2rem 2rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            width: 100%;
            position: relative;
            overflow: hidden;
            box-shadow: 0 15px 30px rgba(139, 92, 246, 0.4);
        }

        .btn-primary::before {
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

        .btn-primary:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.6),
                var(--glow);
        }

        .btn-primary:hover::before {
            left: 0;
        }

        /* Enhanced Alerts */
        .alert {
            border-radius: 15px;
            border: none;
            padding: 1.5rem 2rem;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(20px);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: inherit;
            filter: brightness(1.2);
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #86efac;
            border-left: 4px solid #22c55e;
            box-shadow: var(--success-glow);
        }

        .alert-danger {
            background: rgba(255, 71, 87, 0.15);
            color: #ff8a9e;
            border-left: 4px solid var(--location-red);
            box-shadow: var(--error-glow);
        }

        .alert.hiding {
            opacity: 0;
            transform: translateY(-30px) scale(0.9);
        }

        /* Enhanced History Section */
        .history-section {
            margin-top: 4rem;
        }

        .history-card {
            background: rgba(26, 26, 46, 0.8);
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid rgba(139, 92, 246, 0.3);
            margin-bottom: 2rem;
            backdrop-filter: blur(20px);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .history-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
        }

        .history-card:hover {
            transform: translateY(-8px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.3),
                var(--glow);
        }

        .history-item {
            background: rgba(255, 255, 255, 0.07);
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-purple);
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .history-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.6s ease;
        }

        .history-item:hover::before {
            left: 100%;
        }

        .history-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(10px) scale(1.02);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .income-item {
            border-left-color: #10b981;
        }

        .expense-item {
            border-left-color: #ef4444;
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .history-header h4 {
            margin: 0;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .no-history {
            text-align: center;
            padding: 3rem 2rem;
            color: rgba(255, 255, 255, 0.5);
            transition: all 0.3s ease;
        }

        .no-history:hover {
            color: rgba(255, 255, 255, 0.7);
            transform: scale(1.05);
        }

        .no-history i {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            display: block;
            transition: all 0.3s ease;
        }

        .no-history:hover i {
            transform: scale(1.2) rotate(10deg);
        }

        .category-badge {
            background: rgba(139, 92, 246, 0.3);
            padding: 0.4rem 1rem;
            border-radius: 25px;
            font-size: 0.85rem;
            font-weight: 700;
            border: 1px solid rgba(139, 92, 246, 0.5);
            transition: all 0.3s ease;
        }

        .history-item:hover .category-badge {
            background: rgba(139, 92, 246, 0.5);
            transform: scale(1.1);
        }

        /* Delete Button Styles */
        .delete-btn {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .delete-btn:hover {
            background: rgba(239, 68, 68, 0.3);
            color: #fecaca;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }

        /* Footer Styles (Same as index.php) */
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

        /* Floating Animation */
        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .floating {
            animation: float 3s ease-in-out infinite;
        }

        /* Pulse Animation */
        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(139, 92, 246, 0.4);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(139, 92, 246, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(139, 92, 246, 0);
            }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--darker-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--gradient);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-hover);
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

        /* Responsive Design */
        @media (max-width: 768px) {
            .form-container {
                padding: 2rem 1.5rem;
            }
            
            .type-btn {
                padding: 1rem 1.5rem;
                font-size: 1rem;
            }
            
            .radio-group {
                grid-template-columns: 1fr;
            }
            
            .history-card {
                padding: 1.5rem;
            }
            
            .container {
                padding-top: 100px;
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
                    <a class="nav-link active" href="record.php">
                        <i class="fas fa-plus-circle me-2"></i>Record
                    </a>
                    <a class="nav-link" href="track.php">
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
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Animated Header -->
                <div class="text-center mb-5 floating" data-aos="fade-down">
                    <h1 class="display-4 fw-bold mb-3" style="
                        background: linear-gradient(45deg, var(--primary-purple), var(--secondary-blue));
                        -webkit-background-clip: text;
                        -webkit-text-fill-color: transparent;
                        background-clip: text;
                    ">Record Your Finances</h1>
                    <p class="lead text-light">Track your income and expenses with beautiful animations</p>
                </div>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success fade-in" id="successAlert" data-aos="zoom-in">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger fade-in" data-aos="zoom-in">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Enhanced Type Selector -->
                <div class="type-selector" data-aos="fade-up">
                    <button type="button" class="type-btn active pulse" data-type="income">
                        <i class="fas fa-arrow-up me-2"></i>Income
                    </button>
                    <button type="button" class="type-btn" data-type="expense">
                        <i class="fas fa-arrow-down me-2"></i>Expense
                    </button>
                </div>

                <!-- Income Form -->
                <form method="POST" id="incomeForm" class="form-container" style="display: block;" data-aos="fade-right">
                    <input type="hidden" name="type" value="income">
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-money-bill-wave"></i>
                            Amount (PKR) <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="amount" placeholder="Enter amount in PKR" step="0.01" min="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tags"></i>
                            Category <span class="text-danger">*</span>
                        </label>
                        <div class="radio-group">
                            <?php
                            $income_categories = [
                                'salary' => 'fas fa-briefcase',
                                'allowance' => 'fas fa-gift',
                                'freelancing' => 'fas fa-laptop-code',
                                'bonus' => 'fas fa-star',
                                'other' => 'fas fa-ellipsis-h'
                            ];
                            foreach ($income_categories as $category => $icon): 
                            ?>
                                <label class="radio-label">
                                    <input type="radio" name="category" value="<?php echo $category; ?>" class="radio-input" required
                                           <?php echo $category === 'salary' ? 'checked' : ''; ?>>
                                    <i class="<?php echo $icon; ?>"></i>
                                    <span><?php echo ucfirst($category); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Record Income
                    </button>
                </form>

                <!-- Expense Form -->
                <form method="POST" id="expenseForm" class="form-container" style="display: none;" data-aos="fade-left">
                    <input type="hidden" name="type" value="expense">
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-money-bill-wave"></i>
                            Amount (PKR) <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="expenseamount" placeholder="Enter amount in PKR" step="0.01" min="0.01" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-tags"></i>
                            Category <span class="text-danger">*</span>
                        </label>
                        <div class="radio-group">
                            <?php
                            $expense_categories = [
                                'health' => 'fas fa-heartbeat',
                                'education' => 'fas fa-graduation-cap',
                                'food' => 'fas fa-utensils',
                                'rent' => 'fas fa-home',
                                'transport' => 'fas fa-car',
                                'shopping' => 'fas fa-shopping-bag',
                                'other' => 'fas fa-ellipsis-h'
                            ];
                            foreach ($expense_categories as $category => $icon): 
                            ?>
                                <label class="radio-label">
                                    <input type="radio" name="expensecategory" value="<?php echo $category; ?>" class="radio-input" required
                                           <?php echo $category === 'food' ? 'checked' : ''; ?>>
                                    <i class="<?php echo $icon; ?>"></i>
                                    <span><?php echo ucfirst($category); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-align-left"></i>
                            Description 
                        </label>
                        <textarea class="form-control" name="expensedescription" placeholder="Enter expense description" rows="3" ></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-minus me-2"></i>Record Expense
                    </button>
                </form>

                <!-- Enhanced History Section -->
                <div class="history-section">
                    <div class="row">
                        <!-- Income History -->
                        <div class="col-md-6" data-aos="fade-up-right">
                            <div class="history-card">
                                <div class="history-header">
                                    <h4 style="color: #10b981;">
                                        <i class="fas fa-arrow-up me-2"></i>Recent Income
                                    </h4>
                                    <span class="badge bg-success"><?php echo count($recent_income); ?> records</span>
                                </div>
                                
                                <?php if (count($recent_income) > 0): ?>
                                    <?php foreach ($recent_income as $income): ?>
                                        <div class="history-item income-item">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div class="d-flex align-items-center">
                                                    <strong class="fs-5">PKR <?php echo number_format($income['amount'], 2); ?></strong>
                                                    <span class="category-badge ms-3"><?php echo ucfirst($income['category']); ?></span>
                                                </div>
                                                <small class="text-light"><?php echo date('M j, Y', strtotime($income['date'])); ?></small>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="text-success">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('g:i A', strtotime($income['created_at'] ?? 'now')); ?>
                                                </div>
                                                <a href="?delete_income=<?php echo $income['incomeid']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this income record?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-history">
                                        <i class="fas fa-coins"></i>
                                        <p>No income recorded yet</p>
                                        <small class="text-muted">Start by recording your first income above</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Expense History -->
                        <div class="col-md-6" data-aos="fade-up-left">
                            <div class="history-card">
                                <div class="history-header">
                                    <h4 style="color: #ef4444;">
                                        <i class="fas fa-arrow-down me-2"></i>Recent Expenses
                                    </h4>
                                    <span class="badge bg-danger"><?php echo count($recent_expense); ?> records</span>
                                </div>
                                
                                <?php if (count($recent_expense) > 0): ?>
                                    <?php foreach ($recent_expense as $expense): ?>
                                        <div class="history-item expense-item">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div class="d-flex align-items-center">
                                                    <strong class="fs-5">PKR <?php echo number_format($expense['expenseamount'], 2); ?></strong>
                                                    <span class="category-badge ms-3"><?php echo ucfirst($expense['expensecategory']); ?></span>
                                                </div>
                                                <small class="text-light"><?php echo date('M j, Y', strtotime($expense['expensedate'])); ?></small>
                                            </div>
                                            <?php if (!empty($expense['expensedescription'])): ?>
                                                <p class="mb-2 text-light" style="font-size: 0.9rem;">
                                                    <i class="fas fa-sticky-note me-1"></i>
                                                    <?php echo htmlspecialchars($expense['expensedescription']); ?>
                                                </p>
                                            <?php endif; ?>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="text-danger">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    <?php echo date('g:i A', strtotime($expense['created_at'] ?? 'now')); ?>
                                                </div>
                                                <a href="?delete_expense=<?php echo $expense['expenseid']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this expense record?')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="no-history">
                                        <i class="fas fa-receipt"></i>
                                        <p>No expenses recorded yet</p>
                                        <small class="text-muted">Start by recording your first expense above</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer (Same as index.php) -->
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
            const containers = document.querySelectorAll('.form-container, .history-card');
            
            containers.forEach(container => {
                container.addEventListener('mouseenter', function(e) {
                    for (let i = 0; i < 5; i++) {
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

        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            createSparkles();
            
            const typeBtns = document.querySelectorAll('.type-btn');
            const incomeForm = document.getElementById('incomeForm');
            const expenseForm = document.getElementById('expenseForm');
            const radioLabels = document.querySelectorAll('.radio-label');
            const successAlert = document.getElementById('successAlert');

            // Auto-hide success message after 5 seconds with enhanced animation
            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.transition = 'all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                    successAlert.style.opacity = '0';
                    successAlert.style.transform = 'translateY(-50px) scale(0.8)';
                    successAlert.style.marginBottom = '0';
                    successAlert.style.padding = '0';
                    successAlert.style.height = '0';
                    
                    setTimeout(() => {
                        successAlert.remove();
                    }, 800);
                }, 5000);
            }

            // Enhanced type selector functionality
            typeBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const type = this.getAttribute('data-type');
                    
                    // Update active button with enhanced animation
                    typeBtns.forEach(b => {
                        b.classList.remove('active', 'pulse');
                        b.style.transform = 'translateY(0)';
                    });
                    
                    this.classList.add('active', 'pulse');
                    this.style.transform = 'translateY(-5px)';
                    
                    // Show/hide forms with slide animation
                    if (type === 'income') {
                        incomeForm.style.display = 'block';
                        expenseForm.style.display = 'none';
                        
                        // Animate forms
                        incomeForm.style.animation = 'slideInRight 0.6s ease-out';
                        AOS.refresh();
                    } else {
                        incomeForm.style.display = 'none';
                        expenseForm.style.display = 'block';
                        
                        // Animate forms
                        expenseForm.style.animation = 'slideInLeft 0.6s ease-out';
                        AOS.refresh();
                    }
                });
            });

            // Enhanced radio button styling
            radioLabels.forEach(label => {
                const radio = label.querySelector('.radio-input');
                
                label.addEventListener('click', function() {
                    // Remove selected class from all labels in the same group
                    const groupName = radio.getAttribute('name');
                    document.querySelectorAll(`input[name="${groupName}"]`).forEach(input => {
                        input.parentElement.classList.remove('selected');
                        input.parentElement.style.transform = 'translateY(0) scale(1)';
                    });
                    
                    // Add selected class to clicked label with enhanced animation
                    label.classList.add('selected');
                    label.style.transform = 'translateY(-5px) scale(1.08)';
                    radio.checked = true;
                    
                    // Add pulse effect
                    label.classList.add('pulse');
                    setTimeout(() => {
                        label.classList.remove('pulse');
                    }, 600);
                });
                
                // Initialize selected state
                if (radio.checked) {
                    label.classList.add('selected');
                    label.style.transform = 'translateY(-5px) scale(1.08)';
                }
            });

            // Enhanced form validation with animations
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const amountInput = this.querySelector('input[type="number"]');
                    if (amountInput && amountInput.value <= 0) {
                        e.preventDefault();
                        
                        // Shake animation for error
                        amountInput.style.animation = 'shake 0.5s ease-in-out';
                        amountInput.focus();
                        
                        setTimeout(() => {
                            amountInput.style.animation = '';
                        }, 500);
                        
                        // Create error notification
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'alert alert-danger mt-3';
                        errorDiv.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Amount must be greater than 0';
                        this.insertBefore(errorDiv, this.querySelector('button'));
                        
                        setTimeout(() => {
                            errorDiv.remove();
                        }, 3000);
                    }
                });
            });

            // Enhanced input focus effects
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('focused');
                });
            });

            // Add floating animation to history items on hover
            const historyItems = document.querySelectorAll('.history-item');
            historyItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(10px) scale(1.02)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0) scale(1)';
                });
            });

            // Enhanced button click effects
            const buttons = document.querySelectorAll('.btn-primary');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'translateY(-2px) scale(0.98)';
                    setTimeout(() => {
                        this.style.transform = 'translateY(-5px) scale(1.02)';
                    }, 150);
                });
            });

            // Add CSS animation for shake effect
            const style = document.createElement('style');
            style.textContent = `
                @keyframes shake {
                    0%, 100% { transform: translateX(0); }
                    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                    20%, 40%, 60%, 80% { transform: translateX(5px); }
                }
                @keyframes slideInRight {
                    from { 
                        opacity: 0;
                        transform: translateX(50px);
                    }
                    to { 
                        opacity: 1;
                        transform: translateX(0);
                    }
                }
                @keyframes slideInLeft {
                    from { 
                        opacity: 0;
                        transform: translateX(-50px);
                    }
                    to { 
                        opacity: 1;
                        transform: translateX(0);
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>