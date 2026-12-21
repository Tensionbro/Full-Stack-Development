<?php
require_once __DIR__ . '/connect.php';
try {
    // Fetch all records from Resource table
    $sql = "SELECT * FROM Resources";
    $stmt = $pdo->query($sql);
    $resources = $stmt->fetchAll();
    echo "<h1>Resource Records</h1>";
    echo "<pre>";
    print_r($resources);
    echo "</pre>";
} catch (PDOException $e) {
    echo "<h2>Database query failed</h2>";
    echo "<pre>";
    echo htmlspecialchars($e->getMessage());
    echo "</pre>";
}
