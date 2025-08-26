<?php
// Database config
$servername = "localhost";
$username = "root"; // XAMPP default
$password = "";     // XAMPP default
$dbname = "search_demo";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("DB Connection Failed: " . $conn->connect_error); }

$search = $_POST['search'] ?? "";
$mode   = $_POST['mode'] ?? "secure";

// ---- LOGGING ----
$logFile = "logs.txt";
file_put_contents($logFile, "[".date("Y-m-d H:i:s")."] Mode: ".$mode." | Query: ".$search."\n", FILE_APPEND);

// ---- SEARCH ----
if ($mode === "secure") {
    // Secure search (Prepared Statement ✅)
    $sql = "SELECT id, name, email FROM users WHERE name LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%".$search."%";
    $stmt->bind_param("s", $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    $secure = true;
} else {
    // Insecure search (Vulnerable ❌)
    $sql = "SELECT id, name, email FROM users WHERE name LIKE '%$search%'";
    $result = $conn->query($sql);
    $secure = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Search Results</title>
  <style>
    body { font-family: Arial; background: #f4f7f9; padding: 20px; }
    h2 { color: <?php echo $secure ? "green" : "red"; ?>; }
    table { border-collapse: collapse; width: 70%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 12px; }
    th { background: <?php echo $secure ? "#6200ea" : "#d32f2f"; ?>; color: white; }
    tr:nth-child(even) { background: #f9f9f9; }
    a { display: inline-block; margin-top: 20px; text-decoration: none; color: <?php echo $secure ? "#6200ea" : "#d32f2f"; ?>; }
  </style>
</head>
<body>
  <h2><?php echo $secure ? "🔒 Secure" : "⚠️ Unsecure"; ?> Search Results for "<?php echo htmlspecialchars($search); ?>"</h2>
  
  <?php if ($result && $result->num_rows > 0): ?>
    <table>
      <tr><th>ID</th><th>Name</th><th>Email</th></tr>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?php echo $row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['name']); ?></td>
          <td><?php echo htmlspecialchars($row['email']); ?></td>
        </tr>
      <?php endwhile; ?>
    </table>
  <?php else: ?>
    <p>No results found.</p>
  <?php endif; ?>

  <a href="search.html">⬅ Back to Search</a>
</body>
</html>
<?php
if ($mode === "secure") { $stmt->close(); }
$conn->close();
?>
