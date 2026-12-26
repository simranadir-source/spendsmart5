<?php
require_once 'config/database.php';

echo "<h2>Testing MongoDB Atlas Connection</h2>";

// Test connection
if (checkMongoDBConnection()) {
    echo "<p style='color: green;'>✅ Connected to MongoDB Atlas successfully!</p>";
} else {
    echo "<p style='color: red;'>❌ Failed to connect to MongoDB Atlas</p>";
}

// Test inserting a sample document
$testData = [
    'mysql_id' => 999999,
    'test_field' => 'MongoDB Atlas connection test',
    'created_at' => date('Y-m-d H:i:s'),
    'synced_to_mongo' => true
];

if (syncToMongoDB('test_collection', $testData)) {
    echo "<p style='color: green;'>✅ Test document inserted successfully!</p>";
} else {
    echo "<p style='color: red;'>❌ Failed to insert test document</p>";
}

// Test querying
$results = queryMongoDB('test_collection', ['mysql_id' => 999999]);
if (!empty($results)) {
    echo "<p style='color: green;'>✅ Test document retrieved successfully!</p>";
    echo "<pre>" . print_r($results, true) . "</pre>";
} else {
    echo "<p style='color: red;'>❌ Failed to retrieve test document</p>";
}

// Clean up test data
deleteFromMongoDB('test_collection', ['mysql_id' => 999999]);
echo "<p style='color: blue;'>🧹 Test data cleaned up</p>";
?>