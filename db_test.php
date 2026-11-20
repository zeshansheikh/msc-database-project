<?php
// Setup check: open http://localhost/<folder>/db_test.php
// Delete this file before final submission.

require_once("database.php");

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$categories = $pdo->query("SELECT COUNT(*) FROM Category")->fetchColumn();

echo "<p>Connected to database <b>" . htmlspecialchars($db_name) . "</b>.</p>";
echo "<p>Tables (" . count($tables) . "): " . htmlspecialchars(implode(", ", $tables)) . "</p>";
echo "<p>Categories seeded: " . (int)$categories . "</p>";

?>
