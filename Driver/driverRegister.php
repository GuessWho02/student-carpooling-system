<?php 
include '../base.php';
include '../_backArrow.php';

$errors = [];

function generateNewId($maxId, $prefix) {
    $nextId = (int) substr($maxId, 1) + 1;
    return $prefix . str_pad($nextId, 3, '0', STR_PAD_LEFT);
}

if(is_post()) {
    $id = req('id');
    $name = req('name');
    $gender = req('gender');
    $phone = req('phone');
    $email = req('email');
    $address = req('address');
    $password = req('password');
    $cpassword = req('cpassword');
    $carType = req('carType');
    $carPlate = req('carPlate');
    if (!empty($_FILES['license']['tmp_name'])) {
        $licenseData = file_get_contents($_FILES["license"]["tmp_name"]);
        if ($licenseData === false) {
            // Error handling: Unable to read uploaded file
            // You can log the error or display an error message to the user
            exit("Error: Unable to read uploaded file.");
        }
    }
    
    if (!empty($_FILES['carGrant']['tmp_name'])) {
        $carGrantData = file_get_contents($_FILES["carGrant"]["tmp_name"]);
        if ($carGrantData === false) {
            // Error handling: Unable to read uploaded file
            // You can log the error or display an error message to the user
            exit("Error: Unable to read uploaded file.");
        }
    }

    // Input Validation: Confirm Password -------------------------------------
    if ($password !== $cpassword) {
        $errors['cpassword'] = 'Password do not match';
    }

    // Check exist of student id in student table ------------------------------------
    $stm = $db->prepare('SELECT * FROM student WHERE id = ?');
    $stm->execute([$id]);
    if ($stm->rowCount() === 0) {
        $errors[] = "Student ID does not exist.";
    }

    // Check status of student in student table -------------------------------
    $stm = $db->prepare("SELECT * FROM student WHERE id = ? AND status = 'active'");
    $stm->execute([$id]);
    if ($stm->rowCount() === 0) {
        $errors[] = "This student is not an active student";
    }

    // Check exist of student id in driver table ------------------------------------
    $stm = $db->prepare('SELECT * FROM driver WHERE studentID = ?');
    $stm->execute([$id]);
    if ($stm->rowCount() > 0) {
        $errors[] ="Student ID already exist";
    }

    // Check exist of email in passenger table -------------------------------
    $stm = $db->prepare('SELECT * FROM driver WHERE email = ?');
    $stm->execute([$email]);
    if ($stm->rowCount() > 0) {
        $errors[] = "Email already exist.";
    }

    // DB operation ------------------------------------------------------------
    if (empty($errors)) {
        // Generate a new driverID
        $stm = $db->query("SELECT MAX(driverID) as max_id FROM driver");
        $result = $stm->fetch(PDO::FETCH_ASSOC);
        $maxId = $result['max_id'];
        $newId = generateNewId($maxId, 'D');  

        // Generate a new carID
        $stm = $db->query("SELECT MAX(carID) as max_iD FROM car");
        $result = $stm->fetch(PDO::FETCH_ASSOC);
        $maxIDs = $result['max_iD'];
        $carId = generateNewId($maxIDs, 'C');
    
        // Password hash
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
        // Insert the new record with the generated ID into the driver table
        $stm = $db->prepare('INSERT INTO driver (driverID, studentID, name, gender, phone, email, address, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stm->execute([$newId, $id, $name, $gender, $phone, $email, $address, $hashedPassword]);           
        
        $stm = $db->prepare('INSERT INTO car (carID, driverID, carType, carPlate, license, carGrant) VALUES (?, ?, ?, ?, ?, ?)');
        $stm->execute([$carId, $newId, $carType, $carPlate, $licenseData, $carGrantData]);

        // Check existence of student id in passenger table
        $stm = $db->prepare('SELECT passengerID FROM passenger WHERE studentID = ?');
        $stm->execute([$id]);
        $passengerResult = $stm->fetch(PDO::FETCH_ASSOC); 

        if ($passengerResult) {
                    $passengerID = $passengerResult['passengerID'];
                    // Check if passengerID already has an ewallet
                    $stm = $db->prepare('SELECT * FROM ewallet WHERE passengerID = ?');
                    $stm->execute([$passengerID]);
            
                    if ($stm->rowCount() > 0) {
                        // Update the ewallet to include the new driverID
                        $ewallet = $stm->fetch(PDO::FETCH_ASSOC);
                        $ewalletID = $ewallet['ewalletID']; // Fetch ewalletID
                        $stm = $db->prepare('UPDATE ewallet SET driverID = ? WHERE ewalletID = ?');
                        $stm->execute([$newId, $ewalletID]);
                    } else {
                        // Generate a new ewalletID
                        $stm = $db->query("SELECT MAX(ewalletID) as max_ID FROM ewallet");
                        $result = $stm->fetch(PDO::FETCH_ASSOC);
                        $maxID = $result['max_ID'];
                        $ewalletID = generateNewId($maxID, 'E');
            
                        // Insert a new ewallet record
                        $stm = $db->prepare('INSERT INTO ewallet (ewalletID, driverID, passengerID) VALUES (?, ?, ?)');
                        $stm->execute([$ewalletID, $newId, $passengerID]);
                    }
                } else {
                    // No matching student ID detected, insert new ewalletID and driverID directly
                    // Generate a new ewalletID
                    $stm = $db->query("SELECT MAX(ewalletID) as max_ID FROM ewallet");
                    $result = $stm->fetch(PDO::FETCH_ASSOC);
                    $maxId = $result['max_ID'];
                    $ewalletID = generateNewId($maxId, 'E');   
                    
                    // Insert the new record into the ewallet table
                    $stm = $db->prepare('INSERT INTO ewallet (ewalletID, driverID) VALUES (?, ?)');
                    $stm->execute([$ewalletID, $newId]);
                }

        if ($stm->rowCount() > 0) {
        ?>
        <script>
            window.location.replace("driverLogin.php");
            alert("<?php echo "Your account has been registered, Welcome!"?>");
        </script>
        <?php
        } else {
        ?>
        <script>
            alert("<?php echo "Record insertion failed."?>");
        </script>
        <?php
       }
    }
}
?>

<style>
   /* body and general styling */
body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 0;
    background-color: #3498db;
}

