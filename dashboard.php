<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-wallet"></i> SpendSmart
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">Welcome, <?php echo $_SESSION['user_name']; ?></span>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card text-white bg-success">
                    <div class="card-body text-center">
                        <i class="fas fa-school fa-3x mb-3"></i>
                        <h5>Find Schools</h5>
                        <p>Discover educational institutions within your budget</p>
                        <a href="index.php#search" class="btn btn-light">Search Schools</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-white bg-info">
                    <div class="card-body text-center">
                        <i class="fas fa-hospital fa-3x mb-3"></i>
                        <h5>Find Hospitals</h5>
                        <p>Locate healthcare facilities in your area</p>
                        <a href="index.php#search" class="btn btn-light">Search Hospitals</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-white bg-warning">
                    <div class="card-body text-center">
                        <i class="fas fa-home fa-3x mb-3"></i>
                        <h5>Find Houses</h5>
                        <p>Search rental properties within your budget</p>
                        <a href="index.php#search" class="btn btn-light">Search Houses</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-5">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4>Recent Searches</h4>
                        <p class="text-muted">Your search history will appear here</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>