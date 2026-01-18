<?php
// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'bimbel_mahasiswa';

// Create connection
$conn = mysqli_connect($host, $username, $password, $database);

// Check connection
if (!$conn) {
    // Don't die on index.php, just return null
    $conn = null;
}

// Set charset if connected
if ($conn) {
    mysqli_set_charset($conn, "utf8");
}

// Function to check if database is connected
function isDatabaseConnected() {
    global $conn;
    return $conn !== null;
}

// Function to get database connection
function getDatabaseConnection() {
    global $conn;
    return $conn;
}

// Function to safely query database
function safeQuery($sql) {
    global $conn;
    
    if (!$conn) {
        return false;
    }
    
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        error_log("Database query error: " . mysqli_error($conn));
        return false;
    }
    
    return $result;
}

// Function to get single value
function getSingleValue($sql) {
    global $conn;
    
    if (!$conn) {
        return null;
    }
    
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_array($result);
        return $row[0];
    }
    
    return null;
}

// Function to get all rows
function getAllRows($sql) {
    global $conn;
    
    if (!$conn) {
        return [];
    }
    
    $result = mysqli_query($conn, $sql);
    $rows = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    
    return $rows;
}
?>