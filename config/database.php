<?php
// MySQL Database Configuration
$host = 'localhost';
$dbname = 'spendsmart';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("MySQL Connection failed: " . $e->getMessage());
}

// MongoDB Atlas Configuration - UPDATED CONNECTION STRING
define('MONGO_DB_NAME', 'spendsmart');
// Updated connection string format
define('MONGO_CONNECTION_STRING', 'mongodb+srv://simranadir:Simruu24@cluster0.wuxvbfh.mongodb.net/?retryWrites=true&w=majority&appName=Cluster0');

// Function to initialize MongoDB connection
function initMongoDB() {
    try {
        // Check if MongoDB extension is loaded
        if (!extension_loaded('mongodb')) {
            error_log('MongoDB extension not loaded');
            return null;
        }
        
        // Create MongoDB Manager with proper options
        $manager = new MongoDB\Driver\Manager(
            MONGO_CONNECTION_STRING,
            [
                'connectTimeoutMS' => 10000, // 10 seconds timeout
                'socketTimeoutMS' => 10000,  // 10 seconds socket timeout
                'serverSelectionTimeoutMS' => 10000,
            ]
        );
        
        return $manager;
        
    } catch (Exception $e) {
        error_log("MongoDB Init Error: " . $e->getMessage());
        return null;
    }
}

// Test MongoDB connection
function testMongoDBConnection() {
    try {
        $manager = initMongoDB();
        if (!$manager) {
            return "Failed to initialize MongoDB Manager";
        }
        
        // Try to ping the server
        $command = new MongoDB\Driver\Command(['ping' => 1]);
        $manager->executeCommand('admin', $command);
        
        return "Connected successfully to MongoDB Atlas!";
        
    } catch (Exception $e) {
        return "Connection failed: " . $e->getMessage();
    }
}

// MongoDB Sync Helper Functions
function syncToMongoDB($collection, $data) {
    try {
        $manager = initMongoDB();
        if (!$manager) {
            error_log("MongoDB Manager not initialized for sync");
            return false;
        }
        
        // Convert date strings to MongoDB date objects
        if (isset($data['created_at']) && is_string($data['created_at'])) {
            try {
                $timestamp = strtotime($data['created_at']);
                if ($timestamp !== false) {
                    $data['created_at'] = new MongoDB\BSON\UTCDateTime($timestamp * 1000);
                }
            } catch (Exception $e) {
                error_log("Date conversion error: " . $e->getMessage());
            }
        }
        
        // Add sync timestamp
        $data['synced_at'] = new MongoDB\BSON\UTCDateTime(time() * 1000);
        
        // Prepare bulk write
        $bulk = new MongoDB\Driver\BulkWrite();
        $bulk->insert($data);
        
        // Execute write
        $namespace = MONGO_DB_NAME . '.' . $collection;
        $writeConcern = new MongoDB\Driver\WriteConcern(MongoDB\Driver\WriteConcern::MAJORITY, 1000);
        
        $result = $manager->executeBulkWrite($namespace, $bulk, $writeConcern);
        
        $inserted = $result->getInsertedCount();
        error_log("MongoDB Sync: Inserted $inserted document(s) into $collection");
        
        return $inserted > 0;
        
    } catch (Exception $e) {
        error_log("MongoDB Sync Error ($collection): " . $e->getMessage());
        return false;
    }
}

function deleteFromMongoDB($collection, $filter) {
    try {
        $manager = initMongoDB();
        if (!$manager) return false;
        
        $bulk = new MongoDB\Driver\BulkWrite();
        
        // Ensure mysql_id is integer if it exists
        if (isset($filter['mysql_id']) && is_string($filter['mysql_id'])) {
            $filter['mysql_id'] = (int)$filter['mysql_id'];
        }
        
        $bulk->delete($filter);
        
        $namespace = MONGO_DB_NAME . '.' . $collection;
        $writeConcern = new MongoDB\Driver\WriteConcern(MongoDB\Driver\WriteConcern::MAJORITY, 1000);
        
        $result = $manager->executeBulkWrite($namespace, $bulk, $writeConcern);
        
        $deleted = $result->getDeletedCount();
        error_log("MongoDB Delete: Deleted $deleted document(s) from $collection");
        
        return $deleted > 0;
        
    } catch (Exception $e) {
        error_log("MongoDB Delete Error ($collection): " . $e->getMessage());
        return false;
    }
}

