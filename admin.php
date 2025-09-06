<?php
session_start();

// SQLite database connection
$db = new SQLite3('rsvp.db');

// Admin password (in a real app, store this securely, e.g., hashed in a config file)
$admin_password = 'admin123';

// Handle admin login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $password = $_POST['password'];
    if ($password === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $admin_message = "Incorrect password.";
    }
}

// Handle admin logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Handle create RSVP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_rsvp']) && isset($_SESSION['admin_logged_in'])) {
    $name = trim($_POST['name']);
    $attending = $_POST['attending'];
    $guest_names = array_filter(array_map('trim', [
        $_POST['guest1'] ?? '',
        $_POST['guest2'] ?? '',
        $_POST['guest3'] ?? '',
        $_POST['guest4'] ?? '',
        $_POST['guest5'] ?? ''
    ]));
    if (!empty($name) && in_array($attending, ['yes', 'no']) && count($guest_names) <= 5) {
        $guest_names_json = json_encode($guest_names);
        $stmt = $db->prepare('INSERT INTO rsvps (name, attending, guest_names) VALUES (:name, :attending, :guest_names)');
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $stmt->bindValue(':attending', $attending, SQLITE3_TEXT);
        $stmt->bindValue(':guest_names', $guest_names_json, SQLITE3_TEXT);
        $stmt->execute();
        $admin_message = "RSVP created successfully!";
    } else {
        $admin_message = "Invalid input. Please ensure name is not empty and no more than 5 guests are listed.";
    }
}

// Handle update RSVP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rsvp']) && isset($_SESSION['admin_logged_in'])) {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $attending = $_POST['attending'];
    $guest_names = array_filter(array_map('trim', [
        $_POST['guest1'] ?? '',
        $_POST['guest2'] ?? '',
        $_POST['guest3'] ?? '',
        $_POST['guest4'] ?? '',
        $_POST['guest5'] ?? ''
    ]));
    if (!empty($name) && in_array($attending, ['yes', 'no']) && count($guest_names) <= 5) {
        $guest_names_json = json_encode($guest_names);
        $stmt = $db->prepare('UPDATE rsvps SET name = :name, attending = :attending, guest_names = :guest_names WHERE id = :id');
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $stmt->bindValue(':attending', $attending, SQLITE3_TEXT);
        $stmt->bindValue(':guest_names', $guest_names_json, SQLITE3_TEXT);
        $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
        $stmt->execute();
        $admin_message = "RSVP updated successfully!";
    } else {
        $admin_message = "Invalid input. Please ensure name is not empty and no more than 5 guests are listed.";
    }
}

// Handle delete RSVP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rsvp']) && isset($_SESSION['admin_logged_in'])) {
    $id = (int)$_POST['id'];
    $stmt = $db->prepare('DELETE FROM rsvps WHERE id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    $admin_message = "RSVP deleted successfully!";
}

// Fetch RSVP for editing
$edit_rsvp = null;
if (isset($_GET['edit']) && isset($_SESSION['admin_logged_in'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare('SELECT * FROM rsvps WHERE id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $result = $stmt->execute();
    $edit_rsvp = $result->fetchArray(SQLITE3_ASSOC);
    if ($edit_rsvp) {
        $edit_rsvp['guest_names'] = json_decode($edit_rsvp['guest_names'], true);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - RSVP Application</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .admin-container { margin: 20px 0; padding: 20px; border: 1px solid #ccc; border-radius: 5px; }
        .error { color: red; }
        .success { color: green; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .guest-field { margin-bottom: 10px; }
        .action-buttons form { display: inline; }
        .action-buttons button { margin: 0 5px; }
    </style>
</head>
<body>
    <h1>Admin Panel</h1>

    <div class="admin-container">
        <?php if (!isset($_SESSION['admin_logged_in'])): ?>
            <h2>Admin Login</h2>
            <?php if (isset($admin_message)): ?>
                <p class="error"><?php echo htmlspecialchars($admin_message); ?></p>
            <?php endif; ?>
            <form method="POST" action="">
                <label for="password">Admin Password:</label><br>
                <input type="password" id="password" name="password" required><br><br>
                <input type="submit" name="admin_login" value="Login">
            </form>
        <?php else: ?>
            <p><a href="?logout=1">Logout</a></p>
            <?php if (isset($admin_message)): ?>
                <p class="<?php echo strpos($admin_message, 'successfully') !== false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($admin_message); ?>
                </p>
            <?php endif; ?>

            <!-- Create/Edit RSVP Form -->
            <h2><?php echo $edit_rsvp ? 'Edit RSVP' : 'Create New RSVP'; ?></h2>
            <form method="POST" action="">
                <?php if ($edit_rsvp): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_rsvp['id']; ?>">
                <?php endif; ?>
                <label for="name">Name:</label><br>
                <input type="text" id="name" name="name" value="<?php echo $edit_rsvp ? htmlspecialchars($edit_rsvp['name']) : ''; ?>" required><br><br>

                <label>Will you attend?</label><br>
                <input type="radio" id="yes" name="attending" value="yes" <?php echo $edit_rsvp && $edit_rsvp['attending'] === 'yes' ? 'checked' : ''; ?> required>
                <label for="yes">Yes</label>
                <input type="radio" id="no" name="attending" value="no" <?php echo $edit_rsvp && $edit_rsvp['attending'] === 'no' ? 'checked' : ''; ?>>
                <label for="no">No</label><br><br>

                <label>Guest Names (up to 5):</label><br>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div class="guest-field">
                        <input type="text" name="guest<?php echo $i; ?>" placeholder="Guest <?php echo $i; ?> Name"
                               value="<?php echo $edit_rsvp && isset($edit_rsvp['guest_names'][$i-1]) ? htmlspecialchars($edit_rsvp['guest_names'][$i-1]) : ''; ?>">
                    </div>
                <?php endfor; ?><br>

                <input type="submit" name="<?php echo $edit_rsvp ? 'update_rsvp' : 'create_rsvp'; ?>" value="<?php echo $edit_rsvp ? 'Update RSVP' : 'Create RSVP'; ?>">
                <?php if ($edit_rsvp): ?>
                    <a href="admin.php">Cancel Edit</a>
                <?php endif; ?>
            </form>

            <!-- RSVP List -->
            <h2>RSVP Responses</h2>
            <table>
                <tr>
                    <th>Name</th>
                    <th>Attending</th>
                    <th>Guests</th>
                    <th>Submitted At</th>
                    <th>Actions</th>
                </tr>
                <?php
                $results = $db->query('SELECT * FROM rsvps ORDER BY created_at DESC');
                while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
                    $guest_names = json_decode($row['guest_names'], true);
                    $guest_list = !empty($guest_names) ? implode(', ', array_map('htmlspecialchars', $guest_names)) : 'None';
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['attending']) . "</td>";
                    echo "<td>" . $guest_list . "</td>";
                    echo "<td>" . $row['created_at'] . "</td>";
                    echo "<td class='action-buttons'>";
                    echo "<a href='admin.php?edit=" . $row['id'] . "'>Edit</a>";
                    echo "<form method='POST' action='' onsubmit='return confirm(\"Are you sure you want to delete this RSVP?\");'>";
                    echo "<input type='hidden' name='id' value='" . $row['id'] . "'>";
                    echo "<button type='submit' name='delete_rsvp'>Delete</button>";
                    echo "</form>";
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        <?php endif; ?>
    </div>
    <p><a href="index.php">Back to RSVP Form</a></p>
</body>
</html>