<?php
session_start();
require_once 'config/database.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';
$selected_history = null;

// Function to calculate realistic minimum income required
function calculateMinimumRequiredIncome($city, $preferences) {
    // Base minimum costs by city (in PKR)
    $baseCosts = [
        'Karachi' => 50000,
        'Lahore' => 45000,
        'Islamabad' => 55000
    ];
    
    $baseCost = $baseCosts[$city] ?? 40000;
    $adjustmentFactor = 1.0;
    
    // Adjust based on preferences
    
    // Housing adjustment
    if ($preferences['housing'] === 'Rent 3-bedroom apartment') {
        $adjustmentFactor += 0.4;
    } elseif ($preferences['housing'] === 'Own house (no rent)') {
        $adjustmentFactor -= 0.2;
    }
    
    // Location adjustment
    if ($preferences['location'] === 'City Center') {
        $adjustmentFactor += 0.2;
    }
    
    // Transportation adjustment
    if ($preferences['transportation'] === 'Taxi/ride-sharing') {
        $adjustmentFactor += 0.1;
    } elseif ($preferences['transportation'] === 'Personal vehicle') {
        $adjustmentFactor += 0.25;
    }
    
    // Food adjustment
    if ($preferences['food'] === 'Mix of home-cooked and restaurant') {
        $adjustmentFactor += 0.15;
    } elseif ($preferences['food'] === 'Mostly restaurant food') {
        $adjustmentFactor += 0.3;
    }
    
    // Healthcare adjustment
    if ($preferences['healthcare'] === '1-2 doctor visits per month') {
        $adjustmentFactor += 0.05;
    } elseif ($preferences['healthcare'] === '3-4 doctor visits per month') {
        $adjustmentFactor += 0.1;
    }
    
    // Education adjustment
    if ($preferences['education'] === 'School fees') {
        $adjustmentFactor += 0.15;
    } elseif ($preferences['education'] === 'College fees') {
        $adjustmentFactor += 0.25;
    }
    
    // Shopping adjustment
    if ($preferences['shopping'] === 'Moderate shopping (clothes/shoes occasionally)') {
        $adjustmentFactor += 0.1;
    } elseif ($preferences['shopping'] === 'Frequent shopping (regular purchases)') {
        $adjustmentFactor += 0.2;
    }
    
    // Utilities adjustment
    if ($preferences['utilities'] === 'Standard package (includes internet)') {
        $adjustmentFactor += 0.05;
    } elseif ($preferences['utilities'] === 'Premium package (all utilities + extras)') {
        $adjustmentFactor += 0.1;
    }
    
    // Sports adjustment
    if ($preferences['sports'] === 'Fitness club membership') {
        $adjustmentFactor += 0.05;
    } elseif ($preferences['sports'] === 'Tennis/sports court rental') {
        $adjustmentFactor += 0.08;
    }
    
    return $baseCost * $adjustmentFactor;
}

