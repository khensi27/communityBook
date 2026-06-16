<?php
define('DB_HOST', 'localhost');   
define('DB_USER', 'root');        
define('DB_PASS', '');            
define('DB_NAME', 'community_books'); 

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function redirect($url) {
    header("Location: $url");
    exit(); 
}

function sanitize($conn, $input) {
    $input = trim($input);              
    $input = htmlspecialchars($input);  
    $input = $conn->real_escape_string($input); 
    return $input;
}
?>