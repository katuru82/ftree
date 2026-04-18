<?php
require_once 'db.php';

echo "<h2>🕵️ Welcome Message Debugger</h2>";

// 1. Check JSON File
$jsonFile = __DIR__ . '/../json_data/welcome.json';
if (file_exists($jsonFile)) {
    echo "✅ <b>welcome.json</b> found.<br>";
    $content = file_get_contents($jsonFile);
    echo "<pre style='background:#f4f4f4; padding:10px;'>" . htmlspecialchars($content) . "</pre>";
    $data = json_decode($content, true);
} else {
    echo "❌ <b>welcome.json</b> NOT found in json_data folder.<br>";
    $data = null;
}

// 2. Check Database Content (Before Fix)
echo "<h3>Current Database Content:</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM welcome");
    $rows = $stmt->fetchAll();
    if (count($rows) > 0) {
        echo "<table border='1' cellpadding='5'><tr><th>ID</th><th>Message</th><th>Start</th><th>Expiry</th></tr>";
        foreach ($rows as $row) {
            echo "<tr><td>{$row['id']}</td><td>{$row['message']}</td><td>{$row['start_date']}</td><td>{$row['expiry']}</td></tr>";
        }
        echo "</table>";
    } else {
        echo "⚠️ Table 'welcome' is EMPTY.<br>";
    }
} catch (Exception $e) {
    echo "❌ Error reading database: " . $e->getMessage() . "<br>";
}

// 3. Force Re-Import
if ($data) {
    echo "<h3>🔄 Attempting Re-import...</h3>";
    try {
        $pdo->exec("DELETE FROM welcome"); // Clear old data
        
        $stmt = $pdo->prepare("INSERT INTO welcome (message, start_date, expiry) VALUES (?, ?, ?)");
        
        // Handle if it's a single object or array
        $items = (array_keys($data) !== range(0, count($data) - 1)) ? [$data] : $data;
        
        $count = 0;
        foreach ($items as $item) {
            // Default to today if dates are missing
            // Handle capitalized keys from JSON (Message, Date)
            $msg = $item['Message'] ?? $item['message'] ?? '';
            $start = $item['Date'] ?? $item['start_date'] ?? date('Y-m-d');
            $expiry = $item['Expiry'] ?? $item['expiry'] ?? date('Y-m-d', strtotime('+1 year'));
            
            // Ensure ISO format
            $start = date('Y-m-d', strtotime($start));
            $expiry = date('Y-m-d', strtotime($expiry));
            
            $stmt->execute([$msg, $start, $expiry]);
            $count++;
        }
        echo "✅ Successfully re-imported $count message(s).<br>";
        
    } catch (Exception $e) {
        echo "❌ Import failed: " . $e->getMessage() . "<br>";
    }
}

echo "<br><a href='../index.html' style='background:#4A90E2; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>Go to App Dashboard</a>";
?>
