<?php
include '../base.php';

// Retrieve user information
function getUser($passengerID, $db)
{
    $query = "SELECT * FROM passenger WHERE passengerID = :passengerID";
    $stm = $db->prepare($query);
    $stm->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

if (isset($_SESSION['passengerID'])) {
    $passengerID = $_SESSION['passengerID'];
    $user = getUser($passengerID, $db);
} else {
    $user = null;
}

$transactionID = '';

// Generate a new transactionID
$stm = $db->query("SELECT MAX(transactionID) as max_id FROM transaction");
$result = $stm->fetch(PDO::FETCH_OBJ); // Fetch as object
$maxId = $result->max_id;

// Increment the ID
$nextId = (int) substr($maxId, 1) + 1;
$transactionID = 'T' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

$amount = 50;
$date = date('Y-m-d H:i:s');
$type = "Ewallet";

// DB operation ------------------------------------------------------------

// Insert the new record with the generated ID into the transaction table
$stm = $db->prepare('INSERT INTO transaction (transactionID, passengerID, amount, date, type) VALUES (?, ?, ?, ?, ?)');
$stm->execute([$transactionID, $passengerID, $amount, $date, $type]);

$stm = $db->prepare('SELECT balance FROM ewallet WHERE passengerID = ?');
$stm->execute([$passengerID]);
$balances = $stm->fetch(PDO::FETCH_OBJ); // Fetch as object
$currentBalance = $balances->balance;
$balance = $currentBalance + $amount;

$stm = $db->prepare('UPDATE ewallet SET balance = ? WHERE passengerID = ?');
$stm->execute([$balance, $passengerID]);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #3498db;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 400px;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .container h2 {
            color: #3498db;
            margin-bottom: 20px;
        }

        .container p {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .button-container {
            margin-top: 20px;
        }

        .container button {
            padding: 10px 20px;
            background-color: #3498db;
            border: none;
            border-radius: 4px;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .container button:hover {
            background-color: #4b8ac6;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Payment Success</h2>
        <p>Congratulations, you have reloaded <b>RM<?php echo $amount; ?></b>.</p>
        <div class="button-container">
            <button type="button" onclick="window.location.href='passenger_view.php'">Back to Home</button>
        </div>
    </div>
</body>

</html>
