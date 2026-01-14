<?php
// Include the database connection file
include '../base.php';
include '../_backArrow.php';

// Check if requestID is provided in the URL
if (isset($_GET['requestID'])) {
    // Get the requestID from the URL
    $requestID = $_GET['requestID'];

    // Fetch the passenger request details from the database
    $stmt = $db->prepare("SELECT requestedDate, requestTime, destination, pickupLocation, numberOfPassengers, requestMakeTime FROM passengerrequest WHERE requestID = ?");
    $stmt->execute([$requestID]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($request) {
        $requestedDate = $request['requestedDate'];
        $requestTime = $request['requestTime'];
        $destination = $request['destination'];
        $pickupLocation = $request['pickupLocation'];
        $numberOfPassengers = $request['numberOfPassengers'];
        $requestMakeTime = $request['requestMakeTime'];

        // Check if the request was made within the last 5 minutes
        $currentTime = time();
        $requestTimeDifference = $currentTime - strtotime($requestMakeTime);
        $cancelWithinTimeLimit = $requestTimeDifference <= (5 * 60); // 5 minutes in seconds

        // Check if form is submitted
        $updateMessage = ""; // Initialize the message variable

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST['delete']) && $cancelWithinTimeLimit) {
                // Update the request status to "Cancel"
                $stmt = $db->prepare("UPDATE passengerrequest SET requestStatus = 'Cancel' WHERE requestID = ?");
                if ($stmt->execute([$requestID])) {
                    header("Location: ../animate/delete.php");
                    exit();
                }
            }
        }
    } else {
        echo "No request found with the provided requestID.";
        exit;
    }
} else {
    echo "RequestID not provided.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Request Details</title>
    <!-- Font Awesome CDN for edit icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .edit-icon {
            float: right;
            color: blue;
            cursor: pointer;
        }

        #date {
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
            width: 100%;
            padding: 10px;
        }

        body {
        --bg: #161d27;
        --primary-font: #4377cb;
        --default-font: black;
        --border: #f1f1f1;
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 0;
        background: linear-gradient(to bottom, #1080A7 30%, #D9D9D9 30%, #D9D9D9 100%);
        overflow: hidden;
        /* Hide scrollbar */
        height: 100vh;
        /* Make sure the body takes the full height of the viewport */
        display: flex;
        justify-content: center;
        align-items: center;
    }


        .container {
            background-color: #fff;
            height: auto;
            padding: 10px;
            border-radius: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            max-width: 90%;
            /* Adjusted to be more close to the sides */
            width: 600px;
            /* Adjusted container width */
            text-align: left;
        }

        .field-container {
            overflow: hidden;
            margin-bottom: 20px;
            /* Add margin bottom for space between div elements */
        }

        h2 {
            text-align: center;
            /* Center align the heading */
        }

        .delete-button {
            background-color: red;
            color: white;
            border: none;
            padding: 10px 20px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 16px;
            border-radius: 5px;
            margin-top: 20px;
            cursor: pointer;

        }

        .delete-button:hover {
            background-color: #ff6666;
        }

        .submit-button {
            background-color: #3D5AFE;
            color: white;
            border: none;
            padding: 10px 20px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 16px;
            border-radius: 5px;
            margin-top: 20px;
        }

        .submit-button:hover {
            background-color: #ff6666;
        }

        /* Center submit button */
        .button-container {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Edit Request</h2>
        <form method="post">
            <div class="field-container">
                <span><strong>Requested Date:</strong> <?php echo $requestedDate; ?></span>
            </div>
            <div class="field-container">
                <span><strong>Request Time:</strong> <?php echo $requestTime; ?></span>
            </div>

            <!-- Add icons and input fields for other three rows -->
            <div class="field-container">
                <span><strong>Destination:</strong> <?php echo $destination; ?></span>
            </div>
            <div class="field-container">
                <span><strong>Pickup Location:</strong> <?php echo $pickupLocation; ?></span>
            </div>
            <div class="field-container">
                <span><strong>Number of Passengers:</strong> <?php echo $numberOfPassengers; ?></span>

            </div>
            <!-- End of added icons and input fields -->

            <div class="button-container">
    <a href="editpage.php?requestID=<?php echo $requestID; ?>" class="submit-button">Submit Edit</a>
</div>


        </form>
        <?php if ($cancelWithinTimeLimit) { ?>
            <form method="post">
                <button type="submit" name="delete" class="delete-button">Delete Request</button>
            </form>
        <?php } else { ?>
            <p>Cannot cancel request. Time limit exceeded.</p>
        <?php } ?>


    </div>
   

</body>

</html>