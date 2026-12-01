
<?php
require_once 'includes/db.php';

echo "Database connected successfully!";

$result = $conn->query("SHOW TABLES");

while ($row = $result->fetch_array()) {
    echo "<br>" . $row[0];
}
?>
