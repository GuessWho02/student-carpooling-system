<?php
include '../base.php';

// POST ------------------------------------------------------------------------
if (is_post()) {
    $passengerID = req('passengerID');

    try {
        $db->beginTransaction();

        $requestQuery = $db->prepare('SELECT requestID FROM passengerrequest WHERE passengerID = ?');
        $requestQuery->execute([$passengerID]);
        $requestIDs = $requestQuery->fetchAll(PDO::FETCH_COLUMN, 0);

        if ($requestIDs) {
            $bookingQuery = $db->prepare('SELECT bookingID FROM bookings WHERE requestID IN (' . implode(',', array_fill(0, count($requestIDs), '?')) . ')');
            $bookingQuery->execute($requestIDs);
            $bookingIDs = $bookingQuery->fetchAll(PDO::FETCH_COLUMN, 0);

            if ($bookingIDs) {
                $transactionQuery = $db->prepare('DELETE FROM transaction WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
                $transactionQuery->execute($bookingIDs);

                $ratingQuery = $db->prepare('DELETE FROM driverrating WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
                $ratingQuery->execute($bookingIDs);

                $deleteBookingQuery = $db->prepare('DELETE FROM bookings WHERE bookingID IN (' . implode(',', array_fill(0, count($bookingIDs), '?')) . ')');
                $deleteBookingQuery->execute($bookingIDs);
            }
        }

        $passengerRequestQuery = $db->prepare('DELETE FROM passengerrequest WHERE passengerID = ?');
        $passengerRequestQuery->execute([$passengerID]);

        $ewalletQuery = $db->prepare('SELECT driverID FROM ewallet WHERE passengerID = ?');
        $ewalletQuery->execute([$passengerID]);
        $ewalletDriver = $ewalletQuery->fetch(PDO::FETCH_ASSOC);

        if ($ewalletDriver) {
            $updateEwalletQuery = $db->prepare('UPDATE ewallet SET passengerID = NULL WHERE passengerID = ?');
            $updateEwalletQuery->execute([$passengerID]);
        } else {
            $deleteEwalletQuery = $db->prepare('DELETE FROM ewallet WHERE passengerID = ?');
            $deleteEwalletQuery->execute([$passengerID]);
        }

        $deleteTransactionQuery = $db->prepare('DELETE FROM transaction WHERE passengerID = ?');
        $deleteTransactionQuery->execute([$passengerID]);

        $deletePassengerQuery = $db->prepare('DELETE FROM passenger WHERE passengerID = ?');
        $deletePassengerQuery->execute([$passengerID]);

        $db->commit();

        ?>
        <script>
            window.location.replace("../index.php");
            alert("<?php echo "Your account has been deleted!" ?>");
        </script>
        <?php
    } catch (PDOException $e) {
        $db->rollBack();
        echo "Error: " . $e->getMessage();
    }
}
?>
