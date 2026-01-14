<?php 
include '../base.php';
include '../_backArrow.php';
$errors = []; // Initialize an empty array for errors

if (is_post()) {
    $id = req('id');
    $password = req('password');

    // Get user from database by student ID
    $stm = $db->prepare("SELECT * FROM passenger WHERE studentID = ?");
    $stm->execute([$id]);
    $user = $stm->fetch();

    if ($user) {
        // Check status of student in student table -------------------------------
        $stm = $db->prepare("SELECT * FROM student WHERE id = ? AND status = 'active'");
        $stm->execute([$id]);
        if ($stm->rowCount() === 0) {
            $errors[] = "This student is not an active student";
        }

        // Verify password
        if (empty($errors)) {
            if (password_verify($password, $user->password)) {
                // Password is correct, set session variables
                $_SESSION['passengerID'] = $user->passengerID;
                $_SESSION['id'] = $id;
                $_SESSION['name'] = $user->name;
                $_SESSION['password'] = $password;
                // Redirect to user profile page
                header("Location: passenger_view.php");
                exit;
            } else {
                // Password is incorrect
                $errors[] = "Incorrect password.";
            } 
        } 
    } else {
            $errors[] = "Student ID not found.";
    }
}
?>

<style>
    /* @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap"); */

    /* body and general styling */
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #3498db;
    }

    .home {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    /* Form container */
    .form_container {
        width: 400px;
        background-color: #fff;
        border-radius: 18px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    /* Form styling */
    .form h2 {
        text-align: center;
        margin-bottom: 20px;
        color: #333;
    }

    .input_box {
        position: relative;
        margin-bottom: 20px;
    }

    .input_box input {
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

    .input_box .uil {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        right: 10px;
        color: #888;
    }

    .forgot_pass {
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
    }

    .forgot_pass a {
        color: #3498db;
        text-decoration: none;
        margin: 0 10px;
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

    button {
        width: 100%;
        padding: 12px;
        background-color: #3498db;
        border: none;
        border-radius: 4px;
        color: #fff;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }

    button:hover {
        background-color: #4b8ac6;
    }
</style>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Login</title>
    <!-- Unicons -->
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css" />
</head>
<body>
    <section class="home">
        <div class="form_container">
            <div class="form login_form">
                <form method="post" >
                    <h2>Passenger Login</h2>
                    <div class="input_box">
                        <input type="text" name="id" placeholder="Student ID (eg.1234567)" pattern="\d{7}" required/>
                        <i class="uil uil-user id"></i>
                    </div>
                    <div class="input_box">
                        <input type="password" name="password" placeholder="Password" maxlength="20" required/>
                        <i class="uil uil-lock password"></i>
                    </div>
                    <div class="forgot_pass">
                        <a href="passengerRegister.php">Register now</a>
                        <a href="passengerForgotPass.php">Forgot password?</a>
                    </div>
                    <?php if (!empty($errors)) : ?>
                        <div class="errors">
                            <?php foreach ($errors as $error) : ?>
                                <p><?= $error ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <button type="submit">Login now</button>
                </form>
            </div>
        </div>
    </section>
</body>