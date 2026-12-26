<?php
// Create a file called check_detailed.php
echo "<h2>Detailed PHP MongoDB Check</h2>";

// 1. Check loaded extensions
echo "<h3>Loaded Extensions:</h3>";
$extensions = get_loaded_extensions();
sort($extensions);
foreach ($extensions as $ext) {
    echo $ext . "<br>";
}

// 2. Check specifically for mongodb
echo "<h3>MongoDB Extension Details:</h3>";
if (extension_loaded('mongodb')) {
    echo "✅ mongodb extension is loaded<br>";
    
    // Check extension info
    $ext_info = shell_exec('php -i | grep -A 5 -B 5 mongodb');
    echo "<pre>" . htmlspecialchars($ext_info) . "</pre>";
} else {
    echo "❌ mongodb extension is NOT loaded<br>";
}

// 3. Check PHP version
echo "<h3>PHP Version: " . phpversion() . "</h3>";

// 4. Check include_path
echo "<h3>PHP Include Path:</h3>";
echo "<pre>" . ini_get('include_path') . "</pre>";

// 5. Check for specific classes
echo "<h3>Checking for MongoDB Classes:</h3>";
$classes_to_check = [
    'MongoDB\Driver\Manager',
    'MongoDB\Client',
    'MongoDB\Database',
    'MongoDB\Collection',
    'MongoDB\BSON\ObjectId',
    'MongoDB\BSON\UTCDateTime'
];

foreach ($classes_to_check as $class) {
    if (class_exists($class)) {
        echo "✅ $class exists<br>";
    } else {
        echo "❌ $class NOT found<br>";
    }
}
?>