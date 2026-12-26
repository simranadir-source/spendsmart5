<?php
require_once 'config/database.php';

// Check sync status for all collections
function checkSyncStatus() {
    $collections = ['schools', 'hospitals', 'houses', 'budget_recommendations', 'income', 'expense'];
    
    echo "<h2>MongoDB Atlas Sync Status</h2>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Collection</th><th>MySQL Count</th><th>MongoDB Count</th><th>Sync Status</th></tr>";
    
    global $pdo;
    
    foreach ($collections as $collection) {
        // Get MySQL count
        $mysql_count = 0;
        if ($collection === 'budget_recommendations') {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $collection");
        } else {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM $collection");
        }
        if ($stmt) {
            $result = $stmt->fetch();
            $mysql_count = $result['count'] ?? 0;
        }
        
        // Get MongoDB count
        $mongo_count = count(queryMongoDB($collection));
        
        $status = ($mysql_count == $mongo_count) ? '✅ Synced' : '⚠️ Out of Sync';
        
        echo "<tr>";
        echo "<td>$collection</td>";
        echo "<td>$mysql_count</td>";
        echo "<td>$mongo_count</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

checkSyncStatus();

// Test connection
echo "<h3>Connection Test</h3>";
if (checkMongoDBConnection()) {
    echo "<p style='color: green; font-weight: bold;'>✅ MongoDB Atlas Connection: ACTIVE</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ MongoDB Atlas Connection: FAILED</p>";
}
?>