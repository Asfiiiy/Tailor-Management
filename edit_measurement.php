<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) { // Ensure user_id is used consistently
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db_connection.php';

// Get the measurement id from the URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $store_id = $_SESSION['store_id']; // Get the store ID of the logged-in user

    // Fetch the existing data from the database
    $query = "SELECT m.*, c.name AS customer_name, s.store_name 
              FROM measurements m 
              LEFT JOIN customers c ON m.customer_id = c.id 
              LEFT JOIN stores s ON m.store_id = s.store_id 
              WHERE m.id = '$id' AND m.store_id = '$store_id'";

    $result = mysqli_query($conn, $query);
    $measurement = mysqli_fetch_assoc($result);

    // If the measurement is not found
    if (!$measurement) {
        echo "Measurement not found.";
        exit();
    }

    // Handle form submission for updating the measurement
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $coat_lambai = $_POST['coat_lambai'];
        $wascoat_lambai = $_POST['wascoat_lambai'];
        $bazoo = $_POST['bazoo'];
        $shoulder = $_POST['shoulder'];
        $chati = $_POST['chati'];
        $kalor = $_POST['kalor'];
        $kamar = $_POST['kamar'];
        $hip = $_POST['hip'];
        $galla = $_POST['galla'];
        $kalor_size = $_POST['kalor_size'];
        $bazoo_design = $_POST['bazoo_design'];
        $shoulder_design = $_POST['shoulder_design'];
        $button_design = $_POST['button_design'];
        $design = $_POST['design'];
        $description = $_POST['description'];

        // Update the database with the new values
        $updateQuery = "UPDATE measurements 
                        SET coat_lambai = '$coat_lambai', wascoat_lambai = '$wascoat_lambai', 
                            bazoo = '$bazoo', shoulder = '$shoulder', chati = '$chati', 
                            kalor = '$kalor', kamar = '$kamar', hip = '$hip', galla = '$galla', 
                            kalor_size = '$kalor_size', bazoo_design = '$bazoo_design', 
                            shoulder_design = '$shoulder_design', button_design = '$button_design', 
                            design = '$design', description = '$description', updated_at = NOW() 
                        WHERE id = '$id' AND store_id = '$store_id'";

        if (mysqli_query($conn, $updateQuery)) {
            header("Location: List_measurement_cot_wscotByCustomer.php");
            exit();
        } else {
            echo "Error updating record: " . mysqli_error($conn);
        }
    }
} else {
    echo "Invalid request.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Measurement</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-4">
    <h3>Edit Measurement</h3>
    <div class="card p-4">
        <form method="POST">
            <div class="mb-3">
                <label for="customer_name" class="form-label">Customer</label>
                <input type="text" class="form-control" id="customer_name" name="customer_name" 
                       value="<?php echo htmlspecialchars($measurement['customer_name']); ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="store_name" class="form-label">Store</label>
                <input type="text" class="form-control" id="store_name" name="store_name" 
                       value="<?php echo htmlspecialchars($measurement['store_name']); ?>" disabled>
            </div>

            <div class="mb-3">
                <label for="coat_lambai" class="form-label">Coat Lambai</label>
                <input type="number" step="0.01" class="form-control" id="coat_lambai" name="coat_lambai" 
                       value="<?php echo htmlspecialchars($measurement['coat_lambai']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="wascoat_lambai" class="form-label">Wascoat Lambai</label>
                <input type="number" step="0.01" class="form-control" id="wascoat_lambai" name="wascoat_lambai" 
                       value="<?php echo htmlspecialchars($measurement['wascoat_lambai']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="bazoo" class="form-label">Bazoo</label>
                <input type="number" step="0.01" class="form-control" id="bazoo" name="bazoo" 
                       value="<?php echo htmlspecialchars($measurement['bazoo']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="shoulder" class="form-label">Shoulder</label>
                <input type="number" step="0.01" class="form-control" id="shoulder" name="shoulder" 
                       value="<?php echo htmlspecialchars($measurement['shoulder']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="chati" class="form-label">Chati</label>
                <input type="number" step="0.01" class="form-control" id="chati" name="chati" 
                       value="<?php echo htmlspecialchars($measurement['chati']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="kalor" class="form-label">Kalor</label>
                <input type="number" step="0.01" class="form-control" id="kalor" name="kalor" 
                       value="<?php echo htmlspecialchars($measurement['kalor']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="kamar" class="form-label">Kamar</label>
                <input type="number" step="0.01" class="form-control" id="kamar" name="kamar" 
                       value="<?php echo htmlspecialchars($measurement['kamar']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="hip" class="form-label">Hip</label>
                <input type="number" step="0.01" class="form-control" id="hip" name="hip" 
                       value="<?php echo htmlspecialchars($measurement['hip']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="galla" class="form-label">Galla</label>
                <input type="number" step="0.01" class="form-control" id="galla" name="galla" 
                       value="<?php echo htmlspecialchars($measurement['galla']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="kalor_size" class="form-label">Kalor Size</label>
                <input type="text" class="form-control" id="kalor_size" name="kalor_size" 
                       value="<?php echo htmlspecialchars($measurement['kalor_size']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="bazoo_design" class="form-label">Bazoo Design</label>
                <input type="text" class="form-control" id="bazoo_design" name="bazoo_design" 
                       value="<?php echo htmlspecialchars($measurement['bazoo_design']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="shoulder_design" class="form-label">Shoulder Design</label>
                <input type="text" class="form-control" id="shoulder_design" name="shoulder_design" 
                       value="<?php echo htmlspecialchars($measurement['shoulder_design']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="button_design" class="form-label">Button Design</label>
                <input type="text" class="form-control" id="button_design" name="button_design" 
                       value="<?php echo htmlspecialchars($measurement['button_design']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="design" class="form-label">Design</label>
                <input type="text" class="form-control" id="design" name="design" 
                       value="<?php echo htmlspecialchars($measurement['design']); ?>" required>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" 
                          rows="4"><?php echo htmlspecialchars($measurement['description']); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Update Measurement</button>
        </form>
    </div>
</div>

</body>
</html>