// Improved function to generate intelligent budget with income validation
function generateIntelligentBudget($income, $city, $preferences) {
    // First check if income is sufficient
    $minRequired = calculateMinimumRequiredIncome($city, $preferences);
    
    if ($income < $minRequired) {
        return "Budget cannot be generated due to low income.\n" .
               "Your income of " . number_format($income) . " PKR is insufficient for your lifestyle in " . $city . ".\n" .
               "Minimum required for your preferences: " . number_format($minRequired) . " PKR\n" .
               "Shortfall: " . number_format($minRequired - $income) . " PKR";
    }
    
    // Calculate realistic expenses based on preferences
    $expenses = [];
    
    // Housing cost (realistic market prices)
    if ($preferences['housing'] === 'Rent 1-bedroom apartment') {
        $baseRent = ['Karachi' => 35000, 'Lahore' => 30000, 'Islamabad' => 40000];
        $expenses['Housing'] = $baseRent[$city] ?? 25000;
        
        if ($preferences['location'] === 'City Center') {
            $expenses['Housing'] *= 1.4; // 40% more for city center
        }
    } elseif ($preferences['housing'] === 'Rent 3-bedroom apartment') {
        $baseRent = ['Karachi' => 60000, 'Lahore' => 50000, 'Islamabad' => 70000];
        $expenses['Housing'] = $baseRent[$city] ?? 40000;
        
        if ($preferences['location'] === 'City Center') {
            $expenses['Housing'] *= 1.4;
        }
    } else { // Own house
        $expenses['Housing'] = 8000; // Maintenance and repairs only
    }
    
    // Food cost
    if ($preferences['food'] === 'Mostly home-cooked meals') {
        $expenses['Food'] = 15000;
    } elseif ($preferences['food'] === 'Mix of home-cooked and restaurant') {
        $expenses['Food'] = 25000;
    } else { // Mostly restaurant food
        $expenses['Food'] = 40000;
    }
    
    // Transportation cost
    if ($preferences['transportation'] === 'Local transport (bus/metro)') {
        $expenses['Transportation'] = 8000;
    } elseif ($preferences['transportation'] === 'Taxi/ride-sharing') {
        $expenses['Transportation'] = 20000;
    } else { // Personal vehicle
        $expenses['Transportation'] = 30000; // Fuel, maintenance, parking
    }
    
    // Utilities cost
    if ($preferences['utilities'] === 'Basic utilities (electricity, water, gas)') {
        $expenses['Utilities'] = 8000;
    } elseif ($preferences['utilities'] === 'Standard package (includes internet)') {
        $expenses['Utilities'] = 12000;
    } else { // Premium package
        $expenses['Utilities'] = 18000;
    }
    
    // Education cost
    if ($preferences['education'] === 'No educational expense') {
        $expenses['Education'] = 0;
    } elseif ($preferences['education'] === 'School fees') {
        $expenses['Education'] = 12000;
    } else { // College fees
        $expenses['Education'] = 25000;
    }
    
    // Healthcare cost
    if ($preferences['healthcare'] === 'No regular doctor visits') {
        $expenses['Healthcare'] = 3000;
    } elseif ($preferences['healthcare'] === '1-2 doctor visits per month') {
        $expenses['Healthcare'] = 6000;
    } else { // 3-4 doctor visits per month
        $expenses['Healthcare'] = 12000;
    }
    
    // Shopping cost
    if ($preferences['shopping'] === 'Minimal shopping (essentials only)') {
        $expenses['Shopping'] = 4000;
    } elseif ($preferences['shopping'] === 'Moderate shopping (clothes/shoes occasionally)') {
        $expenses['Shopping'] = 10000;
    } else { // Frequent shopping
        $expenses['Shopping'] = 20000;
    }
    
    // Leisure cost (cinema visits)
    $leisureCost = 0;
    if (isset($preferences['leisure']) && preg_match('/(\d+)\s+cinema/', $preferences['leisure'], $matches)) {
        $visits = intval($matches[1]);
        $leisureCost = $visits * 1200; // 1200 PKR per visit with snacks
    }
    $expenses['Leisure'] = $leisureCost;
    
    // Sports cost
    if ($preferences['sports'] === 'No sports activities') {
        $expenses['Sports'] = 0;
    } elseif ($preferences['sports'] === 'Fitness club membership') {
        $expenses['Sports'] = 6000;
    } elseif ($preferences['sports'] === 'Tennis/sports court rental') {
        $expenses['Sports'] = 8000;
    } else { // Mix of fitness and sports
        $expenses['Sports'] = 10000;
    }
    
    // Calculate total expenses
    $totalExpenses = array_sum($expenses);
    $remaining = $income - $totalExpenses;
    
    // If remaining is negative (shouldn't happen due to earlier check, but just in case)
    if ($remaining < 0) {
        return "Budget cannot be generated due to low income.\n" .
               "Total expenses exceed your income by " . number_format(abs($remaining)) . " PKR";
    }
    
    // Format the budget
    $budgetText = "Your Personalized Monthly Budget:\n\n";
    foreach ($expenses as $category => $amount) {
        $budgetText .= $category . ": " . number_format($amount) . " PKR\n";
    }
    $budgetText .= "────────────────────────────\n";
    $budgetText .= "Total Expenses: " . number_format($totalExpenses) . " PKR\n";
    $budgetText .= "Remaining/Savings: " . number_format($remaining) . " PKR\n\n";
    $budgetText .= "Based on your preferences and " . $city . " market rates.";
    
    return $budgetText;
}

