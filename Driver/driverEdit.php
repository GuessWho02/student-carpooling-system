<?php
include '../base.php';
include '../_backArrow.php';

// GET -------------------------------------------------------------------------

if (is_get()) {
    $driverID = req('driverID');

    // Prepare and execute the query to retrieve user information based on driverID
    $stm = $db->prepare('SELECT * FROM driver WHERE driverID = ?');
    $stm->execute([$driverID]);

    // Fetch the user information
    if ($user = $stm->fetch(PDO::FETCH_ASSOC)) {
        $studentID  = $user['studentID'];
        $name       = $user['name'];
        $gender     = $user['gender'];
        $phone      = $user['phone'];
        $email      = $user['email'];
        $address    = $user['address'];
        $profilePic = $user['profilePic'];
    } else {
        // If user with provided driverID doesn't exist, redirect
        redirect('../home.php');
    }
}

// POST ------------------------------------------------------------------------

if (is_post()) {
    $studentID = req('studentID');
    $name      = req('name');
    $gender    = req('gender');
    $phone     = req('phone');
    $email     = req('email');
    $address   = req('address');

    // Validate and process the uploaded profile picture
    if (!empty($_FILES['profile_pic']['tmp_name'])) {
        $profilePicData = file_get_contents($_FILES["profile_pic"]["tmp_name"]);
        if ($profilePicData === false) {
            // Error handling: Unable to read uploaded file
            // You can log the error or display an error message to the user
            exit("Error: Unable to read uploaded file.");
        }
    }

    // DB operation ------------------------------------------------------------
    $stm = $db->prepare('UPDATE driver SET name = ?, phone = ?, gender = ?, email = ?, address = ?, profilePic = ? WHERE studentID = ?');
    $stm->execute([$name, $phone, $gender, $email, $address, $profilePicData, $studentID]);
    
    ?>
    <script>
        window.location.replace("driverProfile.php");
        alert("<?php echo "Your account has been updated!"?>");
    </script>
    <?php
}

function handleFileUpload($fieldName) {
    if (!empty($_FILES[$fieldName]['tmp_name'])) {
        $fileData = file_get_contents($_FILES[$fieldName]["tmp_name"]);
        if ($fileData === false) {
            // Handle error
            exit("Error: Unable to read uploaded file.");
        }
        return $fileData;
    }
    return null; // Return null if no file uploaded
}
?>

<style>
    /* Body and general styling */
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #3498db;
    }

    /* Form container */
    .form_container {
        max-width: 400px;
        margin: 40px auto;
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    /* Input box styling */
    .input_box {
        margin-bottom: 20px;
    }

    .input_box label {
        display: block;
        margin-bottom: 5px;
    }

    .input_box input[type="text"],
    .input_box select {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 16px;
        outline: none;
    }

    /* Button container */
    .form_container form .button_container {
        display: flex;
        justify-content: flex-end;
    }

    /* Confirm button */
    .form_container form .button_container button[type="submit"] {
        padding: 12px 20px;
        background-color: #3498db;
        border: none;
        border-radius: 4px;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    /* Confirm button hover effect */
    .form_container form .button_container button[type="submit"]:hover {
        background-color: #4b8ac6;
    }

    /* Cancel button */
    .button_container button[type="button"] {
        padding: 12px 20px;
        background-color: #e74c3c; /* Red color */
        border: none;
        border-radius: 4px;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
        margin-right: 10px; /* Add margin-right for spacing */
    }

    /* Cancel button hover effect */
    .button_container button[type="button"]:hover {
        background-color: #ff665a; /* Darker red on hover */
    }
    .profile_picture_container {
        margin-bottom: 20px;
        text-align: center;
    }
    .profile_picture_container img {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #3498db;
    }
</style>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Edit Profile</title>
</head>

<body>
    <div class="form_container">
        <form method="post" enctype="multipart/form-data">
            <div class="profile_picture_container">
                <label for="profile_picture" style="cursor: pointer;">
                        <?php if($profilePic): ?>
                            <img id="profilePicPreview" src="data:image/jpeg;base64,<?= base64_encode($profilePic) ?>" alt="Profile Picture" style="max-width: 200px;">
                        <?php else: ?>
                            <img id="profilePicPreview" src="https://e7.pngegg.com/pngimages/550/997/png-clipart-user-icon-foreigners-avatar-child-face.png" alt="Default Profile Picture" style="max-width: 200px;">
                        <?php endif; ?>
                </label>
                <input type="file" accept="image/jpg, image/jpeg, image/png" id="profile_picture" name="profile_pic" style="display: none;" onchange="previewProfilePicture(event)">
            </div>
            <div class="input_box">
                <label><b>Student ID :</b></label>
                <input type="text" name="studentID" value="<?= $studentID ?>" readonly>
            </div>
            <div class="input_box">
                <label><b>Name :</b></label>
                <input type="text" name="name" value="<?= $name ?>" required>
            </div>
            <div class="input_box">
                <label><b>Gender :</b></label>
                <select name="gender" required>
                    <option value="male" <?= ($gender === 'male') ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($gender === 'female') ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="input_box">
                <label><b>Phone :</b></label>
                <input type="text" name="phone" value="<?= $phone ?>" required>
            </div>
            <div class="input_box">
                <label><b>Email :</b></label>
                <input type="text" name="email" value="<?= $email ?>" required>
            </div>
            <div class="input_box">
                <label><b>Address :</b></label>
                <input type="text" name="address" value="<?= $address ?>" required>
            </div>
            <div class="button_container">
                <button type="button" onclick="window.location.href='driverProfile.php'">Cancel</button>
                <button type="submit">Confirm</button>
            </div>
        </form>
    </div>

    <script>
        function previewProfilePicture(event) {
            var input = event.target;
            var reader = new FileReader();
            reader.onload = function(){
                var img = document.getElementById('profilePicPreview');
                img.src = reader.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
</body>