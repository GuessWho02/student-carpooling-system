<?php
include '../base.php';
include '../_backArrow.php';

// Check if the session variable is set
if (isset($_SESSION['current_address'])) {
    // Retrieve the address from the session variable
    $currentAddress = $_SESSION['current_address'];
} else {
    // If session variable is not set, set current address to a default value or handle the situation accordingly
    $currentAddress = "Unknown";
}

try {
    // Create a PDO connection to the carpooling database
    $db = new PDO('mysql:host=localhost;dbname=fyp', 'root', '', [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    ]);

    // Set the PDO error mode to exception
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch passenger requests with passenger details where the requestStatus is 'requesting'
    $query = "
        SELECT pr.requestID, pr.passengerID, pr.requestTime, pr.requestedDate, pr.pickupLocation, pr.destination, pr.numberOfPassengers, pr.distance, p.name
        FROM PassengerRequest pr
        JOIN Passenger p ON pr.passengerID = p.passengerID
        WHERE pr.requestStatus = 'requesting'
    ";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $passengerRequests = $stmt->fetchAll();
} catch (PDOException $e) {
    // If an exception occurs, display an error message
    echo "Error: " . $e->getMessage();
}

// Define variables to store distances
$distanceInKmToDestination = 0;
$distanceInKmToPickUp = 0;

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
            overflow: hidden;
            /* Hide scrollbar */
            background-attachment: fixed;
            /* Fix the background */
            height: 100%;
            overflow-y: auto;
        }

        h2 {
            color: black;
            padding: 1em 1em;
            /* Reduce padding on top */
            /* Add margin on top */
            text-align: center;
        }

        .current-location-container {
            text-align: center;
            margin-top: 10px;
            background-color: white;
            border-radius: 27px;
            /* Adjust margin as needed */
        }

        section {
            margin: 20px;
        }

        .request-card {
            background-color: white;
            margin: 10px 0px;
            /* Adjust margin on the sides */
            padding: 20px;
            box-shadow: 3px 10px 20px rgba(0, 0, 0, 0.2);
            border-radius: 27px;
            border: 0;
        }

        .proceed-button {
            margin-top: 5px;
            background-color: #007BFF;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s ease;
        }

        .proceed-button-container {
            text-align: center;
        }

        .tag-container {
            margin-top: 10px;
        }

        .tag {
            background-color: #007BFF;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            margin-right: 5px;
            display: inline-block;
        }

        .tag-remove {
            cursor: pointer;
            color: white;
            margin-left: 5px;
        }

        body {
            background-color: #f2f2f2;
            font-family: sans-serif;
        }

        .search-box {
            width: 90%;
            position: relative;
            display: flex;
            margin: 0 auto;
            /* Center horizontally */
        }

        .search-input {
            width: 100%;
            padding: 10px;
            border: 4px solid #111d5e;
            border-radius: 10px 0 0 10px;
            border-right: none;
            outline: none;
            font-size: 20px;
            color: tomato;
            background: none;
        }

        .search-button {
            text-align: center;
            height: 51px;
            width: 40px;
            outline: none;
            cursor: pointer;
            border: 4px solid #111d5e;
            border-radius: 0 10px 10px 0;
            border-left: none;
            background: none;
            font-size: 20px;
            border-left: 4px solid #111d5e;
            color: black; /* Change the color of the search icon */
        }

        .container {
            width: 35%;
            position: absolute;
            left: 40%;
            top: 40%;
            transform: translate(-50%, -50%);
        }
    </style>
</head>

<body>
    <div class="back-button" onclick="goBack()">
        &#9664; Back
    </div>

    <section>
        <br>
        <h2>Passenger Requests List</h2>

        <div class="tag-container" id="tag-container">
            <!-- Search tags will be dynamically added here -->
        </div>

        <div class="current-location-container"><br>
            <?php echo "Current Address: $currentAddress"; ?>
            <br> <br>
            <form method="GET">
                <div class="search-box">
                    <input type="text" id="search" class="search-input" placeholder="Search.." name="search">
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>

        <?php
        // Check if search query is provided
        $searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
        if (!empty($searchQuery)) {
            echo "<script>addTag('$searchQuery');</script>";
        }
        foreach ($passengerRequests as $request) :
            // If search query is provided
            if (!empty($searchQuery)) {
                // Convert the passenger request object to an array
                $requestArray = (array) $request;

                // Check if any of the values in the request array contain the search query
                $match = false;
                foreach ($requestArray as $value) {
                    // Case-insensitive search
                    if (stripos($value, $searchQuery) !== false) {
                        $match = true;
                        break;
                    }
                }

                // If none of the values match the search query, skip this request
                if (!$match) {
                    continue;
                }
            }

            // Calculate distances
            $distanceToDestination = getDistance($currentAddress, $request->destination, "AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o");
            $distanceToPickup = getDistance($currentAddress, $request->pickupLocation, "AIzaSyBQhH7-ulcfWnzqnumMAbkoi942_oNT5_o");

            // If distances are retrieved successfully, convert them to kilometers
            if ($distanceToDestination !== false) {
                $distanceInKmToDestination = round($distanceToDestination / 1000, 2);
            }
            if ($distanceToPickup !== false) {
                $distanceInKmToPickUp = round($distanceToPickup / 1000, 2);
            }
        ?>

            <div class="request-card">
                <p><strong>Destination:</strong> <?= $request->destination ?><strong> (<?= $distanceInKmToDestination ?> KM from Your Current Location)</strong></p>
                <p><strong>Requested Date:</strong> <?= $request->requestedDate ?></p>
                <p><strong>Requested Time:</strong> <?= $request->requestTime ?></p>
                <p><strong>Pickup Location:</strong> <?= $request->pickupLocation ?><strong> (<?= $distanceInKmToPickUp ?> KM from Your Current Location)</strong></p>
                <p><strong>Trip Distance:</strong> <?= $request->distance ?> KM</p>
                <p><strong>Number of Passengers:</strong> <?= $request->numberOfPassengers ?></p>
                <div class="proceed-button-container">
                    <a href="RequestDetail.php?passengerId=<?= $request->passengerID ?>&requestId=<?= $request->requestID ?>" class="proceed-button">Select</a>
                </div>
            </div>

        <?php endforeach; ?>

        <br>
    </section>

    <script src="https://kit.fontawesome.com/43dcc20e7a.js" crossorigin="anonymous"></script>

    <script>
        // Function to add a tag
        function addTag(tag) {
            var tagContainer = document.getElementById('tag-container');
            var tagElement = document.createElement('span');
            tagElement.className = 'tag';
            tagElement.textContent = tag;
            // Create a button to remove the tag
            var removeButton = document.createElement('span');
            removeButton.className = 'tag-remove';
            removeButton.textContent = 'X';
            removeButton.addEventListener('click', function() {
                tagContainer.removeChild(tagElement);
            });
            tagElement.appendChild(removeButton);
            tagContainer.appendChild(tagElement);
        }
    </script>
</body>

</html>