// Handle budget generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_budget'])) {
    $income = floatval($_POST['income'] ?? 0);
    $city = $_POST['city'] ?? '';
    $housing = $_POST['housing'] ?? '';
    $location = $_POST['location'] ?? '';
    $transportation = $_POST['transportation'] ?? '';
    $food = $_POST['food'] ?? '';
    $healthcare = $_POST['healthcare'] ?? '';
    $education = $_POST['education'] ?? '';
    $shopping = $_POST['shopping'] ?? '';
    $utilities = $_POST['utilities'] ?? '';
    $leisure = $_POST['leisure'] ?? '';
    $sports = $_POST['sports'] ?? '';

    if ($income <= 0) {
        $error = "Income must be greater than 0";
    } elseif (empty($city) || empty($housing) || empty($location) || empty($transportation) || 
               empty($food) || empty($healthcare) || empty($education) || empty($shopping) || 
               empty($utilities) || empty($leisure) || empty($sports)) {
        $error = "Please fill all the fields";
    } else {
        // Try Gemini API first
        $api_key = "AIzaSyAz8xgEAy5t0LkJD43s9zlSHxnfD093oiI";
        $api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=" . $api_key;
        
        // Build the prompt for Gemini API
        $prompt = "Generate a monthly budget in Pakistani Rupees (PKR) based on:\n" .
                 "Income: " . number_format($income) . " PKR\n" .
                 "City: " . $city . "\n" .
                 "Housing: " . $housing . "\n" .
                 "Location: " . $location . "\n" .
                 "Transportation: " . $transportation . "\n" .
                 "Food: " . $food . "\n" .
                 "Healthcare: " . $healthcare . "\n" .
                 "Education: " . $education . "\n" .
                 "Shopping: " . $shopping . "\n" .
                 "Utilities: " . $utilities . "\n" .
                 "Leisure: " . $leisure . "\n" .
                 "Sports: " . $sports . "\n\n" .
                 "Provide the budget in this format:\n" .
                 "Housing: X,XXX PKR\n" .
                 "Food: X,XXX PKR\n" .
                 "Transportation: X,XXX PKR\n" .
                 "Healthcare: X,XXX PKR\n" .
                 "Education: X,XXX PKR\n" .
                 "Shopping: X,XXX PKR\n" .
                 "Utilities: X,XXX PKR\n" .
                 "Leisure: X,XXX PKR\n" .
                 "Sports: X,XXX PKR\n" .
                 "Remaining: X,XXX PKR\n\n" .
                 "If income is insufficient, output: Budget cannot be generated due to low income";

        $data = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ]
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $api_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For testing only

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $api_failed = false;
        $budget_result = '';
        
        if ($http_code === 200 && $response) {
            $response_data = json_decode($response, true);
            if (isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
                $budget_result = $response_data['candidates'][0]['content']['parts'][0]['text'];
            } else {
                $api_failed = true;
            }
        } else {
            $api_failed = true;
        }
        
        // If API failed or returned no result, use intelligent calculation
        if ($api_failed || empty($budget_result)) {
            // Prepare preferences array
            $preferences = [
                'housing' => $housing,
                'location' => $location,
                'transportation' => $transportation,
                'food' => $food,
                'healthcare' => $healthcare,
                'education' => $education,
                'shopping' => $shopping,
                'utilities' => $utilities,
                'leisure' => $leisure,
                'sports' => $sports
            ];
            
            // Generate budget using intelligent calculation
            $budget_result = generateIntelligentBudget($income, $city, $preferences);
        }
        
        $success = $budget_result;
        
        // Save to MySQL database
        $stmt = $pdo->prepare("INSERT INTO budget_recommendations (user_id, income, city, preferences, budget_result) VALUES (?, ?, ?, ?, ?)");
        $preferences_json = json_encode([
            'housing' => $housing,
            'location' => $location,
            'transportation' => $transportation,
            'food' => $food,
            'healthcare' => $healthcare,
            'education' => $education,
            'shopping' => $shopping,
            'utilities' => $utilities,
            'leisure' => $leisure,
            'sports' => $sports
        ]);
        $stmt->execute([$user_id, $income, $city, $preferences_json, $budget_result]);
    }
}

