<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in (for security)
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// Get search parameters
$search_user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';
$show_all = isset($_GET['show_all']) && $_GET['show_all'] == 'true';

// Get data from MongoDB - FIXED COLLECTION NAMES
$mongoHouses = queryMongoDB('houses');
$mongoSchools = queryMongoDB('schools');
$mongoHospitals = queryMongoDB('hospitals');
$mongoIncome = queryMongoDB('income');
$mongoExpense = queryMongoDB('expense');
$mongoBudgets = queryMongoDB('budget_recommendations');
$mongoUsers = queryMongoDB('users');

// Filter by user ID if search is active
if (!empty($search_user_id)) {
    $mongoIncome = array_filter($mongoIncome, function($income) use ($search_user_id) {
        return isset($income['userid']) && $income['userid'] == $search_user_id;
    });
    
    $mongoExpense = array_filter($mongoExpense, function($expense) use ($search_user_id) {
        return isset($expense['userid']) && $expense['userid'] == $search_user_id;
    });
    
    $mongoBudgets = array_filter($mongoBudgets, function($budget) use ($search_user_id) {
        return isset($budget['user_id']) && $budget['user_id'] == $search_user_id;
    });
    
    $mongoUsers = array_filter($mongoUsers, function($user) use ($search_user_id) {
        return isset($user['mysql_id']) && $user['mysql_id'] == $search_user_id;
    });
}

// Combine all properties for display
$allProperties = array_merge($mongoHouses, $mongoSchools, $mongoHospitals);

// Count by type
$propertyCounts = [
    'school' => count($mongoSchools),
    'hospital' => count($mongoHospitals),
    'house' => count($mongoHouses)
];

