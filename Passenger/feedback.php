<?php
include '../base.php';
include '../_backArrow.php';

$bookingID = $_GET['bookingID'];
$requestID = $_GET['requestID'];

$newId = '';

// Generate a new passengerID
$stm = $db->query("SELECT MAX(ratingID) as max_id FROM driverrating");
$result = $stm->fetch();
$maxId = $result->max_id;

// Increment the ID
$nextId = (int) substr($maxId, 1) + 1;
$newId = 'R' . str_pad($nextId, 3, '0', STR_PAD_LEFT);

// Retrieve driverID from bookings table using bookingID
$stm = $db->prepare("SELECT driverID FROM bookings WHERE bookingID = :bookingID");
$stm->bindParam(':bookingID', $bookingID, PDO::PARAM_STR);
$stm->execute();
$driverResult = $stm->fetch(PDO::FETCH_ASSOC);
$driverID = $driverResult['driverID'];

// Retrieve passengerID from passengerrequest table using requestID
$stm = $db->prepare("SELECT passengerID FROM passengerrequest WHERE requestID = :requestID");
$stm->bindParam(':requestID', $requestID, PDO::PARAM_STR);
$stm->execute();
$passengerResult = $stm->fetch(PDO::FETCH_ASSOC);
$passengerID = $passengerResult['passengerID'];

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if a feedback already exists for this booking and passenger
    $stm = $db->prepare("SELECT COUNT(*) as count FROM driverrating WHERE bookingID = :bookingID AND passengerID = :passengerID");
    $stm->bindParam(':bookingID', $bookingID, PDO::PARAM_STR);
    $stm->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $stm->execute();
    $existingFeedback = $stm->fetch(PDO::FETCH_ASSOC)['count'];

    if ($existingFeedback > 0) {
        echo "<script>
                alert('You have already submitted feedback for this booking.');
                window.location.replace('trackStatus.php');
              </script>";
        exit;
    }

    // Retrieve rating and feedback data from POST request
    $rating = isset($_POST['rating']) ? $_POST['rating'] : null;
    $drivingSkills = isset($_POST['drivingSkills']) ? $_POST['drivingSkills'] : null;
    $onTime = isset($_POST['onTime']) ? $_POST['onTime'] : null;
    $feedback = isset($_POST['feedback']) ? $_POST['feedback'] : null;

    // Store rating and feedback data in the database
    try {
        $stm = $db->prepare("INSERT INTO driverrating (ratingID, driverID, passengerID, bookingID, rating, drivingSkills, onTime, feedback) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stm->execute([$newId, $driverID, $passengerID, $bookingID, $rating, $drivingSkills, $onTime, $feedback]);
        echo "<script>
                alert('Thanks for your rating and review');
                window.location.replace('trackStatus.php');
              </script>";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate Your Driver</title>
    <style>
        /* General body styling */
        body {
            font-family: Arial, sans-serif;
            background-color: #3498db;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        /* Container styling */
        .container {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            width: 100%;
            box-sizing: border-box;
        }

        /* Header styling */
        .container h1 {
            text-align: center;
            color: #3498db;
            margin-bottom: 20px;
        }

        /* Star rating styling */
        .rating {
            text-align: center;
            margin-bottom: 20px;
        }

        .rating > span {
            font-size: 40px;
            cursor: pointer;
            transition: color 0.3s;
        }

        .rating > span:before {
            content: "\2605";
            color: #ccc;
        }

        .rating > span:hover:before,
        .rating > span.selected:before {
            color: gold;
        }

        /* Feedback form styling */
        .feedback-input {
            margin-bottom: 20px;
        }

        .feedback-input label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }

        .feedback-input .inline-radio {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 5px;
        }

        .feedback-input .inline-radio input[type="radio"] {
            margin-right: 5px;
        }

        .feedback-input textarea {
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
            resize: vertical;
        }

        button[type="submit"] {
            margin-top: 10px;
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        button[type="submit"]:hover {
            background-color: #2980b9;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Rate Your Driver</h1>
        <div class="rating">
            <span onclick="rate(1)"></span>
            <span onclick="rate(2)"></span>
            <span onclick="rate(3)"></span>
            <span onclick="rate(4)"></span>
            <span onclick="rate(5)"></span>
        </div>
        <form id="feedbackForm" method="post" onsubmit="return validateForm()">
            <div class="feedback-input">
                <label>How do you think the driver's driving skill is?</label>
                <div class="inline-radio">
                    <input type="radio" name="drivingSkills" id="good" value="good" required>
                    <label for="good">Good</label>
                    <input type="radio" name="drivingSkills" id="average" value="average" required>
                    <label for="average">Average</label>
                    <input type="radio" name="drivingSkills" id="poor" value="poor" required>
                    <label for="poor">Poor</label>
                </div>
            </div>
            <div class="feedback-input">
                <label>Did the driver come on time?</label>
                <div class="inline-radio">
                    <input type="radio" name="onTime" id="yes" value="yes" required>
                    <label for="yes">Yes</label>
                    <input type="radio" name="onTime" id="no" value="no" required>
                    <label for="no">No</label>
                </div>
            </div>
            <div class="feedback-input">
                <label for="customFeedback">Write your feedback here:</label>
                <textarea id="customFeedback" name="feedback" placeholder="Write your feedback here"></textarea>
                <input type="hidden" id="ratingInput" name="rating" value="0">
                <button type="submit">Submit Feedback</button>
            </div>
        </form>
    </div>

    <script>
        let rating = 0;

        function rate(stars) {
            rating = stars;
            console.log("Rating selected:", rating);
            document.querySelectorAll('.rating > span').forEach(function(el) {
                el.classList.remove('selected');
            });
            for (let i = 0; i < rating; i++) {
                document.querySelectorAll('.rating > span')[i].classList.add('selected');
            }
            document.getElementById("ratingInput").value = rating;
        }

        function validateForm() {
            let rating = document.getElementById("ratingInput").value;
            if (rating == 0) {
                alert("Please select a rating before submitting.");
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