function queryMongoDB($collection, $filter = [], $options = []) {
    try {
        $manager = initMongoDB();
        if (!$manager) return [];
        
        $queryOptions = [];
        
        // Add limit if specified
        if (isset($options['limit'])) {
            $queryOptions['limit'] = (int)$options['limit'];
        }
        
        // Add sort if specified
        if (isset($options['sort'])) {
            $queryOptions['sort'] = $options['sort'];
        }
        
        $query = new MongoDB\Driver\Query($filter, $queryOptions);
        $namespace = MONGO_DB_NAME . '.' . $collection;
        
        $cursor = $manager->executeQuery($namespace, $query);
        
        $results = [];
        foreach ($cursor as $document) {
            $docArray = (array)$document;
            
            // Convert ObjectId to string
            if (isset($docArray['_id']) && $docArray['_id'] instanceof MongoDB\BSON\ObjectId) {
                $docArray['_id'] = (string)$docArray['_id'];
            }
            
            // Convert date objects to strings
            if (isset($docArray['created_at']) && $docArray['created_at'] instanceof MongoDB\BSON\UTCDateTime) {
                $docArray['created_at'] = date('Y-m-d H:i:s', $docArray['created_at']->toDateTime()->getTimestamp());
            }
            
            if (isset($docArray['synced_at']) && $docArray['synced_at'] instanceof MongoDB\BSON\UTCDateTime) {
                $docArray['synced_at'] = date('Y-m-d H:i:s', $docArray['synced_at']->toDateTime()->getTimestamp());
            }
            
            $results[] = $docArray;
        }
        
        return $results;
        
    } catch (Exception $e) {
        error_log("MongoDB Query Error ($collection): " . $e->getMessage());
        return [];
    }
}

// Function to get MongoDB document by MySQL ID
function getMongoDocByMysqlId($collection, $mysql_id) {
    $results = queryMongoDB($collection, ['mysql_id' => (int)$mysql_id], ['limit' => 1]);
    return $results[0] ?? null;
}

// Function to update MongoDB document
function updateMongoDB($collection, $filter, $update) {
    try {
        $manager = initMongoDB();
        if (!$manager) return false;
        
        $bulk = new MongoDB\Driver\BulkWrite();
        
        // Ensure mysql_id is integer if it exists
        if (isset($filter['mysql_id']) && is_string($filter['mysql_id'])) {
            $filter['mysql_id'] = (int)$filter['mysql_id'];
        }
        
        $bulk->update($filter, ['$set' => $update]);
        
        $namespace = MONGO_DB_NAME . '.' . $collection;
        $writeConcern = new MongoDB\Driver\WriteConcern(MongoDB\Driver\WriteConcern::MAJORITY, 1000);
        
        $result = $manager->executeBulkWrite($namespace, $bulk, $writeConcern);
        
        $modified = $result->getModifiedCount();
        $upserted = $result->getUpsertedCount();
        error_log("MongoDB Update: Modified $modified, Upserted $upserted in $collection");
        
        return $modified > 0 || $upserted > 0;
        
    } catch (Exception $e) {
        error_log("MongoDB Update Error ($collection): " . $e->getMessage());
        return false;
    }
}

// Function to list all collections (for debugging)
function listMongoCollections() {
    try {
        $manager = initMongoDB();
        if (!$manager) return [];
        
        $command = new MongoDB\Driver\Command(['listCollections' => 1]);
        $cursor = $manager->executeCommand(MONGO_DB_NAME, $command);
        
        $collections = [];
        foreach ($cursor as $collection) {
            $collections[] = $collection->name;
        }
        
        return $collections;
        
    } catch (Exception $e) {
        error_log("List Collections Error: " . $e->getMessage());
        return [];
    }
}

// Function to get MongoDB stats
function getMongoDBStats() {
    try {
        $manager = initMongoDB();
        if (!$manager) return null;
        
        $command = new MongoDB\Driver\Command(['dbStats' => 1]);
        $cursor = $manager->executeCommand(MONGO_DB_NAME, $command);
        
        foreach ($cursor as $stats) {
            return (array)$stats;
        }
        
        return null;
        
    } catch (Exception $e) {
        error_log("Get DB Stats Error: " . $e->getMessage());
        return null;
    }
}

// Test connection on page load (optional)
// Uncomment the next line if you want to test connection automatically
// $mongoStatus = testMongoDBConnection();
?>