<?php
require_once 'config/database.php';

if ($_POST) {
    $category = $_POST['category'];
    $city = $_POST['city'];
    $budget = $_POST['budget'];

    // Map category to table name
    $table_map = [
        'school' => 'schools',
        'hospital' => 'hospitals',
        'house' => 'houses'
    ];

    $table = $table_map[$category] ?? '';

    if ($table) {
        // Prepare SQL query
        if ($table === 'houses') {
            $sql = "SELECT *, 'house' as type FROM $table WHERE city = ? AND price <= ? ORDER BY rating DESC, price ASC";
        } else {
            $sql = "SELECT *, '$category' as type FROM $table WHERE city = ? AND price <= ? ORDER BY rating DESC, price ASC";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$city, $budget]);
        $results = $stmt->fetchAll();

        if ($results) {
            foreach ($results as $result) {
                $icon = '';
                $type_label = '';
                
                switch($result['type']) {
                    case 'school':
                        $icon = '🏫';
                        $type_label = 'School';
                        break;
                    case 'hospital':
                        $icon = '🏥';
                        $type_label = 'Hospital';
                        break;
                    case 'house':
                        $icon = '🏠';
                        $type_label = 'House';
                        break;
                }
                ?>
                <div class="col-md-6 mb-4" data-aos="fade-up">
                    <div class="result-card">
                        <?php if ($result['image'] && file_exists($result['image'])): ?>
                            <img src="<?php echo htmlspecialchars($result['image']); ?>" 
                                 alt="<?php echo htmlspecialchars($result['name']); ?>" 
                                 class="result-image">
                        <?php else: ?>
                            <div class="no-image">
                                <i class="fas fa-image"></i>
                                <div>No Image Available</div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="result-content">
                            <h4 class="result-name">
                                <?php echo $icon . ' ' . htmlspecialchars($result['name']); ?>
                            </h4>
                            
                            <div class="result-area">
                                <?php echo $type_label . ' in ' . htmlspecialchars($result['city']); ?>
                            </div>
                            
                            <p class="result-address">
                                <?php echo htmlspecialchars($result['address']); ?>
                            </p>
                            
                            <p class="result-description">
                                <?php echo htmlspecialchars($result['description']); ?>
                            </p>
                            
                            <div class="result-meta">
                                <span class="price-tag">
                                    PKR <?php echo number_format($result['price']); ?>
                                </span>
                                <span class="rating-badge">
                                    ⭐ <?php echo $result['rating']; ?>/5
                                </span>
                                <?php if ($result['type'] === 'house' && isset($result['bedrooms'])): ?>
                                    <span class="badge bg-info">
                                        🛏️ <?php echo $result['bedrooms']; ?> beds
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<div class="col-12 text-center">
                    <div class="alert alert-info" style="color: white !important; background: rgba(59, 130, 246, 0.9); border: none; border-radius: 15px; padding: 30px;">
                        <i class="fas fa-info-circle me-2 fa-lg"></i>
                        <strong>No results found matching your criteria.</strong><br>
                        Try adjusting your budget or searching in a different city.
                    </div>
                  </div>';
        }
    }
}
?>