// Count transactions
$transactionCounts = [
    'income' => count($mongoIncome),
    'expense' => count($mongoExpense)
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MongoDB Dashboard - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --secondary-blue: #3b82f6;
            --mongo-green: #47a248;
            --mysql-blue: #00758f;
            --dark-bg: #0f0f23;
            --darker-bg: #0a0a1a;
            --card-bg: #1a1a2e;
            --white: #ffffff;
            --gradient: linear-gradient(135deg, var(--primary-purple) 0%, var(--secondary-blue) 100%);
            --mongo-gradient: linear-gradient(135deg, #47a248 0%, #4caf50 100%);
            --mysql-gradient: linear-gradient(135deg, #00758f 0%, #0099cc 100%);
            --glow: 0 0 20px rgba(139, 92, 246, 0.5);
        }

        body {
            background: var(--dark-bg);
            color: var(--white);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: var(--darker-bg);
            border-bottom: 2px solid var(--mongo-green);
        }

        .search-section {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(71, 162, 72, 0.3);
        }

        .stats-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(71, 162, 72, 0.3);
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            border-color: var(--mongo-green);
            box-shadow: 0 10px 25px rgba(71, 162, 72, 0.3);
        }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .mongo-icon {
            background: var(--mongo-gradient);
            color: white;
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .mongo-color { color: #47a248; }
        .mysql-color { color: #00758f; }

        .data-table {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .data-table h4 {
            color: var(--mongo-green);
            border-bottom: 2px solid var(--mongo-green);
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .table {
            color: white !important;
        }

        .table th {
            border-color: rgba(255,255,255,0.1);
            color: var(--mongo-green);
        }

        .table td {
            border-color: rgba(255,255,255,0.05);
        }

        .badge-mongo {
            background: var(--mongo-gradient);
            color: white;
        }

        .badge-school { background: #28a745; color: white; }
        .badge-hospital { background: #dc3545; color: white; }
        .badge-house { background: #007bff; color: white; }
        .badge-income { background: #20c997; color: white; }
        .badge-expense { background: #fd7e14; color: white; }
        .badge-budget { background: #6f42c1; color: white; }
        .badge-user { background: #17a2b8; color: white; }

        .pagination-controls {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .show-all-btn {
            background: var(--mongo-gradient);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .show-all-btn:hover {
            background: #3d8b3f;
            color: white;
            text-decoration: none;
        }

        .search-results-badge {
            background: #ffc107;
            color: #000;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <span class="navbar-brand">
                <i class="fas fa-database me-2" style="color: #47a248;"></i>
                MongoDB Dashboard
            </span>
            <div>
                <a href="admin.php" class="btn btn-outline-light me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Admin
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <h1 class="text-center mb-5" style="color: #47a248;">
            <i class="fas fa-database me-3"></i>MongoDB Collections Dashboard
        </h1>

        <!-- Search Section -->
        <div class="search-section">
            <div class="row">
                <div class="col-md-8">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <label for="user_id" class="form-label">
                                <i class="fas fa-search me-2"></i>Search by User ID
                            </label>
                            <input type="number" class="form-control" id="user_id" name="user_id" 
                                   placeholder="Enter User ID" value="<?php echo htmlspecialchars($search_user_id); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <a href="mongodb_dashboard.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-end h-100">
                        <?php if(!empty($search_user_id)): ?>
                            <div class="alert alert-info mb-0 w-100">
                                <i class="fas fa-info-circle me-2"></i>
                                Showing results for User ID: <strong><?php echo htmlspecialchars($search_user_id); ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon mongo-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stats-number mongo-color">7</div>
                    <div class="stats-label">Collections</div>
                    <small class="text-muted">Total MongoDB Collections</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon mongo-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="stats-number mongo-color"><?php echo count($allProperties); ?></div>
                    <div class="stats-label">Properties</div>
                    <small class="text-muted">Schools: <?php echo $propertyCounts['school']; ?> | 
                    Hospitals: <?php echo $propertyCounts['hospital']; ?> | 
                    Houses: <?php echo $propertyCounts['house']; ?></small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon mongo-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stats-number mongo-color"><?php echo count($mongoIncome) + count($mongoExpense); ?></div>
                    <div class="stats-label">Transactions</div>
                    <small class="text-muted">Income: <?php echo $transactionCounts['income']; ?> | 
                    Expenses: <?php echo $transactionCounts['expense']; ?></small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon mongo-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stats-number mongo-color"><?php echo count($mongoUsers); ?></div>
                    <div class="stats-label">Users</div>
                    <small class="text-muted">Registered Users</small>
                </div>
            </div>
        </div>

        <!-- 1. Users Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-users me-2"></i>Users Collection 
                <span class="badge bg-secondary"><?php echo count($mongoUsers); ?> documents</span>
                <?php if(!empty($search_user_id)): ?>
                    <span class="search-results-badge ms-2">
                        <i class="fas fa-filter me-1"></i>Filtered by User ID: <?php echo htmlspecialchars($search_user_id); ?>
                    </span>
                <?php endif; ?>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Created At</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by created_at descending
                        usort($mongoUsers, function($a, $b) {
                            $aDate = strtotime($a['created_at'] ?? '1970-01-01');
                            $bDate = strtotime($b['created_at'] ?? '1970-01-01');
                            return $bDate - $aDate;
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $usersToShow = $show_all ? $mongoUsers : array_slice($mongoUsers, 0, 10);
                        
                        foreach ($usersToShow as $user): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-user">
                                    <?php echo $user['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                            <td><?php echo $user['created_at'] ?? 'N/A'; ?></td>
                            <td>
                                <?php if ($user['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoUsers)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No users found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoUsers) > 10 && !$show_all && empty($search_user_id)): ?>
                        <a href="?show_all=true#users" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoUsers); ?>) Users
                        </a>
                    <?php elseif($show_all && !empty($mongoUsers)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($usersToShow); ?> of <?php echo count($mongoUsers); ?> users
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Income Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-money-bill-wave me-2"></i>Income Collection 
                <span class="badge bg-secondary"><?php echo count($mongoIncome); ?> documents</span>
                <?php if(!empty($search_user_id)): ?>
                    <span class="search-results-badge ms-2">
                        <i class="fas fa-filter me-1"></i>Filtered by User ID: <?php echo htmlspecialchars($search_user_id); ?>
                    </span>
                <?php endif; ?>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Amount</th>
                            <th>Category</th>
                            <th>Date</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by date descending
                        usort($mongoIncome, function($a, $b) {
                            $aDate = strtotime($a['date'] ?? '1970-01-01');
                            $bDate = strtotime($b['date'] ?? '1970-01-01');
                            return $bDate - $aDate;
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $incomeToShow = $show_all ? $mongoIncome : array_slice($mongoIncome, 0, 10);
                        
                        foreach ($incomeToShow as $income): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-income">
                                    <?php echo $income['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo $income['userid'] ?? 'N/A'; ?></td>
                            <td>PKR <?php echo number_format($income['amount'] ?? 0, 2); ?></td>
                            <td><?php echo ucfirst($income['category'] ?? 'N/A'); ?></td>
                            <td><?php echo $income['date'] ?? 'N/A'; ?></td>
                            <td>
                                <?php if ($income['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoIncome)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No income records found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoIncome) > 10 && !$show_all && empty($search_user_id)): ?>
                        <a href="?show_all=true#income" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoIncome); ?>) Income Records
                        </a>
                    <?php elseif($show_all && !empty($mongoIncome)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($incomeToShow); ?> of <?php echo count($mongoIncome); ?> income records
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Expense Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-receipt me-2"></i>Expense Collection 
                <span class="badge bg-secondary"><?php echo count($mongoExpense); ?> documents</span>
                <?php if(!empty($search_user_id)): ?>
                    <span class="search-results-badge ms-2">
                        <i class="fas fa-filter me-1"></i>Filtered by User ID: <?php echo htmlspecialchars($search_user_id); ?>
                    </span>
                <?php endif; ?>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Amount</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by date descending
                        usort($mongoExpense, function($a, $b) {
                            $aDate = strtotime($a['expensedate'] ?? '1970-01-01');
                            $bDate = strtotime($b['expensedate'] ?? '1970-01-01');
                            return $bDate - $aDate;
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $expenseToShow = $show_all ? $mongoExpense : array_slice($mongoExpense, 0, 10);
                        
                        foreach ($expenseToShow as $expense): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-expense">
                                    <?php echo $expense['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo $expense['userid'] ?? 'N/A'; ?></td>
                            <td>PKR <?php echo number_format($expense['expenseamount'] ?? 0, 2); ?></td>
                            <td><?php echo ucfirst($expense['expensecategory'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(substr($expense['expensedescription'] ?? '', 0, 30)); ?>...</td>
                            <td><?php echo $expense['expensedate'] ?? 'N/A'; ?></td>
                            <td>
                                <?php if ($expense['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoExpense)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No expense records found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoExpense) > 10 && !$show_all && empty($search_user_id)): ?>
                        <a href="?show_all=true#expense" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoExpense); ?>) Expense Records
                        </a>
                    <?php elseif($show_all && !empty($mongoExpense)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($expenseToShow); ?> of <?php echo count($mongoExpense); ?> expense records
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Budget Recommendations Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-calculator me-2"></i>Budget Recommendations 
                <span class="badge bg-secondary"><?php echo count($mongoBudgets); ?> documents</span>
                <?php if(!empty($search_user_id)): ?>
                    <span class="search-results-badge ms-2">
                        <i class="fas fa-filter me-1"></i>Filtered by User ID: <?php echo htmlspecialchars($search_user_id); ?>
                    </span>
                <?php endif; ?>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User ID</th>
                            <th>Income</th>
                            <th>City</th>
                            <th>Created At</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by created_at descending
                        usort($mongoBudgets, function($a, $b) {
                            $aDate = strtotime($a['created_at'] ?? '1970-01-01');
                            $bDate = strtotime($b['created_at'] ?? '1970-01-01');
                            return $bDate - $aDate;
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $budgetsToShow = $show_all ? $mongoBudgets : array_slice($mongoBudgets, 0, 10);
                        
                        foreach ($budgetsToShow as $budget): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-budget">
                                    <?php echo $budget['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo $budget['user_id'] ?? 'N/A'; ?></td>
                            <td>PKR <?php echo number_format($budget['income'] ?? 0, 2); ?></td>
                            <td><?php echo htmlspecialchars($budget['city'] ?? 'N/A'); ?></td>
                            <td><?php echo $budget['created_at'] ?? 'N/A'; ?></td>
                            <td>
                                <?php if ($budget['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoBudgets)): ?>
                        <tr>
                            <td colspan="6" class="text-center">No budget recommendations found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoBudgets) > 10 && !$show_all && empty($search_user_id)): ?>
                        <a href="?show_all=true#budgets" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoBudgets); ?>) Budget Recommendations
                        </a>
                    <?php elseif($show_all && !empty($mongoBudgets)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($budgetsToShow); ?> of <?php echo count($mongoBudgets); ?> budget recommendations
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Schools Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-graduation-cap me-2"></i>Schools Collection 
                <span class="badge bg-secondary"><?php echo count($mongoSchools); ?> documents</span>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>City</th>
                            <th>Price</th>
                            <th>Rating</th>
                            <th>Address</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by name
                        usort($mongoSchools, function($a, $b) {
                            return strcmp($a['name'] ?? '', $b['name'] ?? '');
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $schoolsToShow = $show_all ? $mongoSchools : array_slice($mongoSchools, 0, 10);
                        
                        foreach ($schoolsToShow as $school): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-school">
                                    <?php echo $school['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($school['name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($school['city'] ?? 'N/A'); ?></td>
                            <td>PKR <?php echo number_format($school['price'] ?? 0); ?></td>
                            <td><?php echo $school['rating'] ?? 'N/A'; ?>/5</td>
                            <td><?php echo htmlspecialchars(substr($school['address'] ?? '', 0, 40)); ?>...</td>
                            <td>
                                <?php if ($school['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoSchools)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No schools found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoSchools) > 10 && !$show_all): ?>
                        <a href="?show_all=true#schools" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoSchools); ?>) Schools
                        </a>
                    <?php elseif($show_all && !empty($mongoSchools)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($schoolsToShow); ?> of <?php echo count($mongoSchools); ?> schools
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Hospitals Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-hospital me-2"></i>Hospitals Collection 
                <span class="badge bg-secondary"><?php echo count($mongoHospitals); ?> documents</span>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>City</th>
                            <th>Price</th>
                            <th>Rating</th>
                            <th>Address</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by name
                        usort($mongoHospitals, function($a, $b) {
                            return strcmp($a['name'] ?? '', $b['name'] ?? '');
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $hospitalsToShow = $show_all ? $mongoHospitals : array_slice($mongoHospitals, 0, 10);
                        
                        foreach ($hospitalsToShow as $hospital): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-hospital">
                                    <?php echo $hospital['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($hospital['name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($hospital['city'] ?? 'N/A'); ?></td>
                            <td>PKR <?php echo number_format($hospital['price'] ?? 0); ?></td>
                            <td><?php echo $hospital['rating'] ?? 'N/A'; ?>/5</td>
                            <td><?php echo htmlspecialchars(substr($hospital['address'] ?? '', 0, 40)); ?>...</td>
                            <td>
                                <?php if ($hospital['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoHospitals)): ?>
                        <tr>
                            <td colspan="7" class="text-center">No hospitals found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoHospitals) > 10 && !$show_all): ?>
                        <a href="?show_all=true#hospitals" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoHospitals); ?>) Hospitals
                        </a>
                    <?php elseif($show_all && !empty($mongoHospitals)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($hospitalsToShow); ?> of <?php echo count($mongoHospitals); ?> hospitals
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Houses (Rent) Collection -->
        <div class="data-table">
            <h4>
                <i class="fas fa-home me-2"></i>Houses/Rent Collection 
                <span class="badge bg-secondary"><?php echo count($mongoHouses); ?> documents</span>
            </h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>City</th>
                            <th>Price</th>
                            <th>Rating</th>
                            <th>Bedrooms</th>
                            <th>Address</th>
                            <th>Synced</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sort by price descending
                        usort($mongoHouses, function($a, $b) {
                            return ($b['price'] ?? 0) - ($a['price'] ?? 0);
                        });
                        
                        // Display all or only 10 based on show_all parameter
                        $housesToShow = $show_all ? $mongoHouses : array_slice($mongoHouses, 0, 10);
                        
                        foreach ($housesToShow as $house): 
                        ?>
                        <tr>
                            <td>
                                <span class="badge badge-house">
                                    <?php echo $house['mysql_id'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($house['name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($house['city'] ?? 'N/A'); ?></td>
                            <td>PKR <?php echo number_format($house['price'] ?? 0); ?></td>
                            <td><?php echo $house['rating'] ?? 'N/A'; ?>/5</td>
                            <td><?php echo $house['bedrooms'] ?? 'N/A'; ?></td>
                            <td><?php echo htmlspecialchars(substr($house['address'] ?? '', 0, 40)); ?>...</td>
                            <td>
                                <?php if ($house['synced_to_mongo'] ?? false): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($mongoHouses)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No houses/rent properties found in MongoDB</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div class="pagination-controls">
                    <?php if(count($mongoHouses) > 10 && !$show_all): ?>
                        <a href="?show_all=true#houses" class="show-all-btn">
                            <i class="fas fa-eye me-1"></i>Show All (<?php echo count($mongoHouses); ?>) Houses
                        </a>
                    <?php elseif($show_all && !empty($mongoHouses)): ?>
                        <a href="?" class="show-all-btn">
                            <i class="fas fa-eye-slash me-1"></i>Show Less
                        </a>
                    <?php endif; ?>
                    <div class="text-muted">
                        Showing <?php echo count($housesToShow); ?> of <?php echo count($mongoHouses); ?> houses
                    </div>
                </div>
            </div>
        </div>

        <!-- System Info -->
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="stats-card">
                    <h5 class="mb-3" style="color: #47a248;">
                        <i class="fas fa-info-circle me-2"></i>MongoDB Status
                    </h5>
                    <p><strong>Connection:</strong> 
                        <?php 
                        try {
                            $manager = initMongoDB();
                            if ($manager) {
                                echo '<span class="badge bg-success">Connected</span>';
                            } else {
                                echo '<span class="badge bg-danger">Disconnected</span>';
                            }
                        } catch (Exception $e) {
                            echo '<span class="badge bg-danger">Error: ' . $e->getMessage() . '</span>';
                        }
                        ?>
                    </p>
                    <p><strong>Database:</strong> spendsmart</p>
                    <p><strong>Collections:</strong> 7 collections total</p>
                    <p><strong>Order Displayed:</strong> Users → Income → Expense → Budgets → Schools → Hospitals → Houses</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stats-card">
                    <h5 class="mb-3" style="color: #00758f;">
                        <i class="fas fa-database me-2"></i>Collection Summary
                    </h5>
                    <p><strong>Total Documents:</strong> 
                        <?php 
                        $total = count($mongoUsers) + count($mongoIncome) + count($mongoExpense) + 
                                count($mongoBudgets) + count($mongoSchools) + 
                                count($mongoHospitals) + count($mongoHouses);
                        echo $total;
                        ?>
                    </p>
                    <p><strong>Last Updated:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                    <p><strong>Search Status:</strong> 
                        <?php if(!empty($search_user_id)): ?>
                            <span class="badge bg-info">Searching User ID: <?php echo htmlspecialchars($search_user_id); ?></span>
                        <?php else: ?>
                            <span class="badge bg-success">Showing All Users</span>
                        <?php endif; ?>
                    </p>
                    <div class="mt-3">
                        <a href="mongodb_dashboard.php" class="btn btn-outline-success me-2">
                            <i class="fas fa-sync-alt me-2"></i>Refresh All Data
                        </a>
                        <?php if($show_all): ?>
                            <a href="?" class="btn btn-outline-warning">
                                <i class="fas fa-eye-slash me-2"></i>Show Less
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Scroll to specific section when clicking show all links
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const showAll = urlParams.get('show_all');
            
            if (showAll === 'true') {
                const hash = window.location.hash.substring(1);
                if (hash) {
                    setTimeout(() => {
                        const element = document.getElementById(hash);
                        if (element) {
                            element.scrollIntoView({ behavior: 'smooth' });
                        }
                    }, 100);
                }
            }
        });
    </script>
</body>
</html>