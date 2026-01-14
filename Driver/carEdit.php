<?php
include '../base.php';
include '../_backArrow.php';

// GET -------------------------------------------------------------------------

if (is_get()) {
    $driverID = req('driverID');

    // Prepare and execute the query to retrieve user information based on driverID
    $stm = $db->prepare('SELECT * FROM car WHERE driverID = ?');
    $stm->execute([$driverID]);

    // Fetch the user information
    if ($car = $stm->fetch(PDO::FETCH_ASSOC)) {
        $carType    = $car['carType'];
        $carPlate   = $car['carPlate'];
        $carColor   = $car['carColor'];
        $carBrand   = $car['carBrand'];
        $license    = $car['license'];
        $carGrant    = $car['carGrant'];
    } else {
        // If user with provided driverID doesn't exist, redirect
        redirect('../home.php');
    }
}

// POST ------------------------------------------------------------------------

if (is_post()) {
    $driverID      = req('driverID');
    $carType       = req('carType');
    $carPlate      = req('carPlate');
    $carColor      = req('carColor');
    $carBrand      = req('carBrand');
    $licenseData   = '';
    $carGrantData   = '';

    if (!empty($_FILES['license_file']['tmp_name'])) {
        $licenseData = file_get_contents($_FILES["license_file"]["tmp_name"]);
        if ($licenseData === false) {
            // Error handling: Unable to read uploaded file
            exit("Error: Unable to read uploaded file.");
        }
    }

    if (!empty($_FILES['carGrant_file']['tmp_name'])) {
        $carGrantData = file_get_contents($_FILES["carGrant_file"]["tmp_name"]);
        if ($carGrantData === false) {
            // Error handling: Unable to read uploaded file
            exit("Error: Unable to read uploaded file.");
        }
    }

    // DB operation ------------------------------------------------------------
    $stm = $db->prepare('UPDATE car SET carType = ?, carPlate = ?, carColor = ?, carBrand = ?, license = ?, carGrant = ? WHERE driverID = ?');
    $stm->execute([$carType, $carPlate, $carColor, $carBrand, $licenseData, $carGrantData, $driverID]);

    ?>
    <script>
        window.location.replace("driverProfile.php");
        alert("Your car information has been updated!");
    </script>
    <?php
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
        background-color: #e74c3c;
        border: none;
        border-radius: 4px;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
        margin-right: 10px;
    }

    /* Cancel button hover effect */
    .button_container button[type="button"]:hover {
        background-color: #ff665a;
    }

    /* Success and error messages */
    .message {
        margin-top: 5px;
        font-size: 14px;
    }

    .success {
        color: #2ecc71;
    }

    .error {
        color: #e74c3c;
    }
</style>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Edit Profile</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/exif-js/2.3.0/exif.min.js"></script>
</head>
<body>
<div class="form_container">
    <form method="post" enctype="multipart/form-data">
        <label><h2>Car Information:</h2></label>
        <div class="input_box">
            <label><b>Car Type :</b></label>
            <select name="carType" required>
                <option value="saloon" <?= ($carType === 'saloon') ? 'selected' : '' ?>>Saloon</option>
                <option value="suv" <?= ($carType === 'suv') ? 'selected' : '' ?>>SUV</option>
                <option value="mpv" <?= ($carType === 'mpv') ? 'selected' : '' ?>>MPV</option>
            </select>
        </div>
        <div class="input_box">
            <label><b>Car Plate :</b></label>
            <input type="text" name="carPlate" value="<?= $carPlate ?>" required>
        </div>
        <div class="input_box">
            <label><b>Car Color :</b></label>
            <input type="text" name="carColor" value="<?= $carColor ?>" required>
        </div>
        <div class="input_box">
            <label><b>Car Brand :</b></label>
            <input type="text" name="carBrand" value="<?= $carBrand ?>" required>
        </div>
        <div class="input_box">
            <label for="license_file" style="cursor: pointer;"><b>License :</b></label>
            <img id="licensePreview" src="data:image/jpeg;base64,<?= base64_encode($car['license']) ?>" alt="License" style="max-width: 200px;" onclick="document.getElementById('license_file').click();" required>
            <input type="file" accept="image/jpg, image/jpeg, image/png" id="license_file" name="license_file" style="display: none;" onchange="previewImage(event, 'licensePreview', 'licenseMessage')">
            <div id="licenseMessage" class="message"></div>
        </div>
        <div class="input_box">
            <label for="carGrant_file" style="cursor: pointer;"><b>Car Grant :</b></label>
            <img id="carGrantPreview" src="data:image/jpeg;base64,<?= base64_encode($car['carGrant']) ?>" alt="Car Grant" style="max-width: 200px;" onclick="document.getElementById('carGrant_file').click();" required>
            <input type="file" accept="image/jpg, image/jpeg, image/png" id="carGrant_file" name="carGrant_file" style="display: none;" onchange="previewImage(event, 'carGrantPreview', 'carGrantMessage')">
            <div id="carGrantMessage" class="message"></div>
        </div>
        <div class="button_container">
            <button type="button" onclick="window.location.href='driverProfile.php'">Cancel</button>
            <button type="submit">Confirm</button>
        </div>
    </form>
</div>

<script>
    function previewImage(event, previewId, messageContainerId) {
        const input = event.target;
        const file = input.files[0];
        const reader = new FileReader();

        reader.onload = function() {
            const img = document.getElementById(previewId);
            const messageContainer = document.getElementById(messageContainerId);

            img.src = reader.result;

            // Check for image manipulation
            const image = new Image();
            image.src = reader.result;
            image.onload = function() {
                const naturalWidth = this.naturalWidth;
                const naturalHeight = this.naturalHeight;

                // You can adjust the conditions for determining manipulation as per your requirements
                if (naturalWidth <= 0 || naturalHeight <= 0) {
                    messageContainer.innerHTML = '<div class="error">Image might be manipulated. Please upload a valid image.</div>';
                } else {
                    messageContainer.innerHTML = '<div class="success">Image looks good!</div>';
                }
            };
        };

        reader.readAsDataURL(file);
    }
</script>
