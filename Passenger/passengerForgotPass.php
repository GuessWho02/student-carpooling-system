<?php
include '../base.php';
include '../_backArrow.php';

if(is_post()){
    $email = $_POST["email"];

    $stm = $db->prepare("SELECT * FROM passenger WHERE email=?");
    $stm->execute([$email]);

    if($stm->rowCount() <= 0){
        ?>
        <script>
            alert("<?php  echo "Sorry, no emails exists "?>");
        </script>
        <?php
    }else{
        // generate token by binaryhexa 
        $token = bin2hex(random_bytes(50));

        //session_start ();
        $_SESSION['token'] = $token;
        $_SESSION['email'] = $email;

        require "../phpmailer/PHPMailerAutoload.php";
        $mail = new PHPMailer;

        $mail->isSMTP();
        $mail->Host='smtp.gmail.com';
        $mail->Port=587;
        $mail->SMTPAuth=true;
        $mail->SMTPSecure='tls';

        // h-hotel account
        $mail->Username='sewys-wm20@student.tarc.edu.my';
        $mail->Password='a2215331_';

        // send by h-hotel email
        $mail->setFrom('sewys-wm20@student.tarc.edu.my', 'Passenger Password Reset');
        // get email from input
        $mail->addAddress($_POST["email"]);

        // HTML body
        $mail->isHTML(true);
        $mail->Subject="Recover your password";
        $mail->Body="<b>Dear User</b>
        <h3>We received a request to reset your password.</h3>
        <p>Kindly click the below link to reset your password</p>
        http://localhost:9000/passenger/passengerResetPass.php";

        if(!$mail->send()){
            ?>
                <script>
                    alert("<?php echo " Invalid Email "?>");
                </script>
            <?php
        }else{
            ?>
                <script>
                    alert("<?php echo "Email sent, please check your email."?>");
                    window.location.replace("passengerLogin.php");
                </script>
            <?php
        }
    }
}
?>

<style>
    /* Body and general styling */
    body {
        font-family: Arial, sans-serif;
        margin: 320px auto;
        padding: 0;
        background-color: #3498db;
    }

    .container {
        max-width: 400px;
        margin: 50px auto;
        padding: 20px;
        background-color: #fff;
        border-radius: 18px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .container input[type="email"] {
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
</style>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Forgot Password</title>
</head>
<body>
    <div class="container">
        <h2>Forgot Password</h2>
        <form action="#" method="POST">
            <input type="email" name="email" placeholder="Email" maxlength="30" required>
            <button type="submit">Send email</button>
        </form>
    </div>
</body>
</html>
