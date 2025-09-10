<?php

// Simple PHP server test
echo "Simple PHP server test - " . date('Y-m-d H:i:s') . "\n";
echo "Server: " . $_SERVER['SERVER_NAME'] ?? 'localhost' . "\n";
echo "Port: " . $_SERVER['SERVER_PORT'] ?? '8080' . "\n";
echo "Request URI: " . $_SERVER['REQUEST_URI'] ?? '/' . "\n";
echo "Method: " . $_SERVER['REQUEST_METHOD'] ?? 'GET' . "\n";

?>