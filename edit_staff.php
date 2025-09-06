<?php
// Start session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include 'db_connection.php';

// Get the staff ID from the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $staff_id = $_GET['id'];
    $user_id = $_SESSION['user_id']; // Get logged-in user's ID
    $store_id = $_SESSION['store_id']; // Get store_id from session

    // Fetch staff data for the logged-in user and store
    $query = "SELECT * FROM staff WHERE id = ? AND user_id = ? AND store_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iii", $staff_id, $user_id, $store_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $staff = $result->fetch_assoc();
    } else {
        echo "Staff member not found or you do not have permission to edit this staff.";
        exit();
    }
} else {
    echo "Invalid staff ID.";
    exit();
}

// Handle form submission for updating the staff details
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $gender = $_POST['gender'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    // Update staff information in the database
    $update_query = "UPDATE staff SET name = ?, gender = ?, email = ?, phone = ?, address = ? WHERE id = ? AND user_id = ? AND store_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssssssii", $name, $gender, $email, $phone, $address, $staff_id, $user_id, $store_id);

    if ($stmt->execute()) {
        // Redirect to list_staff.php with success message
        header("Location: list_staff.php?msg=Staff member updated successfully");
        exit(); // Ensure the script stops after the redirect
    } else {
        echo "Error updating staff: " . $conn->error;
    }
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Staff - Tailor</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style3.css">
</head>
<body>
    <div class="container mt-4">
        <h3>Edit Staff</h3>
        <!-- Display form with current staff details -->
        <form method="POST">
            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($staff['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="gender" class="form-label">Gender</label>
                <select class="form-control" id="gender" name="gender" required>
                    <option value="Male" <?php echo ($staff['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($staff['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo ($staff['gender'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($staff['email']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="phone" class="form-label">Phone</label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($staff['phone']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($staff['address']); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="list_staff.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
