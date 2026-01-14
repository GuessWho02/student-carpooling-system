<?php
include '../footer.php';
include '../base.php';
include 'passengerCurrentLocation.php';
include '../notification.php';

$passengerID = isset($_SESSION['passengerID']) ? $_SESSION['passengerID'] : '';

if (isset($_SESSION['Pcurrent_address'])) {
  // Retrieve the address from the session variable
  $currentAddress = $_SESSION['Pcurrent_address'];
} else {
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Progress Bar</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      padding: 0;
      background-color: #3498db;
      display: flex;
      /* Use flexbox for centering */
      justify-content: center;
      /* Center horizontally */
      align-items: center;
      /* Center vertically */
      min-height: 100vh;
      /* Ensure full viewport height */
    }

    .container {
      background-color: #fff;
      height: 400px;
      padding: 10px;
      border-radius: 20px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
      max-width: 90%;
      /* Adjusted to be more close to the sides */
      width: 600px;
      /* Adjusted container width */
      text-align: center;
    }

    .status-container {

      left: 0;
    }

    ol.steps {
      list-style: none;
      margin: 0;
      padding: 0;
      display: table;
      table-layout: fixed;
      width: 100%;
      color: darken(#e6e6e6, 33%);
      height: 4rem;
    }

    ol.steps>.step {
      position: relative;
      display: table-cell;
      text-align: center;
      font-size: 0.875rem;
      color: #6D6875;

      /* Allow content to determine width */

    }

    ol.steps>.step:before {
      content: attr(data-step);
      display: block;
      margin: 0 auto;
      background: #ffffff;
      border: 2px solid #e6e6e6;
      color: #e6e6e6;
      width: 2rem;
      height: 2rem;
      text-align: center;
      margin-bottom: -4.9rem;
      line-height: 1.9rem;
      border-radius: 100%;
      position: relative;
      z-index: 1;
      font-weight: 700;
      font-size: 1rem;

    }

    ol.steps>.step:after {
      content: '';
      position: absolute;
      display: block;
      background: #e6e6e6;
      width: 100%;
      height: 0.125rem;
      top: 1rem;
      left: 50%;

    }

    ol.steps>.step:last-child:after {
      display: none;
    }

    ol.steps>.step.is-complete:before {
      content: '\2713';
      color: #f68e20;
      background: #fef0e2;
      border: 2px solid #f68e20;
    }

    ol.steps>.step.is-complete:after {
      background: #f68e20;
    }

    ol.steps>.step.is-active {
      font-size: 1.5rem;
    }

    ol.steps>.step.is-active:before {
      color: #fff;
      border: 2px solid #f68e20;
      background: #f68e20;
      margin-bottom: -5.9rem;
    }

    .step-text {
      margin-top: 0.5rem;
      font-size: 0.875rem;
    }

    .button {
      background-color: #007BFF;
      color: white;
      margin: 5px;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
    }

    .loader {
      width: 102px;
      height: 40px;
      position: relative;
    }

    .car__body {
      animation: shake 0.2s ease-in-out infinite alternate;
    }

    .car__line {
      stroke-dasharray: 22;
      animation-fill-mode: both;
    }

    @keyframes shake {
      0% {
        transform: translateY(-1%);
      }

      100% {
        transform: translateY(3%);
      }
    }

    @keyframes line {
      0% {
        stroke-dashoffset: 22;
      }

      25% {
        stroke-dashoffset: 22;
      }

      50% {
        stroke-dashoffset: 0;
      }

      51% {
        stroke-dashoffset: 0;
      }

      80% {
        stroke-dashoffset: -22;
      }

      100% {
        stroke-dashoffset: -22;
      }


    }
  </style>
</head>

<body>
  <div class="container">
    <br><br><br><br><br>
    <ol class="steps">
      <li class="step" data-step="1">
        <div class="step-text">Requesting</div>
      </li>
      <li class="step" data-step="2">
        <div class="step-text">Accepted</div>
      </li>
      <li class="step" data-step="3">
        <div class="step-text">Pick Up</div>
      </li>
      <li class="step" data-step="4">
        <div class="step-text">Paid</div>
      </li>
      <li class="step" data-step="5">
        <div class="step-text">Arrive</div>
      </li>
    </ol>
    <?php

    function getTotalPassengers($requestID, $db)
    {
      try {
        // Get the driverID associated with the requestID from the bookings table
        $stmt = $db->prepare("
            SELECT b.driverID, d.name AS driverName, c.carPlate, c.carColor, c.carBrand
            FROM bookings b 
            JOIN car c ON b.driverID = c.driverID 
            JOIN driver d ON c.driverID = d.driverID 
            WHERE b.requestID = :requestID
        ");
        // Execute the statement with the bound parameter
        $stmt->execute(['requestID' => $requestID]);

        // Fetch the result as an object
        $booking = $stmt->fetch(PDO::FETCH_OBJ);

        if ($booking) {
          // Retrieve driverID and carPlate from the result
          $driverID = $booking->driverID;
          $driverName = $booking->driverName;
          $carPlate = $booking->carPlate;
          $carColor = $booking->carColor;
          $carBrand = $booking->carBrand;
          echo "Driver Name: $driverName<br>";
          echo "Car Plate : $carPlate <br>";
          echo "Car Color : $carColor <br>";
          echo "Car Brand : $carBrand <br>";
          // Get the total number of passengers for all requests associated with the same driver, excluding the current request
          $totalPassengersQuery = "
                    SELECT SUM(pr.numberOfPassengers) AS totalPassengers
                    FROM passengerrequest pr
                    JOIN bookings b ON pr.requestID = b.requestID
                    WHERE pr.requestStatus = 'Accepted'
                      AND pr.passengerID != (
                        SELECT passengerID
                        FROM passengerrequest
                        WHERE requestID = :requestID
                      )
                      AND b.driverID = :driverID
                ";
          $totalPassengersStmt = $db->prepare($totalPassengersQuery);
          $totalPassengersStmt->bindParam(':requestID', $requestID, PDO::PARAM_STR);
          $totalPassengersStmt->bindParam(':driverID', $driverID, PDO::PARAM_STR);
          $totalPassengersStmt->execute();
          $totalPassengers = $totalPassengersStmt->fetchColumn();

          if ($totalPassengers != false) {
            echo "<br>Other Passengers: $totalPassengers<br>"; // Debug statement
            return $totalPassengers; // Return the total number of passengers
          } else {
            echo "<br>No passengers found for the driver (excluding the current request)<br>"; // Debug statement
            return 0; // No passengers found for the driver (excluding the current request)
          }
        } else {
          echo "No booking found for the requestID: $requestID<br>"; // Debug statement
          return 0; // No booking found for the requestID
        }
      } catch (PDOException $e) {
        // Handle database errors
        echo "Error: " . $e->getMessage() . "<br>"; // Debug statement
        return 0;
      }
    }

    try {
      // Prepare the SQL query to retrieve the status of the passenger's request
      $stmt = $db->prepare("SELECT pr.requestID, pr.requestStatus, b.bookingID 
        FROM passengerRequest pr 
        LEFT JOIN bookings b ON pr.requestID = b.requestID 
        WHERE pr.passengerID = :passengerID 
        AND pr.requestStatus NOT IN ('Completed', 'Cancel')");

      $stmt->execute(['passengerID' => $passengerID]);
      $result = $stmt->fetch();

      // Check if a result is found
      if ($result) {
        $status = $result->requestStatus;

        // Update the step classes based on the request status
        echo "<script>";
        echo "var steps = document.querySelectorAll('.step');";
        echo "steps.forEach(step => {";
        echo "  step.classList.remove('is-active');"; // Remove active class from all steps initially
        echo "  step.classList.remove('is-complete');"; // Remove complete class from all steps initially
        echo "});";
        echo "switch('$status') {";
        echo "  case 'Requesting':";
        echo "    steps[0].classList.add('is-complete');";
        echo "    steps[0].classList.add('is-active');";

        echo "    break;";
        echo "  case 'Accepted':";
        echo "    steps[0].classList.add('is-complete');";
        echo "    steps[1].classList.add('is-complete');";
        echo "    steps[1].classList.add('is-active');";

        echo "    break;";
        echo "  case 'Pick Up':";
        echo "    steps[0].classList.add('is-complete');";
        echo "    steps[1].classList.add('is-complete');";
        echo "    steps[2].classList.add('is-complete');";
        echo "    steps[2].classList.add('is-active');";
        echo "    break;";
        echo "  case 'Paid':";
        echo "    steps[0].classList.add('is-complete');";
        echo "    steps[1].classList.add('is-complete');";
        echo "    steps[2].classList.add('is-complete');";
        echo "    steps[3].classList.add('is-complete');";
        echo "    steps[3].classList.add('is-active');";
        echo "    break;";
        echo "  case 'Arrive':";
        echo "    steps[0].classList.add('is-complete');";
        echo "    steps[1].classList.add('is-complete');";
        echo "    steps[2].classList.add('is-complete');";
        echo "    steps[3].classList.add('is-complete');";
        echo "    steps[4].classList.add('is-complete');";
        echo "    steps[4].classList.add('is-active');";
        echo "    break;";
        echo "default: ";
        echo "hi";
        echo "}";
        echo "</script>";
        switch ($status) {
          case 'Requesting':
            echo "<p>Your booking is waiting for a driver to accept.</p><br>";
            $cancelURL = "editRequest.php?requestID={$result->requestID}";
            echo '<button class="button" onclick="window.location.href = \'' . $cancelURL . '\';">Edit Request</button>';
            break;
          case 'Accepted':
            echo "<p>Your booking has been accepted.</p>";

            $requestID = $result->requestID; // Assigning the request ID
            $totalPassengers = getTotalPassengers($requestID, $db);
            echo "<br>";
            echo "<p>Your driver is on the way to pick you up.</p> <br>";
            $paymentURL = "ViewDriverLocation.php?bookingID={$result->bookingID}";
            // Button to proceed to payment page
            echo '<button class="button" onclick="window.location.href = \'' . $paymentURL . '\';">View Driver Location</button>';


            break;
          case 'Pick Up':
            echo "<p>On the way to destination </p> <br>";
            $paymentURL = "payment.php?bookingID={$result->bookingID}&requestID={$result->requestID}";
            // Button to proceed to payment page
            echo '<button class="button" onclick="window.location.href = \'' . $paymentURL . '\';">View Payment</button>';
            break;

          case 'Paid':
            // Display appropriate message for Paid status
            echo "<p>Your payment has been successfully processed.</p><br>";
            $receiptURL = "receipt.php?bookingID={$result->bookingID}&requestID={$result->requestID}";
            $feedbackURL = "feedback.php?bookingID={$result->bookingID}&requestID={$result->requestID}";

            echo '<button class="button" onclick="window.location.href =\'' . $receiptURL . '\';">Check Receipt </button>';
            echo '<button class="button" onclick="window.location.href =\'' . $feedbackURL . '\';">Give driver a feedback </button>';

            break;
          case 'Arrive':
            echo "<p>You have arrived at your destination.</p>";
            break;
          default:
            echo "<p>You dont have any booking now </p><br>";
            $requestURL = "passenger_view.php";
            echo "";
            echo '<button class="button" onclick="window.location.href = \'' . $requestURL . '\';">Make Request</button>';

            break;
        }
      } else {
        echo "<p>You dont have any booking now </p><br>";
        $requestURL = "passenger_view.php";
        echo "";
        echo '<button class="button" onclick="window.location.href = \'' . $requestURL . '\';">Make Request</button>';
      }
    } catch (PDOException $e) {
      // Handle database errors
      echo "Error: " . $e->getMessage();
    }
    ?>


  </div>
  <script>
    // Get the modal
    var modal = document.getElementById("driverModal");

    // Function to open the modal
    function openModal() {
        modal.style.display = "block";
    }

    // Function to close the modal
    function closeModal() {
        modal.style.display = "none";
    }

    // Close the modal when the user clicks anywhere outside of it
    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }
</script>
</body>

</html>