/* Form container */
form {
    max-width: 400px;
    margin: 20px auto;
    padding: 20px;
    background-color: #fff;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    display: flex;
    flex-direction: column;
}

/* Form styling */
form h2 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

.input_box {
    margin-bottom: 20px;
}

.input_box input,
select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    outline: none;
    font-size: 16px;
}

.input_box input:focus {
    border-color: #6cb2eb;
}

.input_box .error_message {
    color: #ff0000;
    margin-top: 5px;
}

.errors {
    background-color: #f8d7da;
    color: #721c24;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.errors p {
    margin: 0;
}

/* Buttons container */
.button_container {
    display: flex;
    justify-content: space-between;
    margin-top: 10px;
}

button[type="reset"],
button[type="submit"] {
    width: calc(50% - 5px);
    padding: 12px;
    background-color: #3498db;
    border: none;
    border-radius: 4px;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

button[type="reset"]:hover,
button[type="submit"]:hover {
    background-color: #4b8ac6;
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
    <title>Driver Register</title>
    <link rel="stylesheet" href="css/driverLogin.css">
    <!-- Unicons -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css" />
</head>

<body>
    <form method="post" enctype="multipart/form-data">
        <h2>Driver Registration</h2>
        <div class="input_box">
            <input type="text" name="id" placeholder="Student ID (eg.1234567)" pattern="\d{7}" required>
        </div>
        <div class="input_box">
            <input type="text" name="name" placeholder="Name" required>
        </div>
        <div class="input_box">
        <select name="gender" required>
            <option value="" selected disabled>Gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
        </select>
        </div>
        <div class="input_box">
            <input type="tel" name="phone" placeholder="Phone (eg.0123456789)" pattern="^(\+?6?01)[02-46-9]-*[0-9]{7}$|^(\+?6?01)[1]-*[0-9]{8}$" required>
        </div>
        <div class="input_box">
            <input type="email" name="email" placeholder="Email" maxlength="30" required>
        </div>
        <div class="input_box">
            <input type="text" name="address" placeholder="Address" maxlength="50" required>
        </div>
        <div class="input_box">
            <input type="password" name="password" placeholder="Password" maxlength="20" required>
        </div>
        <div class="input_box">
            <input type="password" name="cpassword" placeholder="Confirm Password" maxlength="20" required>
        </div>

        <h2>Car Registration</h2>
        <div class="input_box">
        <select name="carType" required>
            <option value="" selected disabled>Car type</option>
            <option value="saloon">Saloon</option>
            <option value="suv">SUV</option>
            <option value="mpv">MPV</option>
        </select>
        </div>
        <div class="input_box">
            <input type="text" name="carPlate" placeholder="Car Plate Number" maxlength="10" required>
        </div>
        <div class="input_box">
            <input type="text" name="carColor" placeholder="Car Color" maxlength="10" required>
        </div>
        <div class="input_box">
            <input type="text" name="carBrand" placeholder="Car Brand" maxlength="10" required>
        </div>
        <label for="license_file" style="cursor: pointer;">Upload image of your driving license:</label>
        <div class="input_box">
            <input type="file" accept="image/jpg, image/jpeg, image/png" name="license" id="license_file" onchange="previewLicense(event)" required>
            <img id="licensePreview" src="" style="max-width: 100%; height: auto;">
        </div>
        <div id="licenseMessage" class="message"></div><br>
        <label for="carGrant_file" style="cursor: pointer;">Upload image of your car grant:</label>
        <div class="input_box">
            <input type="file" accept="image/jpg, image/jpeg, image/png" name="carGrant" id="carGrant" onchange="previewcarGrant(event)" required>
            <img id="carGrantPreview" src="" style="max-width: 100%; height: auto;">
        </div>
        <div id="carGrantMessage" class="message"></div><br>
        <?php if (!empty($errors)) : ?>
            <div class="errors">
                <?php foreach ($errors as $error) : ?>
                    <p><?= $error ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="button_container">
            <button type="reset">Reset</button>
            <button type="submit">Register</button>
        </div>
    </form>

    <script>
    function previewLicense(event) {
        const input = event.target;
        const file = input.files[0];
        const reader = new FileReader();

        reader.onload = function() {
            const img = document.getElementById('licensePreview');
            const messageContainer = document.getElementById('licenseMessage');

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

    function previewcarGrant(event) {
        const input = event.target;
        const file = input.files[0];
        const reader = new FileReader();

        reader.onload = function() {
            const img = document.getElementById('carGrantPreview');
            const messageContainer = document.getElementById('carGrantMessage');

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

</body>