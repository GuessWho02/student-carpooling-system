<?php
include '../base.php';
?>

<?php
$errors = [];

if(is_post()){
    $psw = req("password");
    $cpassword = req("cpassword");
    $token = $_SESSION['token'];
    $email = $_SESSION['email'];

    if ($psw !== $cpassword) {
        $errors['cpassword'] = 'Password do not match';
    }

    if (empty($errors)) {
        // $sql = mysqli_query($connect, "SELECT * FROM login WHERE email='$email'");
        $stm = $db->prepare("SELECT * FROM passenger WHERE email=?");
        $stm->execute([$email]);
        if($stm){
            $hashedPassword = password_hash($psw, PASSWORD_DEFAULT);
            // mysqli_query($connect, "UPDATE passenger SET password='$psw' WHERE email='$email'");
            $stm = $db->prepare("UPDATE passenger SET password ='$hashedPassword' WHERE email=?");
            $stm->execute([$email]);
        ?>
        <script>
            window.location.replace("../index.php");
            alert("<?php echo "Your password has been reset"?>");
        </script>
        <?php
        }else{
        ?>
        <script>
            alert("<?php echo "Please try again"?>");
        </script>
        <?php
        }
    }
}
?>

<script>
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    toggle.addEventListener('click', function(){
        if(password.type === "password"){
            password.type = 'text';
        }else{
            password.type = 'password';
        }
        this.classList.toggle('bi-eye');
    });
</script>

<style>
    /* body and general styling */
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background-color: #3498db;
    }

    .container {
    max-width: 400px;
    margin: 250px auto;
    padding: 20px;
    background-color: #fff;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .container input[type="password"] {
        width: calc(100% - 20px);
        padding: 10px;
        margin-bottom: 20px;
        border: 1px solid #ccc;
        border-radius: 4px;
        outline: none;
    }

    .container button[type="submit"] {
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

    .container button[type="submit"]:hover {
        background-color: #4b8ac6;
    }

    .container h2 {
        text-align: center;
        margin-bottom: 20px;
        color: #333;
    }

    .error_message {
        color: red;
        margin-top: -10px;
        margin-bottom: 10px;
    }
</style>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Reset Password</title>
</head>
<body>
    <div class="container">
        <form action="#" method="POST">
            <h2>Passenger Reset Password</h2>
            <input type="password" name="password" placeholder="Password" maxlength="20" required autofocus>
            <input type="password" name="cpassword" placeholder="Confirm Password" maxlength="20" required autofocus>
            <?php if (isset($errors['cpassword'])) : ?>
                <p class="error_message"><?= $errors['cpassword'] ?></p>
            <?php endif; ?>
            <button type="submit">Reset</button>
        </form>
    </div>
</body>
</html>