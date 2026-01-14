<?php
// include '../notification.php';
include '../base.php';
include '../AutoRefresh.php';
include '../_backArrow.php';
include '../footer.php';

// GET data from database including transaction amount
$stmt = $db->prepare("
    SELECT pr.requestMakeTime AS date, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.requestStatus, t.amount AS amount
    FROM passengerrequest AS pr
    LEFT JOIN bookings AS b ON pr.requestID = b.requestID
    LEFT JOIN transaction AS t ON b.bookingID = t.bookingID
    WHERE pr.passengerID = :passengerID AND t.type = 'Pay'
");
$stmt->bindParam(':passengerID', $_SESSION['passengerID'], PDO::PARAM_STR);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    body {
        font-family: Arial, sans-serif;
        background-color: #3498db;
    }
        
    table {
        margin: 40 auto;
        border-collapse: collapse;
        width: 100%;
    }

    th, td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }

    th {
        background-color: #f2f2f2;
    }

    tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    tr:hover {
        background-color: #f2f2f2;
    } 

    .amount {
        color: red;
    }
</style>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger History</title>
</head>

<body>
    <?php if (empty($history)) : ?>
        <p style="margin-top: 40px;">No history found.</p>
    <?php else : ?>
        <table>
            <tr>
                <th>Complete Time</th>
                <th>Pickup Location</th>
                <th>Destination</th>
                <th>Number of Passengers</th>
                <th>Request Status</th>
                <th>Amount</th>
            </tr>

            <?php foreach ($history as $row) : ?>
                <tr>
                    <td><?= $row['date'] ?></td>
                    <td><?= $row['pickupLocation'] ?></td>
                    <td><?= $row['destination'] ?></td>
                    <td><?= $row['numberOfPassengers'] ?></td>
                    <td><?= $row['requestStatus'] ?></td>
                    <td class="amount">-RM <?php echo $row['amount']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>