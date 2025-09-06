<?php
session_start();
include 'db_connection.php';

// Fetch the avatars from the database
$query = "SELECT * FROM avatars";
$result = $conn->query($query);

$user_id = $_SESSION['user_id']; // Assuming user is logged in

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['avatar_id'])) {
        // If user selects a pre-defined avatar
        $avatar_id = $_POST['avatar_id'];

        // Update user's avatar
        $updateAvatarQuery = "UPDATE users SET avatar_id = ? WHERE id = ?";
        $stmt = $conn->prepare($updateAvatarQuery);
        $stmt->bind_param("ii", $avatar_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
        // Redirect user to dashboard or profile page
        header("Location: dashboard.php");
        exit();
    } elseif (isset($_FILES['custom_avatar'])) {
        // Handle custom avatar upload
        $file = $_FILES['custom_avatar'];

        // Validate and process the uploaded file
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);

        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            // Save the uploaded file to the server
            $upload_dir = 'uploads/avatars/';
            $avatar_path = $upload_dir . uniqid() . '.' . $file_extension;
            move_uploaded_file($file['tmp_name'], $avatar_path);

            // Update user's custom avatar path
            $updateAvatarQuery = "UPDATE users SET custom_avatar_path = ? WHERE id = ?";
            $stmt = $conn->prepare($updateAvatarQuery);
            $stmt->bind_param("si", $avatar_path, $user_id);
            $stmt->execute();
            $stmt->close();

            // Redirect user to dashboard or profile page
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Invalid file type. Please upload a JPG or PNG image.";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Avatar Selection</title>
</head>
<body>
    <h1>Select Your Avatar</h1>

    <!-- Display error message if any -->
    <?php if (isset($error_message)) { echo "<p style='color:red;'>$error_message</p>"; } ?>

    <!-- Display pre-defined avatars -->
    <form action="avatar_selection.php" method="POST" enctype="multipart/form-data">
        <div>
            <h3>Choose from Predefined Avatars:</h3>
            <?php while ($row = $result->fetch_assoc()) { ?>
                <label>
                    <input type="radio" name="avatar_id" value="<?= $row['id'] ?>">
                    <img src="<?= $row['image_url'] ?>" alt="Avatar" width="50">
                </label>
            <?php } ?>
        </div>

        <!-- Option to upload custom avatar -->
        <div>
            <h3>Or upload your own avatar:</h3>
            <input type="file" name="custom_avatar" accept=".jpg,.jpeg,.png">
        </div>

        <button type="submit">Save Avatar</button>
    </form>
</body>
</html>
