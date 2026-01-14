<?php
// include '../notification.php';
include '../base.php';
// include '../AutoRefresh.php';
include '../_backArrow.php';
include '../footer.php';
include '../notification.php';

$passengerID = isset($_SESSION['passengerID']) ? $_SESSION['passengerID'] : '';

// Check if the session passengerID is set
if (isset($_SESSION['passengerID'])) {
    $passengerID = $_SESSION['passengerID'];

    // Query to retrieve the balance associated with the passengerID
    $stm = $db->prepare('SELECT balance FROM ewallet WHERE passengerID = ?');
    $stm->execute([$passengerID]);

    // Fetch the balance
    $result = $stm->fetch(PDO::FETCH_ASSOC);
    $balance = $result['balance'];

    // Query to retrieve the transaction history where the status is ewallet
    $stm = $db->prepare('SELECT date, amount FROM transaction WHERE passengerID = ? AND type = "ewallet"');
    $stm->execute([$passengerID]);

    // Fetch the transaction history
    $transactionHistory = $stm->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Wallet</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #3498db;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 800px;
            margin-top: 150px;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .header {
            background-color: #3498db;
            color: #ffffff;
            padding: 20px;
            border-radius: 8px 8px 0 0;
            text-align: center;
        }

        .balance-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }

        .balance {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
        }

        .button-container {
            text-align: center;
        }

        .button {
            padding: 10px 20px;
            background-color: #3498db;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            font-size: 16px;
        }

        .button:hover {
            background-color: #2980b9;
        }

        .transaction-history {
            margin: 20px 0;
        }

        .transaction-history p {
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background-color: #f8f8f8;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .positive-amount {
            color: green;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Passenger E-Wallet</h1>
        </div>
        <div class="balance-container">
            <div class="balance">
                Balance: RM <?php echo $balance; ?>
            </div>
            <div class="button-container">
                <button type="button" class="button" onclick="window.location.href='balanceReload.php';">Top Up</button>
            </div>
        </div>
        <div class="transaction-history">
            <p>Transaction History:</p>
            <?php if (empty($transactionHistory)) : ?>
                <p>No payment history found.</p>
            <?php else : ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactionHistory as $transaction) : ?>
                            <tr>
                                <td><?php echo $transaction['date']; ?></td>
                                <td class="positive-amount">+RM <?php echo $transaction['amount']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
