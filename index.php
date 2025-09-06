<?php
session_start();

// SQLite database setup
$db = new SQLite3('rsvp.db');
$db->exec('CREATE TABLE IF NOT EXISTS rsvps (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, attending TEXT, guest_names TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)');

// Handle RSVP form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rsvp_submit'])) {
    $name = trim($_POST['name']);
    $attending = $_POST['attending'];
    $guest_names = array_filter(array_map('trim', [
        $_POST['guest1'] ?? '',
        $_POST['guest2'] ?? '',
        $_POST['guest3'] ?? '',
        $_POST['guest4'] ?? '',
        $_POST['guest5'] ?? ''
    ])); // Remove empty guest names

    // Validate input
    if (!empty($name) && in_array($attending, ['yes', 'no']) && count($guest_names) <= 5) {
        $guest_names_json = json_encode($guest_names);
        $stmt = $db->prepare('INSERT INTO rsvps (name, attending, guest_names) VALUES (:name, :attending, :guest_names)');
        $stmt->bindValue(':name', $name, SQLITE3_TEXT);
        $stmt->bindValue(':attending', $attending, SQLITE3_TEXT);
        $stmt->bindValue(':guest_names', $guest_names_json, SQLITE3_TEXT);
        $stmt->execute();
        $message = "RSVP submitted successfully!";
    } else {
        $message = "Invalid input. Please ensure name is not empty and no more than 5 guests are listed.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RSVP Application</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .form-container { margin: 20px 0; padding: 20px; border-radius: 5px; }
        .error { color: red; }
        .success { color: green; }
        .guest-field { margin-bottom: 10px; }
    </style>
</head>
<body style="background: linear-gradient(#decb63, #e6d889);">
    
    <center>
        <img width="50%" src="https://kyle-robyn-wedding.s3.us-east-2.amazonaws.com/kandr.png" alt="">
    </center>

    <!-- RSVP Form -->
    <div class="form-container" style="background-color: white; box-shadow: 0 0 15px 5px rgba(0, 0, 0, 0.5);">
        <center>
            <h2 style="color: #06460e;" >Submit Your RSVP</h2>
            <?php if (isset($message)): ?>
                <p class="<?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>
            <center style="width: 100%;">
                <form method="POST" action="">
                    <center >
                    <style>
                        label {
                            color: #06460e;
                        }
                    </style>
                    <div id="top" style="text-align: left;">
                        <label style="color: #06460e;" for="name">Name:</label><br><br>
                        <input style="width: 100%;" type="text" id="name" name="name" required><br><br>

                        <label>Will you attend?</label><br><br>
                        <input type="radio" id="yes" name="attending" value="yes" required>
                        <label for="yes">Yes</label>
                        <input type="radio" id="no" name="attending" value="no">
                        <label for="no">No</label><br><br>
                    </div>
                    <div id="bottom" style="text-align: left;" >
                    <label>Guest Names (Confirm your guests):</label><br><br>
                        <div class="guest-field">
                            <input style="width: 100%;"  type="text" name="guest1" placeholder="Guest 1 Name">
                        </div>
                        <div class="guest-field">
                            <input style="width: 100%;"  type="text" name="guest2" placeholder="Guest 2 Name">
                        </div>
                        <div class="guest-field">
                            <input style="width: 100%;"  type="text" name="guest3" placeholder="Guest 3 Name">
                        </div>
                    </div>
                    </center>
                    <center>
                        <div >
                            <input style="border: none; background-color: #06460e; border-radius: 4px;
                             padding: 6px 14px 6px 14px; color: white;" type="submit" name="rsvp_submit" value="Submit RSVP">
                        </div>
                    </center>
                        
                </form>
            </center>
        </center>
        
    </div>
    <div>
        <img style=" border-radius: 5px; box-shadow: 0 0 15px 5px rgba(0, 0, 0, 0.5);" width="100%" src="https://kyle-robyn-wedding.s3.us-east-2.amazonaws.com/joy.jpg"
         alt="">
    </div>
    
    <!-- Admin Link -->
    <div style="text-align: right; font-size: x-small">
        <p><a href="admin.php">Admin Panel</a></p>
    </div>
</body>
</html>