<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

require_once 'config/database.php';

// Fetch data from database
try {
    // Fetch schools
    $stmt = $pdo->prepare("SELECT * FROM schools ORDER BY id DESC");
    $stmt->execute();
    $schools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch hospitals
    $stmt = $pdo->prepare("SELECT * FROM hospitals ORDER BY id DESC");
    $stmt->execute();
    $hospitals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch houses
    $stmt = $pdo->prepare("SELECT * FROM houses ORDER BY id DESC");
    $stmt->execute();
    $houses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $schools = [];
    $hospitals = [];
    $houses = [];
    error_log("Database error: " . $e->getMessage());
}

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'];
    $table = $_POST['table'];
    
    if ($action == 'add') {
        $name = $_POST['name'];
        $address = $_POST['address'];
        $city = $_POST['city'];
        $price = $_POST['price'];
        $rating = $_POST['rating'];
        $description = $_POST['description'];
        
        // Handle image upload
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $fileName = time() . '_' . basename($_FILES['image']['name']);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $image = $targetPath;
            }
        }
        
        if ($table == 'houses') {
            $bedrooms = $_POST['bedrooms'];
            if ($image) {
                $stmt = $pdo->prepare("INSERT INTO $table (name, address, city, price, rating, description, bedrooms, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $address, $city, $price, $rating, $description, $bedrooms, $image]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO $table (name, address, city, price, rating, description, bedrooms) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $address, $city, $price, $rating, $description, $bedrooms]);
            }
            
            // SYNC TO MONGODB - FIXED COLLECTION NAME
            $mysql_id = $pdo->lastInsertId();
            $mongoData = [
                'mysql_id' => (int)$mysql_id,
                'name' => $name,
                'address' => $address,
                'city' => $city,
                'price' => (float)$price,
                'rating' => (float)$rating,
                'description' => $description,
                'bedrooms' => (int)$bedrooms,
                'image' => $image,
                'type' => 'house',
                'created_at' => date('Y-m-d H:i:s'),
                'synced_to_mongo' => true
            ];
            syncToMongoDB('houses', $mongoData); // Changed from 'properties' to 'houses'
            
        } else {
            if ($image) {
                $stmt = $pdo->prepare("INSERT INTO $table (name, address, city, price, rating, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $address, $city, $price, $rating, $description, $image]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO $table (name, address, city, price, rating, description) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $address, $city, $price, $rating, $description]);
            }
            
            // SYNC TO MONGODB - FIXED COLLECTION NAMES
            $mysql_id = $pdo->lastInsertId();
            if ($table == 'schools') {
                $mongoCollection = 'schools';
                $type = 'school';
            } else {
                $mongoCollection = 'hospitals';
                $type = 'hospital';
            }
            
            $mongoData = [
                'mysql_id' => (int)$mysql_id,
                'name' => $name,
                'address' => $address,
                'city' => $city,
                'price' => (float)$price,
                'rating' => (float)$rating,
                'description' => $description,
                'image' => $image,
                'type' => $type,
                'created_at' => date('Y-m-d H:i:s'),
                'synced_to_mongo' => true
            ];
            syncToMongoDB($mongoCollection, $mongoData); // Use correct collection name
            
        }
        
        // Refresh the page after successful insertion
        header('Location: admin.php?success=1');
        exit;
        
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        
        // Get image path before deleting to remove the file
        $stmt = $pdo->prepare("SELECT image FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        
        if ($row && $row['image'] && file_exists($row['image'])) {
            unlink($row['image']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        
        // DELETE FROM MONGODB - FIXED COLLECTION NAMES
        if ($table == 'schools') {
            deleteFromMongoDB('schools', ['mysql_id' => (int)$id]);
        } elseif ($table == 'hospitals') {
            deleteFromMongoDB('hospitals', ['mysql_id' => (int)$id]);
        } else {
            deleteFromMongoDB('houses', ['mysql_id' => (int)$id]);
        }
        
        // Refresh the page after successful deletion
        header('Location: admin.php?deleted=1');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SpendSmart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --secondary-blue: #3b82f6;
            --accent-purple: #a855f7;
            --location-red: #ff4757;
            --dark-bg: #0f0f23;
            --darker-bg: #0a0a1a;
            --card-bg: #1a1a2e;
            --card-hover: #252547;
            --white: #ffffff;
            --light-text: #e2e8f0;
            --text-primary: #ffffff;
            --text-secondary: #f1f5f9;
            --gradient: linear-gradient(135deg, var(--primary-purple) 0%, var(--secondary-blue) 100%);
            --gradient-hover: linear-gradient(135deg, var(--accent-purple) 0%, #2563eb 100%);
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
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: 
                radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(59, 130, 246, 0.1) 0%, transparent 50%);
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
            animation: floatParticle 20s infinite linear;
            opacity: 0.1;
        }

        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.1;
            }
            90% {
                opacity: 0.1;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }

        /* Enhanced Navbar */
        .navbar {
            background: rgba(10, 10, 26, 0.95) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(139, 92, 246, 0.3);
            padding: 1rem 0;
            box-shadow: 0 4px 30px rgba(139, 92, 246, 0.2);
        }

        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--white) !important;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-container {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: var(--gradient);
            box-shadow: var(--glow);
        }

        .logo-container img {
            width: 25px;
            height: 25px;
            filter: brightness(0) invert(1);
        }

        .logout-btn {
            background: rgba(255, 71, 87, 0.2);
            border: 1px solid rgba(255, 71, 87, 0.4);
            color: var(--white);
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 71, 87, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 0 15px rgba(255, 71, 87, 0.4);
        }

        /* Enhanced Cards */
        .card {
            background: var(--card-bg);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            position: relative;
            backdrop-filter: blur(10px);
        }

        .card:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: var(--glow), 0 25px 50px rgba(0, 0, 0, 0.4);
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient);
            animation: gradientShift 3s ease infinite;
        }

        @keyframes gradientShift {
            0% {
                background: var(--gradient);
            }
            50% {
                background: linear-gradient(135deg, var(--accent-purple) 0%, #2563eb 100%);
            }
            100% {
                background: var(--gradient);
            }
        }

        .card-header {
            background: rgba(139, 92, 246, 0.1);
            border-bottom: 1px solid rgba(139, 92, 246, 0.3);
            padding: 1.5rem;
        }

        .card-header h5 {
            color: var(--text-primary);
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h5 i {
            color: var(--primary-purple);
        }

        .card-body {
            padding: 2rem;
        }

        /* Form Styling */
        .form-label {
            color: var(--light-text);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.3);
            color: var(--text-primary);
            transform: translateY(-2px);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .form-select option {
            background: var(--card-bg);
            color: var(--white);
        }

        /* Enhanced File Upload */
        .file-upload-container {
            position: relative;
            margin-bottom: 1rem;
        }

        .file-upload-label {
            display: block;
            width: 100%;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.08);
            border: 2px dashed rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--light-text);
        }

        .file-upload-label:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: var(--primary-purple);
            transform: translateY(-2px);
        }

        .file-upload-label.dragover {
            background: rgba(139, 92, 246, 0.2);
            border-color: var(--primary-purple);
            box-shadow: 0 0 20px rgba(139, 92, 246, 0.3);
        }

        .file-upload-label i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
            color: var(--primary-purple);
        }

        .file-upload-input {
            position: absolute;
            left: -9999px;
            opacity: 0;
        }

        .file-name {
            margin-top: 0.5rem;
            font-size: 0.9rem;
            color: var(--primary-purple);
            font-weight: 600;
        }

        /* Image Preview */
        .image-preview {
            width: 100%;
            height: 200px;
            border: 2px dashed rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 1rem;
            background: rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
            position: relative;
        }

        .image-preview:hover {
            border-color: var(--primary-purple);
            background: rgba(255, 255, 255, 0.08);
        }

        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
            display: none;
            border-radius: 8px;
        }

        .image-preview .placeholder {
            color: rgba(255, 255, 255, 0.5);
            text-align: center;
            padding: 1rem;
        }

        .image-preview .placeholder i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .remove-image {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(255, 71, 87, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .image-preview:hover .remove-image {
            opacity: 1;
        }

        .remove-image:hover {
            background: rgba(255, 71, 87, 1);
            transform: scale(1.1);
        }

        /* Buttons */
        .btn-primary {
            background: var(--gradient);
            border: none;
            border-radius: 12px;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }

        .btn-primary:hover {
            background: var(--gradient-hover);
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 20px rgba(139, 92, 246, 0.5);
        }

        .btn-primary::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .btn-primary:hover::after {
            left: 100%;
        }

        .btn-danger {
            background: rgba(255, 71, 87, 0.2);
            border: 1px solid rgba(255, 71, 87, 0.4);
            color: var(--white);
            border-radius: 8px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: rgba(255, 71, 87, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 71, 87, 0.4);
        }

        /* Tables */
        .table {
            color: var(--white) !important;
            margin: 0;
        }

        .table-responsive {
            border-radius: 15px;
            overflow: hidden;
        }

        .table thead th {
            background: rgba(139, 92, 246, 0.2);
            border-bottom: 2px solid rgba(139, 92, 246, 0.4);
            color: var(--white) !important;
            font-weight: 700;
            padding: 1rem;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            vertical-align: middle;
            transition: all 0.3s ease;
            color: var(--white) !important;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover td {
            background: rgba(139, 92, 246, 0.1);
            transform: translateX(5px);
            color: var(--white) !important;
        }

        /* Table Images */
        .table-img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid rgba(139, 92, 246, 0.3);
        }

        .no-image {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.8rem;
            text-align: center;
            border: 2px dashed rgba(255, 255, 255, 0.2);
        }

        /* Badges */
        .badge {
            color: var(--white) !important;
            font-weight: 600;
        }

        .bg-primary {
            background: var(--primary-purple) !important;
        }

        .bg-info {
            background: var(--secondary-blue) !important;
        }

        /* Stats Cards */
        .stats-card {
            background: var(--gradient);
            color: var(--white);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--glow);
            transition: all 0.3s ease;
            border: none;
        }

        .stats-card:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 15px 30px rgba(139, 92, 246, 0.6);
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            color: var(--white);
        }

        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--white);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeInUp 0.6s ease-out both;
        }

        .stagger-animation > * {
            opacity: 0;
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.2s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.3s; }
        .stagger-animation > *:nth-child(4) { animation-delay: 0.4s; }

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

        /* Required field indicator */
        .required::after {
            content: " *";
            color: #ff4757;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .card-body {
                padding: 1.5rem;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .stats-card {
                margin-bottom: 1rem;
            }
            
            .table-img, .no-image {
                width: 40px;
                height: 40px;
            }
            
            .image-preview {
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation"></div>
    <div class="floating-particles" id="particles"></div>

    <!-- Enhanced Navbar with Logo -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <span class="navbar-brand">
                <div class="logo-container">
                    <img src="spendsmart_logo_2-removebg-preview.png" alt="SpendSmart Logo">
                </div>
                Admin Dashboard
            </span>
            <div>
                
                <a href="logout.php" class="btn logout-btn">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>Entry added successfully! Data synced to MongoDB.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-trash-alt me-2"></i>Entry deleted successfully! Data removed from MongoDB.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Stats Overview -->
        <div class="row mb-4 stagger-animation">
            <div class="col-md-4">
                <div class="stats-card fade-in">
                    <div class="stats-number"><?php echo isset($schools) ? count($schools) : 0; ?></div>
                    <div class="stats-label">Schools</div>
                    <i class="fas fa-school mt-2 fa-2x" style="color: var(--white);"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card fade-in">
                    <div class="stats-number"><?php echo isset($hospitals) ? count($hospitals) : 0; ?></div>
                    <div class="stats-label">Hospitals</div>
                    <i class="fas fa-hospital mt-2 fa-2x" style="color: var(--white);"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card fade-in">
                    <div class="stats-number"><?php echo isset($houses) ? count($houses) : 0; ?></div>
                    <div class="stats-label">Houses</div>
                    <i class="fas fa-home mt-2 fa-2x" style="color: var(--white);"></i>
                </div>
            </div>
        </div>

        <div class="row stagger-animation">
            <!-- Add New Entry Card -->
            <div class="col-md-4">
                <div class="card fade-in">
                    <div class="card-header">
                        <h5><i class="fas fa-plus-circle"></i> Add New Entry</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="addForm" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label class="form-label required">Category</label>
                                <select class="form-select" name="table" required>
                                    <option value="">Select Category</option>
                                    <option value="schools">🏫 School</option>
                                    <option value="hospitals">🏥 Hospital</option>
                                    <option value="houses">🏠 House</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Image</label>
                                <div class="file-upload-container">
                                    <label for="imageInput" class="file-upload-label" id="fileUploadLabel">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <span>Choose Image File</span>
                                        <div class="file-name" id="fileName">No file chosen</div>
                                    </label>
                                    <input type="file" class="file-upload-input" name="image" id="imageInput" accept="image/*" required>
                                </div>
                                <div class="image-preview" id="imagePreview">
                                    <div class="placeholder">
                                        <i class="fas fa-image"></i>
                                        <div>Image Preview</div>
                                    </div>
                                    <img id="previewImage" src="" alt="Preview">
                                    <button type="button" class="remove-image" id="removeImage" title="Remove image">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Name</label>
                                <input type="text" class="form-control" name="name" placeholder="Enter name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Address</label>
                                <textarea class="form-control" name="address" placeholder="Enter full address" rows="2" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">City</label>
                                <select class="form-select" name="city" required>
                                    <option value="">Select City</option>
                                    <option value="Karachi">Karachi</option>
                                    <option value="Lahore">Lahore</option>
                                    <option value="Islamabad">Islamabad</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Price (PKR)</label>
                                <input type="number" class="form-control" name="price" placeholder="Enter price" min="0" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Rating (1-5)</label>
                                <input type="number" class="form-control" name="rating" min="1" max="5" step="0.1" placeholder="4.5" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label required">Description</label>
                                <textarea class="form-control" name="description" placeholder="Enter description" rows="3" required></textarea>
                            </div>
                            <div class="mb-3" id="bedroomsField" style="display: none;">
                                <label class="form-label required">Bedrooms</label>
                                <input type="number" class="form-control" name="bedrooms" placeholder="Number of bedrooms" min="1">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-plus me-2"></i>Add Entry
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Data Tables -->
            <div class="col-md-8">
                <!-- Schools Table -->
                <div class="card mb-4 fade-in">
                    <div class="card-header">
                        <h5><i class="fas fa-school"></i> Schools (<?php echo isset($schools) ? count($schools) : 0; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>City</th>
                                        <th>Price</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($schools) && !empty($schools)): ?>
                                        <?php foreach ($schools as $school): ?>
                                        <tr>
                                            <td>
                                                <?php if ($school['image']): ?>
                                                    <img src="<?php echo htmlspecialchars($school['image']); ?>" alt="School Image" class="table-img">
                                                <?php else: ?>
                                                    <div class="no-image">No Image</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($school['name']); ?></td>
                                            <td><?php echo htmlspecialchars($school['city']); ?></td>
                                            <td>PKR <?php echo number_format($school['price']); ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $school['rating']; ?>/5</span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="table" value="schools">
                                                    <input type="hidden" name="id" value="<?php echo $school['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this school?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No schools found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Hospitals Table -->
                <div class="card mb-4 fade-in">
                    <div class="card-header">
                        <h5><i class="fas fa-hospital"></i> Hospitals (<?php echo isset($hospitals) ? count($hospitals) : 0; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>City</th>
                                        <th>Price</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($hospitals) && !empty($hospitals)): ?>
                                        <?php foreach ($hospitals as $hospital): ?>
                                        <tr>
                                            <td>
                                                <?php if ($hospital['image']): ?>
                                                    <img src="<?php echo htmlspecialchars($hospital['image']); ?>" alt="Hospital Image" class="table-img">
                                                <?php else: ?>
                                                    <div class="no-image">No Image</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($hospital['name']); ?></td>
                                            <td><?php echo htmlspecialchars($hospital['city']); ?></td>
                                            <td>PKR <?php echo number_format($hospital['price']); ?></td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $hospital['rating']; ?>/5</span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="table" value="hospitals">
                                                    <input type="hidden" name="id" value="<?php echo $hospital['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this hospital?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No hospitals found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Houses Table -->
                <div class="card fade-in">
                    <div class="card-header">
                        <h5><i class="fas fa-home"></i> Houses (<?php echo isset($houses) ? count($houses) : 0; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Name</th>
                                        <th>City</th>
                                        <th>Price</th>
                                        <th>Bedrooms</th>
                                        <th>Rating</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (isset($houses) && !empty($houses)): ?>
                                        <?php foreach ($houses as $house): ?>
                                        <tr>
                                            <td>
                                                <?php if ($house['image']): ?>
                                                    <img src="<?php echo htmlspecialchars($house['image']); ?>" alt="House Image" class="table-img">
                                                <?php else: ?>
                                                    <div class="no-image">No Image</div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($house['name']); ?></td>
                                            <td><?php echo htmlspecialchars($house['city']); ?></td>
                                            <td>PKR <?php echo number_format($house['price']); ?></td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $house['bedrooms']; ?> beds</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary"><?php echo $house['rating']; ?>/5</span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="table" value="houses">
                                                    <input type="hidden" name="id" value="<?php echo $house['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this house?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No houses found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Create floating particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 20;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                const size = Math.random() * 6 + 2;
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 25 + 15;
                const animationDelay = Math.random() * 5;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.animationDuration = `${animationDuration}s`;
                particle.style.animationDelay = `${animationDelay}s`;
                
                particlesContainer.appendChild(particle);
            }
        }

        // Show/hide bedrooms field based on category selection
        document.querySelector('select[name="table"]').addEventListener('change', function() {
            const bedroomsField = document.getElementById('bedroomsField');
            const bedroomsInput = bedroomsField.querySelector('input[name="bedrooms"]');
            
            if (this.value === 'houses') {
                bedroomsField.style.display = 'block';
                bedroomsInput.required = true;
                bedroomsField.style.animation = 'fadeInUp 0.3s ease-out';
            } else {
                bedroomsField.style.display = 'none';
                bedroomsInput.required = false;
            }
        });

        // Enhanced file upload functionality
        const fileInput = document.getElementById('imageInput');
        const fileUploadLabel = document.getElementById('fileUploadLabel');
        const fileName = document.getElementById('fileName');
        const previewImage = document.getElementById('previewImage');
        const imagePreview = document.getElementById('imagePreview');
        const placeholder = imagePreview.querySelector('.placeholder');
        const removeImageBtn = document.getElementById('removeImage');

        // File input change handler
        fileInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                fileName.textContent = file.name;
                fileUploadLabel.classList.add('has-file');
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImage.src = e.target.result;
                    previewImage.style.display = 'block';
                    placeholder.style.display = 'none';
                    imagePreview.style.borderColor = 'var(--primary-purple)';
                }
                reader.readAsDataURL(file);
            } else {
                resetFileInput();
            }
        });

        // Drag and drop functionality
        fileUploadLabel.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        fileUploadLabel.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });

        fileUploadLabel.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                const event = new Event('change');
                fileInput.dispatchEvent(event);
            }
        });

        // Remove image functionality
        removeImageBtn.addEventListener('click', function() {
            resetFileInput();
        });

        function resetFileInput() {
            fileInput.value = '';
            fileName.textContent = 'No file chosen';
            fileUploadLabel.classList.remove('has-file');
            previewImage.style.display = 'none';
            placeholder.style.display = 'flex';
            imagePreview.style.borderColor = 'rgba(255, 255, 255, 0.3)';
        }

        // Form validation
        document.getElementById('addForm').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#ff4757';
                    field.style.boxShadow = '0 0 0 3px rgba(255, 71, 87, 0.3)';
                } else {
                    field.style.borderColor = '';
                    field.style.boxShadow = '';
                }
            });
            
            // Check if file is selected
            if (!fileInput.files.length) {
                isValid = false;
                fileUploadLabel.style.borderColor = '#ff4757';
                fileUploadLabel.style.boxShadow = '0 0 0 3px rgba(255, 71, 87, 0.3)';
            } else {
                fileUploadLabel.style.borderColor = '';
                fileUploadLabel.style.boxShadow = '';
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            // Form submission animation
            const button = this.querySelector('button[type="submit"]');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding...';
            button.disabled = true;
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        });

        // Initialize particles when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            
            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('.table tbody tr');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(5px)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>