<?php
// Assuming you have established a database connection already
include '../base.php';
include '../_backArrow.php';
// Retrieve the requestID from the URL parameter
$requestID = $_GET['requestID'];

try {
    // Prepare the SQL query to retrieve payment details and number of passengers
    $query = "SELECT tr.date AS payment_time, tr.type AS payment_type, pr.numberOfPassengers, tr.amount, pr.pickupLocation, pr.destination
              FROM passengerRequest pr
              JOIN bookings b ON pr.requestID = b.requestID
              JOIN transaction tr ON tr.bookingID = b.bookingID
              WHERE pr.requestID = :requestID";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if a result is found
    if ($result) {
        $paymentTime = $result['payment_time'];
        $pickupLocation = $result['pickupLocation'];
        $destination = $result['destination'];
        $paymentType = $result['payment_type'];
        $numberOfPassengers = $result['numberOfPassengers'];
        $amount = $result['amount'];
    } else {
        echo "No payment details found for the specified request ID.";
    }
} catch (PDOException $e) {
    // Handle database errors
    echo "Error: " . $e->getMessage();
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt</title>
    <link rel="stylesheet" href="../_CSS/receipt.css">
</head>

<body><br><br><br><br><br><br>
    <h1 class="page-title">Receipt </h1>
    <br><br>
    <article class="receipt">
        <section class="receipt__half upper">
            <p>Receipt</p>
            <h1><?= $amount ?></h1>
            <p class="sm"><?= $paymentTime ?></p>

            <div class="receipt__content">
                <table>
                    <tbody>
                        <tr>
                            <td> <br> <br><br>Pickup Location:</td>
                            <td> <br> <br> <br><?= $pickupLocation ?></td>
                        </tr>
                        <tr>
                            <td>Destination:</td>
                            <td><?= $destination ?></td>
                        </tr>
                        <tr>
                            <td>Number of Passengers:</td>
                            <td><?= $numberOfPassengers ?></td>
                        </tr>
                        <tr>
                            <td>Payment Type:</td>
                            <td><?= $paymentType ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="receipt__half lower">
            <br>
            <button>More info</button>
        </section>

    </article>

    <script src="../js/receipt.js"></script>
</body>

</html>