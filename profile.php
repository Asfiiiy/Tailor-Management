<?php
session_start();
include 'db_connection.php';

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if not logged in
    header("Location: login.php");
    exit();
}

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Prepare SQL query to fetch user profile data
$stmt = $conn->prepare("SELECT u.username, u.email, u.store_name, u.avatar_id, u.custom_avatar_path, a.image_url AS avatar_image_url
                        FROM users u
                        LEFT JOIN avatars a ON u.avatar_id = a.id
                        WHERE u.id = ?");

if ($stmt === false) {
    // Output error if preparation fails
    echo "Error preparing statement: " . $conn->error;
    exit();
}

// Bind user ID parameter
$stmt->bind_param("i", $user_id);

// Execute query
$stmt->execute();

// Get result
$result = $stmt->get_result();

// Check if any result is returned
if ($result->num_rows > 0) {
    // Fetch user data
    $user = $result->fetch_assoc();
} else {
    // Handle case where user is not found
    echo "User not found.";
    exit();
}

$stmt->close();

// Handle form submission for avatar selection or upload
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['avatar_id'])) {
        // User selected a predefined avatar
        $avatar_id = $_POST['avatar_id'];
        $updateAvatarQuery = "UPDATE users SET avatar_id = ? WHERE id = ?";
        $stmt = $conn->prepare($updateAvatarQuery);
        $stmt->bind_param("ii", $avatar_id, $user_id);
        if ($stmt->execute()) {
            // Success message
            $success_message = "Avatar updated successfully!";
        } else {
            // Error message
            $error_message = "Failed to update avatar.";
        }
        $stmt->close();
        header("Location: profile.php");  // Redirect after update
        exit();
    } elseif (isset($_FILES['custom_avatar']) && $_FILES['custom_avatar']['error'] == 0) {
        // Handle custom avatar upload
        $file = $_FILES['custom_avatar'];
        $allowed_extensions = ['jpg', 'jpeg', 'png'];
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);

        // Check file extension
        if (in_array(strtolower($file_extension), $allowed_extensions)) {
            // Check for file size limit (example: max 5MB)
            if ($file['size'] <= 5 * 1024 * 1024) {
                // Save the uploaded file to the server
                $upload_dir = 'uploads/avatars/';
                $avatar_path = $upload_dir . uniqid() . '.' . $file_extension;

                if (move_uploaded_file($file['tmp_name'], $avatar_path)) {
                    // Update user's custom avatar path
                    $updateAvatarQuery = "UPDATE users SET custom_avatar_path = ? WHERE id = ?";
                    $stmt = $conn->prepare($updateAvatarQuery);
                    $stmt->bind_param("si", $avatar_path, $user_id);
                    if ($stmt->execute()) {
                        // Success message
                        $success_message = "Custom avatar updated successfully!";
                    } else {
                        // Error message
                        $error_message = "Failed to update avatar.";
                    }
                    $stmt->close();
                } else {
                    $error_message = "Failed to upload the avatar. Please try again.";
                }
            } else {
                $error_message = "File size exceeds the 5MB limit.";
            }
        } else {
            $error_message = "Invalid file type. Please upload a JPG or PNG image.";
        }
    } else {
        $error_message = "No file selected or upload error.";
    }

    if (isset($error_message)) {
        // Show error message if any
        echo "<script>alert('$error_message');</script>";
    } elseif (isset($success_message)) {
        // Show success message if any
        echo "<script>alert('$success_message');</script>";
    }
}

// Close database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile</title>
      <!-- Custom CSS for full screen -->
    
    <!-- Bootstrap CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Material Design Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/@mdi/font/css/materialdesignicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style5.css">

  
    <style>
        body{
            background-color: #e78080;
        }

.custom-avatar {
    width: 150px; /* Adjust width as needed */
    height: 150px; /* Adjust height as needed */
    border-radius: 50%; /* Make the image circular */
    object-fit: cover; /* Ensure the image covers the whole area */
    border: 3px solid #fff; /* Optional: Add a white border around the image */
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Optional: Add a slight shadow */
    transition: all 0.3s ease; /* Optional: Add a smooth transition effect */
}

/* Optional: On hover, scale the image slightly */
.custom-avatar:hover {
    transform: scale(1.1);
}

        


     

      

       

    </style>
