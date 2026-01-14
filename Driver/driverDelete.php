<?php
include '../base.php';

// POST ------------------------------------------------------------------------
if (is_post()) {
    $driverID = req('driverID');

    try {
        // Start a transaction
        $db->beginTransaction();

        // Step 1: Fetch all bookingIDs related to the driverID
        $bookingQuery = $db->prepare('SELECT bookingID FROM bookings WHERE driverID = ?');
        $bookingQuery->execute([$driverID]);
        $bookingIDs = $bookingQuery->fetchAll(PDO::FETCH_COLUMN, 0);

        if ($bookingIDs) {
            // Step 2: Delete related records from the driverrating table
            $ratingQuery = $db->prepare('DELETE FROM driverrating WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
            $ratingQuery->execute($bookingIDs);

            // Step 3: Delete related records from the transaction table
            $transactionQuery = $db->prepare('DELETE FROM transaction WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
            $transactionQuery->execute($bookingIDs);

            // Step 4: Delete records from the bookings table
            $deleteBookingQuery = $db->prepare('DELETE FROM bookings WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
            $deleteBookingQuery->execute($bookingIDs);
        }

        // Step 5: Delete records from the car table
        $carQuery = $db->prepare('DELETE FROM car WHERE driverID = ?');
        $carQuery->execute([$driverID]);

        // Step 6: Update or delete records in the ewallet table
        $ewalletQuery = $db->prepare('SELECT passengerID FROM ewallet WHERE driverID = ?');
        $ewalletQuery->execute([$driverID]);
        $ewalletPassenger = $ewalletQuery->fetch(PDO::FETCH_ASSOC);

        if ($ewalletPassenger) {
            // If the driverID is associated with a passengerID in the ewallet table,
            // only remove the driverID from the ewallet record
            $updateEwalletQuery = $db->prepare('UPDATE ewallet SET driverID = NULL WHERE driverID = ?');
            $updateEwalletQuery->execute([$driverID]);
        } else {
            // If there is no associated passengerID, delete the entire ewallet record
            $deleteEwalletQuery = $db->prepare('DELETE FROM ewallet WHERE driverID = ?');
            $deleteEwalletQuery->execute([$driverID]);
        }

        // Step 7: Delete the driver record itself
        $deleteDriverQuery = $db->prepare('DELETE FROM driver WHERE driverID = ?');
        $deleteDriverQuery->execute([$driverID]);

        // Commit the transaction
        $db->commit();

        ?>
        <script>
            window.location.replace("../index.php");
            alert("<?php echo 'Your account has been deleted!'; ?>");
        </script>
        <?php
    } catch (PDOException $e) {
        // Rollback the transaction in case of error
        $db->rollBack();
        error_log('Error: ' . $e->getMessage()); // Log error to server logs
        ?>
        <script>
            alert("An error occurred while deleting your account. Please try again later.");
        </script>
        <?php
    }
}
?>