// Handle viewing specific history item
if (isset($_GET['view_history'])) {
    $history_id = $_GET['view_history'];
    $stmt = $pdo->prepare("SELECT * FROM budget_recommendations WHERE id = ? AND user_id = ?");
    $stmt->execute([$history_id, $user_id]);
    $selected_history = $stmt->fetch();
}

// Handle delete history item
if (isset($_GET['delete_history'])) {
    $history_id = $_GET['delete_history'];
    $stmt = $pdo->prepare("DELETE FROM budget_recommendations WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$history_id, $user_id])) {
        $success = "Budget history item deleted successfully.";
    } else {
        $error = "Failed to delete budget history item.";
    }
    // Redirect to avoid resubmission
    header('Location: generate_budget.php');
    exit;
}

// Get budget history
$history_stmt = $pdo->prepare("SELECT * FROM budget_recommendations WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$history_stmt->execute([$user_id]);
$budget_history = $history_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpendSmart - Generate Budget</title>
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
            padding-top: 80px;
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
        
        /* NAVBAR STYLES - MATCHING REPORT.PHP */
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
        /* END NAVBAR STYLES */
        
        /* Rest of your original styles */
        .form-container {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid rgba(139, 92, 246, 0.4);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            margin-bottom: 2rem;
        }

        .form-label {
            color: var(--light-text);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            border-radius: 10px !important;
            color: var(--white) !important;
            padding: 0.75rem 1rem !important;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15) !important;
            border-color: var(--primary-purple) !important;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2) !important;
            color: var(--white) !important;
        }

        .form-select option {
            background: var(--card-bg);
            color: var(--white);
        }

        .radio-group {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .radio-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.08);
            border: 2px solid transparent;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--white);
        }

        .radio-label:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(139, 92, 246, 0.5);
        }

        .radio-label.selected {
            background: rgba(139, 92, 246, 0.2);
            border-color: var(--primary-purple);
            box-shadow: 0 0 10px rgba(139, 92, 246, 0.3);
        }

        .radio-input {
            display: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-purple) 0%, var(--deep-purple) 100%);
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 1rem 2rem;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(139, 92, 246, 0.4);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: rgba(34, 197, 94, 0.15);
            color: #86efac;
            border-left: 4px solid #22c55e;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border-left: 4px solid #ef4444;
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.15);
            color: #fcd34d;
            border-left: 4px solid #f59e0b;
        }

        .budget-result {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(139, 92, 246, 0.4);
            margin-top: 1rem;
            white-space: pre-line;
        }

        .budget-line {
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .budget-line:last-child {
            border-bottom: none;
        }

        .history-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(139, 92, 246, 0.3);
            margin-bottom: 1rem;
        }

        .history-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            border-left: 4px solid var(--primary-purple);
        }

        .btn-delete {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            border-radius: 5px;
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
        }

        .btn-delete:hover {
            background: rgba(239, 68, 68, 0.3);
            color: white;
        }

        @media (max-width: 768px) {
            body {
                padding-top: 100px;
            }
            
            .radio-group {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Advanced Animated Background -->
    <div class="bg-animation"></div>
    <div class="floating-particles" id="particles"></div>
    
    <!-- Navigation - SAME AS REPORT.PHP -->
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
                    <a class="nav-link" href="report.php">
                        <i class="fas fa-chart-bar me-2"></i>Report
                    </a>
                    <a class="nav-link active" href="generate_budget.php">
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

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Header -->
                <div class="text-center mb-5">
                    <h1 class="display-5 fw-bold mb-3" style="color: var(--primary-purple);">AI Budget Generator</h1>
                    <p class="lead text-light">Get personalized budget recommendations based on your lifestyle and preferences</p>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Budget Generation Form -->
                <form method="POST" class="form-container">
                    <input type="hidden" name="generate_budget" value="1">
                    
                    <!-- Basic Information -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            Monthly Income (PKR) *
                        </label>
                        <input type="number" class="form-control" name="income" placeholder="Enter your monthly income" required min="1" value="<?php echo $_POST['income'] ?? ''; ?>">
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-city me-2"></i>
                            City *
                        </label>
                        <select class="form-select" name="city" required>
                            <option value="">Select your city</option>
                            <option value="Karachi" <?php echo ($_POST['city'] ?? '') === 'Karachi' ? 'selected' : ''; ?>>Karachi</option>
                            <option value="Lahore" <?php echo ($_POST['city'] ?? '') === 'Lahore' ? 'selected' : ''; ?>>Lahore</option>
                            <option value="Islamabad" <?php echo ($_POST['city'] ?? '') === 'Islamabad' ? 'selected' : ''; ?>>Islamabad</option>
                        </select>
                    </div>

                    <!-- Housing -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-home me-2"></i>
                            Housing Situation *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['housing'] ?? '') === 'Rent 1-bedroom apartment' ? 'selected' : ''; ?>">
                                <input type="radio" name="housing" value="Rent 1-bedroom apartment" class="radio-input" required <?php echo ($_POST['housing'] ?? '') === 'Rent 1-bedroom apartment' ? 'checked' : ''; ?>>
                                <span>Rent 1-bedroom apartment</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['housing'] ?? '') === 'Rent 3-bedroom apartment' ? 'selected' : ''; ?>">
                                <input type="radio" name="housing" value="Rent 3-bedroom apartment" class="radio-input" <?php echo ($_POST['housing'] ?? '') === 'Rent 3-bedroom apartment' ? 'checked' : ''; ?>>
                                <span>Rent 3-bedroom apartment</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['housing'] ?? '') === 'Own house (no rent)' ? 'selected' : ''; ?>">
                                <input type="radio" name="housing" value="Own house (no rent)" class="radio-input" <?php echo ($_POST['housing'] ?? '') === 'Own house (no rent)' ? 'checked' : ''; ?>>
                                <span>Own house (no rent)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Location -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            Location Preference *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['location'] ?? '') === 'City Center' ? 'selected' : ''; ?>">
                                <input type="radio" name="location" value="City Center" class="radio-input" required <?php echo ($_POST['location'] ?? '') === 'City Center' ? 'checked' : ''; ?>>
                                <span>City Center</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['location'] ?? '') === 'Outside City Center' ? 'selected' : ''; ?>">
                                <input type="radio" name="location" value="Outside City Center" class="radio-input" <?php echo ($_POST['location'] ?? '') === 'Outside City Center' ? 'checked' : ''; ?>>
                                <span>Outside City Center</span>
                            </label>
                        </div>
                    </div>

                    <!-- Transportation -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-car me-2"></i>
                            Transportation Method *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['transportation'] ?? '') === 'Local transport (bus/metro)' ? 'selected' : ''; ?>">
                                <input type="radio" name="transportation" value="Local transport (bus/metro)" class="radio-input" required <?php echo ($_POST['transportation'] ?? '') === 'Local transport (bus/metro)' ? 'checked' : ''; ?>>
                                <span>Local transport</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['transportation'] ?? '') === 'Taxi/ride-sharing' ? 'selected' : ''; ?>">
                                <input type="radio" name="transportation" value="Taxi/ride-sharing" class="radio-input" <?php echo ($_POST['transportation'] ?? '') === 'Taxi/ride-sharing' ? 'checked' : ''; ?>>
                                <span>Taxi/ride-sharing</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['transportation'] ?? '') === 'Personal vehicle' ? 'selected' : ''; ?>">
                                <input type="radio" name="transportation" value="Personal vehicle" class="radio-input" <?php echo ($_POST['transportation'] ?? '') === 'Personal vehicle' ? 'checked' : ''; ?>>
                                <span>Personal vehicle</span>
                            </label>
                        </div>
                    </div>

                    <!-- Food -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-utensils me-2"></i>
                            Food Preference *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['food'] ?? '') === 'Mostly home-cooked meals' ? 'selected' : ''; ?>">
                                <input type="radio" name="food" value="Mostly home-cooked meals" class="radio-input" required <?php echo ($_POST['food'] ?? '') === 'Mostly home-cooked meals' ? 'checked' : ''; ?>>
                                <span>Mostly home-cooked</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['food'] ?? '') === 'Mix of home-cooked and restaurant' ? 'selected' : ''; ?>">
                                <input type="radio" name="food" value="Mix of home-cooked and restaurant" class="radio-input" <?php echo ($_POST['food'] ?? '') === 'Mix of home-cooked and restaurant' ? 'checked' : ''; ?>>
                                <span>Mix of home & restaurant</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['food'] ?? '') === 'Mostly restaurant food' ? 'selected' : ''; ?>">
                                <input type="radio" name="food" value="Mostly restaurant food" class="radio-input" <?php echo ($_POST['food'] ?? '') === 'Mostly restaurant food' ? 'checked' : ''; ?>>
                                <span>Mostly restaurant food</span>
                            </label>
                        </div>
                    </div>

                    <!-- Healthcare -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-heartbeat me-2"></i>
                            Healthcare Visits *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['healthcare'] ?? '') === 'No regular doctor visits' ? 'selected' : ''; ?>">
                                <input type="radio" name="healthcare" value="No regular doctor visits" class="radio-input" required <?php echo ($_POST['healthcare'] ?? '') === 'No regular doctor visits' ? 'checked' : ''; ?>>
                                <span>No regular visits</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['healthcare'] ?? '') === '1-2 doctor visits per month' ? 'selected' : ''; ?>">
                                <input type="radio" name="healthcare" value="1-2 doctor visits per month" class="radio-input" <?php echo ($_POST['healthcare'] ?? '') === '1-2 doctor visits per month' ? 'checked' : ''; ?>>
                                <span>1-2 visits per month</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['healthcare'] ?? '') === '3-4 doctor visits per month' ? 'selected' : ''; ?>">
                                <input type="radio" name="healthcare" value="3-4 doctor visits per month" class="radio-input" <?php echo ($_POST['healthcare'] ?? '') === '3-4 doctor visits per month' ? 'checked' : ''; ?>>
                                <span>3-4 visits per month</span>
                            </label>
                        </div>
                    </div>

                    <!-- Education -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-graduation-cap me-2"></i>
                            Educational Expense *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['education'] ?? '') === 'No educational expense' ? 'selected' : ''; ?>">
                                <input type="radio" name="education" value="No educational expense" class="radio-input" required <?php echo ($_POST['education'] ?? '') === 'No educational expense' ? 'checked' : ''; ?>>
                                <span>No educational expense</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['education'] ?? '') === 'School fees' ? 'selected' : ''; ?>">
                                <input type="radio" name="education" value="School fees" class="radio-input" <?php echo ($_POST['education'] ?? '') === 'School fees' ? 'checked' : ''; ?>>
                                <span>School fees</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['education'] ?? '') === 'College fees' ? 'selected' : ''; ?>">
                                <input type="radio" name="education" value="College fees" class="radio-input" <?php echo ($_POST['education'] ?? '') === 'College fees' ? 'checked' : ''; ?>>
                                <span>College fees</span>
                            </label>
                        </div>
                    </div>

                    <!-- Shopping -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-shopping-bag me-2"></i>
                            Shopping Habits *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['shopping'] ?? '') === 'Minimal shopping (essentials only)' ? 'selected' : ''; ?>">
                                <input type="radio" name="shopping" value="Minimal shopping (essentials only)" class="radio-input" required <?php echo ($_POST['shopping'] ?? '') === 'Minimal shopping (essentials only)' ? 'checked' : ''; ?>>
                                <span>Minimal (essentials only)</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['shopping'] ?? '') === 'Moderate shopping (clothes/shoes occasionally)' ? 'selected' : ''; ?>">
                                <input type="radio" name="shopping" value="Moderate shopping (clothes/shoes occasionally)" class="radio-input" <?php echo ($_POST['shopping'] ?? '') === 'Moderate shopping (clothes/shoes occasionally)' ? 'checked' : ''; ?>>
                                <span>Moderate (occasional)</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['shopping'] ?? '') === 'Frequent shopping (regular purchases)' ? 'selected' : ''; ?>">
                                <input type="radio" name="shopping" value="Frequent shopping (regular purchases)" class="radio-input" <?php echo ($_POST['shopping'] ?? '') === 'Frequent shopping (regular purchases)' ? 'checked' : ''; ?>>
                                <span>Frequent (regular)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Utilities -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-bolt me-2"></i>
                            Utilities Package *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['utilities'] ?? '') === 'Basic utilities (electricity, water, gas)' ? 'selected' : ''; ?>">
                                <input type="radio" name="utilities" value="Basic utilities (electricity, water, gas)" class="radio-input" required <?php echo ($_POST['utilities'] ?? '') === 'Basic utilities (electricity, water, gas)' ? 'checked' : ''; ?>>
                                <span>Basic utilities</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['utilities'] ?? '') === 'Standard package (includes internet)' ? 'selected' : ''; ?>">
                                <input type="radio" name="utilities" value="Standard package (includes internet)" class="radio-input" <?php echo ($_POST['utilities'] ?? '') === 'Standard package (includes internet)' ? 'checked' : ''; ?>>
                                <span>Standard (with internet)</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['utilities'] ?? '') === 'Premium package (all utilities + extras)' ? 'selected' : ''; ?>">
                                <input type="radio" name="utilities" value="Premium package (all utilities + extras)" class="radio-input" <?php echo ($_POST['utilities'] ?? '') === 'Premium package (all utilities + extras)' ? 'checked' : ''; ?>>
                                <span>Premium (all + extras)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Leisure -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-film me-2"></i>
                            Cinema Visits *
                        </label>
                        <select class="form-select" name="leisure" required>
                            <option value="">Select frequency</option>
                            <?php for ($i = 0; $i <= 10; $i++): ?>
                                <option value="<?php echo $i; ?> cinema visits per month" <?php echo ($_POST['leisure'] ?? '') === $i . ' cinema visits per month' ? 'selected' : ''; ?>>
                                    <?php echo $i; ?> cinema visits per month
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <!-- Sports -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-running me-2"></i>
                            Sports Activities *
                        </label>
                        <div class="radio-group">
                            <label class="radio-label <?php echo ($_POST['sports'] ?? '') === 'No sports activities' ? 'selected' : ''; ?>">
                                <input type="radio" name="sports" value="No sports activities" class="radio-input" required <?php echo ($_POST['sports'] ?? '') === 'No sports activities' ? 'checked' : ''; ?>>
                                <span>No sports</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['sports'] ?? '') === 'Fitness club membership' ? 'selected' : ''; ?>">
                                <input type="radio" name="sports" value="Fitness club membership" class="radio-input" <?php echo ($_POST['sports'] ?? '') === 'Fitness club membership' ? 'checked' : ''; ?>>
                                <span>Fitness club</span>
                            </label>
                            <label class="radio-label <?php echo ($_POST['sports'] ?? '') === 'Tennis/sports court rental' ? 'selected' : ''; ?>">
                                <input type="radio" name="sports" value="Tennis/sports court rental" class="radio-input" <?php echo ($_POST['sports'] ?? '') === 'Tennis/sports court rental' ? 'checked' : ''; ?>>
                                <span>Sports court rental</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="fas fa-robot me-2"></i>Generate AI Budget
                    </button>
                </form>

                <!-- Current Budget Result -->
                <?php if (!empty($success)): ?>
                    <?php if (strpos($success, 'Budget cannot be generated due to low income') !== false): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Budget cannot be generated due to low income</strong>
                            <p class="mb-0 mt-2">Please increase your income or adjust your lifestyle preferences.</p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Budget Generated Successfully!</strong>
                        </div>
                        
                        <div class="budget-result">
                            <h5 class="mb-3" style="color: var(--primary-purple);">
                                <i class="fas fa-chart-pie me-2"></i>Your Personalized Budget
                            </h5>
                            <div class="budget-content">
                                <?php echo nl2br(htmlspecialchars(trim($success))); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Budget History -->
                <?php if (count($budget_history) > 0): ?>
                <div class="mt-5">
                    <div class="history-card">
                        <h4 class="text-center mb-4" style="color: var(--primary-purple);">
                            <i class="fas fa-history me-2"></i>Budget History
                        </h4>
                        
                        <?php foreach ($budget_history as $history): ?>
                            <div class="history-item">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong style="color: var(--primary-purple);">Income: PKR <?php echo number_format($history['income'], 2); ?></strong>
                                        <br>
                                        <small style="color: var(--light-text);">City: <?php echo htmlspecialchars($history['city']); ?></small>
                                    </div>
                                    <div>
                                        <a href="generate_budget.php?delete_history=<?php echo $history['id']; ?>" 
                                           class="btn btn-delete" 
                                           onclick="return confirm('Are you sure you want to delete this budget?')">
                                            <i class="fas fa-trash me-1"></i>
                                        </a>
                                        <a href="generate_budget.php?view_history=<?php echo $history['id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>View
                                        </a>
                                    </div>
                                </div>
                                <div style="color: var(--light-text); font-size: 0.9rem;">
                                    <?php
                                    $lines = explode("\n", $history['budget_result']);
                                    $first_line = trim($lines[0] ?? '');
                                    echo $first_line;
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Selected History Details -->
                <?php if ($selected_history): ?>
                <div class="budget-result mt-3">
                    <h5 class="mb-3" style="color: var(--primary-purple);">
                        <i class="fas fa-history me-2"></i>Budget Details
                    </h5>
                    <div class="budget-content">
                        <?php
                        $lines = explode("\n", trim($selected_history['budget_result']));
                        foreach ($lines as $line) {
                            if (!empty(trim($line))) {
                                echo '<div class="budget-line">';
                                echo '<span style="color: var(--light-text);">' . htmlspecialchars($line) . '</span>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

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

            // Radio button selection
            const radioLabels = document.querySelectorAll('.radio-label');
            
            radioLabels.forEach(label => {
                const radio = label.querySelector('.radio-input');
                
                label.addEventListener('click', function() {
                    // Remove selected class from all labels in the same group
                    const groupName = radio.getAttribute('name');
                    document.querySelectorAll(`input[name="${groupName}"]`).forEach(input => {
                        input.parentElement.classList.remove('selected');
                    });
                    
                    // Add selected class to clicked label
                    label.classList.add('selected');
                    radio.checked = true;
                });
                
                // Initialize selected state
                if (radio.checked) {
                    label.classList.add('selected');
                }
            });
        });
    </script>
</body>
</html>