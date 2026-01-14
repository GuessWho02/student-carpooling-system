<?php
// Assuming you have already established a database connection
include '../_backArrow.php';
include '../base.php';

// Retrieve the requestID from the URL
$requestID = $_GET['requestID'];

try {
    // Query to fetch the destination based on requestID
    $query = "SELECT destination FROM PassengerRequest WHERE requestID = :requestID";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch();

    if ($result) {
        // Destination found, display it
        $destination = $result->destination;
?>
        <p>Destination: <?= $destination ?><span class="copy-icon" onclick="copyToClipboard('<?= $destination ?>')">📋</span></p>

        <!-- Construct the Google Maps link -->
        <?php
        $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($destination);
        ?>
        <p><a href="<?= $googleMapsUrl ?>" target="_blank">View Destination on Google Maps</a></p>

        <!-- Construct the Waze link -->

        <!-- Add button to change all bookings and requests to "Arrive" -->
        <form action="arrive.php" method="post">
            <input type="hidden" name="requestID" value="<?= $requestID ?>">
            <button type="submit">We are Arrive</button>
        </form>
    <?php } else { ?>
        <!-- Destination not found for the given requestID -->
        <p>Destination not found</p>
<?php }
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
?>