</head>
<body>

    <!-- Profile Page Content -->
    <div class="page-content page-container" id="page-content">
    <div class="padding">
        <div class="row container d-flex justify-content-center">
            <div class="col-xl-6 col-md-12">
                <div class="card user-card-full">
                    <div class="row m-l-0 m-r-0">
                        <div class="col-sm-4 bg-c-lite-green user-profile">
                            <div class="card-block text-center text-white">
                                <div class="m-b-25">
                                    <!-- Avatar Section -->
                                    <?php if (!empty($user['custom_avatar_path']) && file_exists($user['custom_avatar_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($user['custom_avatar_path']); ?>" class="img-radius" alt="User-Profile-Image">
                                    <?php elseif (!empty($user['avatar_image_url']) && file_exists($user['avatar_image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($user['avatar_image_url']); ?>" class="img-radius custom-avatar" alt="Avatar">
                                    <?php else: ?>
                                        <!-- <img src="https://img.icons8.com/bubbles/100/000000/user.png" class="img-radius" alt="Default Avatar"> -->
                                    <?php endif; ?>
                                </div>
                                <h6 class="f-w-600"><?php echo htmlspecialchars($user['username']); ?></h6>
                                <p>Store</p>
                                <!-- Edit Icon -->
<!-- Edit Icon Trigger for Modal -->
<i class="mdi mdi-square-edit-outline feather icon-edit m-t-10 f-16" data-toggle="modal" data-target="#editModal"></i>

<!-- Modal for Profile Edit -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Choose an option</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <button class="btn btn-primary" id="chooseProfile">Choose Profile</button>
        <button class="btn btn-primary mt-3" id="chooseAvatar">Choose Avatar</button>
        
        <!-- Avatar Upload Section (hidden initially) -->
        <div id="avatarSection" class="mt-3" style="display: none;">
          <label for="avatarUpload" class="btn btn-success">Upload Avatar</label>
          <input type="file" id="avatarUpload" class="d-none" accept="image/*">
        </div>

        <!-- Profile Image Section (show the profile image) -->
        <div id="profileSection" class="mt-3" style="display: none;">
          <p>Current Avatar:</p>
          <img id="currentProfileAvatar" src="<?php echo htmlspecialchars($user['avatar_image_url']); ?>" class="img-radius custom-avatar" alt="Avatar">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Avatar Image Display -->
<!-- <img id="avatarDisplay" src="<?php echo htmlspecialchars($user['avatar_image_url']); ?>" class="img-radius custom-avatar" alt="Avatar"> -->

                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="card-block">
                                <h6 class="m-b-20 p-b-5 b-b-default f-w-600">Information</h6>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <p class="m-b-10 f-w-600">Email</p>
                                        <h6 class="text-muted f-w-400"><?php echo htmlspecialchars($user['email']); ?></h6>
                                    </div>
                                    <div class="col-sm-6">
                                        <p class="m-b-10 f-w-600">Store Name</p>
                                        <h6 class="text-muted f-w-400"><?php echo htmlspecialchars($user['store_name']); ?></h6>
                                    </div>
                                </div>
                                <h6 class="m-b-20 m-t-40 p-b-5 b-b-default f-w-600">Projects</h6>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <p class="m-b-10 f-w-600">Recent</p>
                                        <h6 class="text-muted f-w-400">Project XYZ</h6>
                                    </div>
                                    <div class="col-sm-6">
                                        <p class="m-b-10 f-w-600">Most Viewed</p>
                                        <h6 class="text-muted f-w-400">Project ABC</h6>
                                    </div>
                                </div>
                                <ul class="social-link list-unstyled m-t-40 m-b-10">
                                    <li><a href="#!" data-toggle="tooltip" data-placement="bottom" title="facebook" data-abc="true"><i class="mdi mdi-facebook feather icon-facebook facebook" aria-hidden="true"></i></a></li>
                                    <li><a href="#!" data-toggle="tooltip" data-placement="bottom" title="twitter" data-abc="true"><i class="mdi mdi-twitter feather icon-twitter twitter" aria-hidden="true"></i></a></li>
                                    <li><a href="#!" data-toggle="tooltip" data-placement="bottom" title="instagram" data-abc="true"><i class="mdi mdi-instagram feather icon-instagram instagram" aria-hidden="true"></i></a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>

<?php
$conn->close(); ?>


    <!-- Bootstrap JS and jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Get elements
    const chooseProfileButton = document.getElementById('chooseProfile');
    const chooseAvatarButton = document.getElementById('chooseAvatar');
    const avatarSection = document.getElementById('avatarSection');
    const profileSection = document.getElementById('profileSection');
    const avatarUploadInput = document.getElementById('avatarUpload');
    const avatarDisplay = document.getElementById('avatarDisplay');
    const currentProfileAvatar = document.getElementById('currentProfileAvatar');
    
    // Show profile section when "Choose Profile" is clicked
    chooseProfileButton.addEventListener('click', function() {
        profileSection.style.display = 'block';  // Show the current profile avatar
        avatarSection.style.display = 'none';   // Hide the avatar upload section
    });

    // Show avatar upload section when "Choose Avatar" is clicked
    chooseAvatarButton.addEventListener('click', function() {
        avatarSection.style.display = 'block';  // Show the avatar upload input
        profileSection.style.display = 'none';  // Hide the profile section
    });

    // Handle avatar upload
    avatarUploadInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        
        if (file) {
            // Create a URL for the uploaded image
            const reader = new FileReader();
            reader.onload = function(event) {
                avatarDisplay.src = event.target.result;  // Set the uploaded image as the avatar
                currentProfileAvatar.src = event.target.result; // Update the profile image
            };
            reader.readAsDataURL(file);
        }
    });
</script>


</body>
</html>
