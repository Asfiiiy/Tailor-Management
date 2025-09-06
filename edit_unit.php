<?php
// Start session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';

// Get unit ID from the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $unit_id = $_GET['id'];
    $user_id = $_SESSION['user_id']; // Get logged-in user's ID
    $store_id = $_SESSION['store_id']; // Get store_id from the session

    // Fetch the unit details
    $query = "SELECT * FROM unit_prices WHERE id = ? AND store_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $unit_id, $store_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $unit = $result->fetch_assoc();
    } else {
        echo "Unit not found or you do not have permission to edit this unit.";
        exit();
    }
} else {
    echo "Invalid unit ID.";
    exit();
}

// Handle form submission for updating the unit price
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $unit_name = $_POST['unit_name'];
    $unit_price = $_POST['unit_price'];

    // Update the unit name and price
    $update_query = "UPDATE unit_prices SET unit_name = ?, unit_price = ? WHERE id = ? AND store_id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sdii", $unit_name, $unit_price, $unit_id, $store_id);

    if ($stmt->execute()) {
        // Redirect back to unit_price_list.php with a success message
        header("Location: unit_price_list.php?msg=Unit updated successfully");
        exit();  // Ensure the script stops after the redirect
    } else {
        // Error occurred while updating
        echo "Error updating unit: " . $conn->error;
    }
}
?>

<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Unit - Tailor</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Custom Styles -->
    <link rel="stylesheet" href="style3.css">
</head>
<body>
<!-- HTML Form to Edit Unit -->
<div class="container mt-4">
    <h3>Edit Unit</h3>

    <!-- Show success message if redirected after update -->
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success" role="alert">
            <?php echo htmlspecialchars($_GET['msg']); ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="unit_name" class="form-label">Unit Name</label>
            <input type="text" class="form-control" id="unit_name" name="unit_name" value="<?php echo htmlspecialchars($unit['unit_name']); ?>" required>
        </div>
        <div class="mb-3">
            <label for="unit_price" class="form-label">Unit Price</label>
            <input type="number" step="0.01" class="form-control" id="unit_price" name="unit_price" value="<?php echo htmlspecialchars($unit['unit_price']); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="unit_price_list.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
