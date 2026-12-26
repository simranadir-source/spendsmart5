<?php
require_once 'config/database.php';

echo "<h1>MongoDB Atlas Connection Test</h1>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MongoDB Extension: " . phpversion('mongodb') . "</p>";

// Test 1: Basic connection
echo "<h2>Test 1: Basic Connection</h2>";
$result = testMongoDBConnection();
echo "<p><strong>Result:</strong> $result</p>";

// Test 2: Try to insert a test document
echo "<h2>Test 2: Insert Test Document</h2>";
$testData = [
    'mysql_id' => 999999,
    'test_field' => 'MongoDB Atlas Connection Test',
    'description' => 'This is a test document to verify MongoDB Atlas connection',
    'created_at' => date('Y-m-d H:i:s'),
    'test_timestamp' => time()
];

if (syncToMongoDB('test_collection', $testData)) {
    echo "<p style='color: green; font-weight: bold;'>✅ Test document inserted successfully!</p>";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ Failed to insert test document</p>";
}

// Test 3: Query the test document
echo "<h2>Test 3: Query Test Document</h2>";
$results = queryMongoDB('test_collection', ['mysql_id' => 999999]);
if (!empty($results)) {
    echo "<p style='color: green; font-weight: bold;'>✅ Test document retrieved successfully!</p>";
    echo "<pre>" . print_r($results, true) . "</pre>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ No test document found (might be inserted but not visible yet)</p>";
}

// Test 4: List collections
echo "<h2>Test 4: List Collections</h2>";
$collections = listMongoCollections();
if (!empty($collections)) {
    echo "<p>Collections in database '" . MONGO_DB_NAME . "':</p>";
    echo "<ul>";
    foreach ($collections as $collection) {
        echo "<li>$collection</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>No collections found or couldn't connect</p>";
}

// Test 5: Get database stats
echo "<h2>Test 5: Database Statistics</h2>";
$stats = getMongoDBStats();
if ($stats) {
    echo "<pre>" . print_r($stats, true) . "</pre>";
} else {
    echo "<p style='color: orange;'>Could not retrieve database statistics</p>";
}

// Test 6: Clean up test data
echo "<h2>Test 6: Clean Up</h2>";
if (deleteFromMongoDB('test_collection', ['mysql_id' => 999999])) {
    echo "<p style='color: blue;'>🧹 Test document deleted</p>";
} else {
    echo "<p style='color: orange;'>⚠️ Could not delete test document (might not exist)</p>";
}

// Test 7: Verify cleanup
$resultsAfter = queryMongoDB('test_collection', ['mysql_id' => 999999]);
if (empty($resultsAfter)) {
    echo "<p style='color: green;'>✅ Cleanup verified - no test documents remain</p>";
} else {
    echo "<p style='color: red;'>❌ Test documents still exist after cleanup</p>";
}

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>If all tests pass, your MongoDB Atlas connection is working!</li>";
echo "<li>If tests fail, check your MongoDB Atlas network settings</li>";
echo "<li>Make sure your IP address is whitelisted in MongoDB Atlas</li>";
echo "<li>Verify your username and password in the connection string</li>";
echo "</ol>";

// Check error log
echo "<h2>Error Log Check</h2>";
$error_log = ini_get('error_log');
echo "<p>Error log file: $error_log</p>";
?>