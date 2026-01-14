<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Reload</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #3498db;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 700px;
            margin-top: 250px;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        button {
            padding: 10px 20px;
            margin: 10px;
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
</head>

<body>
    <div class="container">
        <?php
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            // Validate and sanitize the amount
            if (!empty($_POST["amount"]) && is_numeric($_POST["amount"])) {
                $amount = $_POST["amount"];
            } elseif (!empty($_POST["custom_amount"]) && is_numeric($_POST["custom_amount"])) {
                $amount = $_POST["custom_amount"];
            } else {
                // Handle invalid input
                echo "<p>Invalid amount, please try again.</p>";
                echo '<a href="balanceReload.php">Go back</a>';
                exit;
            }

            // Store the amount in the session or pass it along to the payment page
            $_SESSION["reload_amount"] = $amount;

            // Check the value of the amount and trigger the corresponding Stripe buy button
            echo '<script async src="https://js.stripe.com/v3/buy-button.js"></script>';
            if ($amount == 10) {
                echo '<stripe-buy-button buy-button-id="buy_btn_1P9Jb9Rxb32Rvx1nUrJK8wpg" publishable-key="pk_test_51P9J2XRxb32Rvx1nUZ3lDM95zBQJzY1RtI2XZsvU3mW6anpcXJF0vDjd0a3klMNw7y5vr1Q1aft8ddfsPXWY52f700N9RIIWBZ"></stripe-buy-button>';
            } elseif ($amount == 30) {
                echo '<stripe-buy-button buy-button-id="buy_btn_1PAB9HRxb32Rvx1nluPkhWyf" publishable-key="pk_test_51P9J2XRxb32Rvx1nUZ3lDM95zBQJzY1RtI2XZsvU3mW6anpcXJF0vDjd0a3klMNw7y5vr1Q1aft8ddfsPXWY52f700N9RIIWBZ"></stripe-buy-button>';
            } elseif ($amount == 50) {
                echo '<stripe-buy-button buy-button-id="buy_btn_1PABDgRxb32Rvx1nMCrRW0mG" publishable-key="pk_test_51P9J2XRxb32Rvx1nUZ3lDM95zBQJzY1RtI2XZsvU3mW6anpcXJF0vDjd0a3klMNw7y5vr1Q1aft8ddfsPXWY52f700N9RIIWBZ"></stripe-buy-button>';
            } else {
                echo "<p>Please try again.</p>";
                echo '<a href="balanceReload.php">Go back</a>';
                exit;
            }
        } else {
            echo "<p>Amount not set.</p>";
            echo '<a href="balanceReload.php">Go back</a>';
            exit;
        }
        ?>
    </div>
</body>

</html>
