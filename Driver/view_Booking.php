<?php
include '../base.php';

// Include your database connection code here

try {
    // Fetch all drivers who have accepted requests that are in progress
    $acceptedDriversQuery = "
        SELECT DISTINCT d.driverID, d.driverName
        FROM Driver d
        JOIN Bookings b ON d.driverID = b.driverID
        WHERE b.bookingStatus = 'In Progress'
    ";
    $acceptedDriversStmt = $db->prepare($acceptedDriversQuery);
    $acceptedDriversStmt->execute();
    $acceptedDrivers = $acceptedDriversStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $_title ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
            display: flex;
            /* Use flexbox for centering */
            justify-content: center;
            /* Center horizontally */
            align-items: center;
            /* Center vertically */
            min-height: 100vh; /* Ensure full viewport height */
        }

        header {
            background-color: #333;
            color: white;
            padding: 1em;
            text-align: center;
        }

        section {
            margin: 20px;
        }

        .driver-list {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }

        .driver-item {
            margin-bottom: 10px;
        }

        .view-details-button {
            background-color: #007BFF;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <header>
        <h1><?= $_title ?></h1>
    </header>

    <section>
        <h2>Drivers Accepting Requests (In Progress)</h2>

        <div class="driver-list">
            <?php if (!empty($acceptedDrivers)) : ?>
                <?php foreach ($acceptedDrivers as $driver) : ?>
                    <div class="driver-item">
                        <p>Driver Name: <?= $driver['driverName'] ?></p>
                        <p>Driver ID: <?= $driver['driverID'] ?></p>

                        <!-- Link to view driver details -->
                        <a href="view_driver_details.php?driverID=<?= $driver['driverID'] ?>" class="view-details-button">View Details</a>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <p>No drivers accepting requests in progress.</p>
            <?php endif; ?>
        </div>
    </section>

</body>

</html>
