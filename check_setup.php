<?php
echo "<h1>MongoDB Setup Check</h1>";

// Check PHP version
echo "<h3>PHP Information:</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "PHP Ini File: " . php_ini_loaded_file() . "<br>";

// Check loaded extensions
echo "<h3>Loaded Extensions:</h3>";
$extensions = get_loaded_extensions();
echo "<pre>";
foreach ($extensions as $ext) {
    echo $ext . "\n";
}
echo "</pre>";

// Specifically check for mongodb
echo "<h3>Checking MongoDB Extension:</h3>";
if (extension_loaded('mongodb')) {
    echo "<span style='color:green; font-weight:bold;'>✅ MongoDB extension is LOADED</span><br>";
    echo "MongoDB Extension Version: " . phpversion('mongodb') . "<br>";
} else {
    echo "<span style='color:red; font-weight:bold;'>❌ MongoDB extension is NOT LOADED</span><br>";
}

// Check if classes exist
echo "<h3>Checking Required Classes:</h3>";
$classes = ['MongoDB\Driver\Manager', 'MongoDB\Driver\BulkWrite', 'MongoDB\Driver\Query', 'MongoDB\BSON\UTCDateTime'];
foreach ($classes as $class) {
    if (class_exists($class)) {
        echo "<span style='color:green;'>✅ $class exists</span><br>";
    } else {
        echo "<span style='color:red;'>❌ $class NOT found</span><br>";
    }
}

// Check PHP info
echo "<h3>Full PHP Info:</h3>";
phpinfo();
?>