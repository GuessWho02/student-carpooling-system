<?php
// Include the db_config.php file to establish a database connection
include '../base.php';
include '../AutoRefresh.php';
include '../_backArrow.php';
include '../footer.php';
include '../alertFunction.php';
include '../notification.php';

function getUser($passengerID, $db)
{
    $query = "SELECT * FROM passenger WHERE passengerID = :passengerID";
    $stm = $db->prepare($query);
    $stm->bindParam(':passengerID', $passengerID, PDO::PARAM_STR);
    $stm->execute();
    return $stm->fetch(PDO::FETCH_ASSOC);
}

if (isset($_SESSION['passengerID'])) {
    $passengerID = $_SESSION['passengerID'];
    $user = getUser($passengerID, $db);
} else {
    echo '<script>
        alert("You must be logged in to access this page.");
        window.location.href = "passengerLogin.php";
        </script>';
    exit;
}

function displayUserName($user)
{
    // Display user name in a card
    echo '<div class="profile-container">';
    echo '<div class="profile-img">';
    if (!empty($user['profilePic'])) {
        // If the user has a profile picture, display it
        echo '<img src="data:image/jpeg;base64,' . base64_encode($user['profilePic']) . '" alt="Profile Picture">';
    } else {
        // If the user does not have a profile picture, use the default picture
        echo '<img src="https://e7.pngegg.com/pngimages/550/997/png-clipart-user-icon-foreigners-avatar-child-face.png" alt="Default Profile Picture">';
    }
    echo '</div>';
    echo '<div class="profile-description">';
    echo '<p class="user-title"><a href="passengerProfile.php">' . $user['name'] . '</a></p>';
    echo '</div>';
    echo '</div>';
    echo '<div class="menu-bar">';
    echo '</div>';
    echo '</div>';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger View</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        /* Paste your CSS styles here */
        @import url('https://fonts.googleapis.com/css2?family=Lexend+Deca&family=Poppins:wght@400;600&display=swap');

        * {
            font-family: Poppins, sans-serif;
            margin: 0px;
        }

        body {
            height: 100%;
            display: flex;
            justify-content: center;
            /* Center content horizontally */
            align-items: flex-start;
            /* Align content to the top */
            background-color: #3498db;
            /* Change page background color */
            padding: 20px;
            /* Add padding to the body */
        }

        .username-container {
            background-color: #3498db;
            width: 200px;
            /* Adjust the width as per your preference */
            display: flex;
            border-radius: 30px;
            /* Adjust the border-radius for a smaller container */
            padding: 10px;
            justify-content: space-between;
            margin-top: 20px;
            position: absolute;
            top: 0;
            right: 5px;
        }


        .profile-container {
            display: flex;
            gap: 0.5em;
            justify-content: space-between;
            align-items: center;
        }

        .profile-description {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .profile-img {
            border-radius: 50%;
            width: 70px;
            height: 70px;
            overflow: hidden;
        }

        .profile-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-title {
            color: white;
            font-weight: bold;
            font-size: 1.2em;
        }

        .menu-bar {
            display: flex;
            align-items: center;
        }

        .menu-bar i {
            font-size: 25px;
            color: white;
        }

        .menu-bar i:hover {
            cursor: pointer;
        }

        .button-animation {
            position: relative;
            display: inline-block;
            padding: 25px 30px;
            color: var(--accent-color);
            text-transform: uppercase;
            overflow: hidden;
            letter-spacing: 4px;
            transition: 0.5s;
            border: none;
            border-radius: 15px;
            background-color: #16161a;
            position: center;
            /* Position the user card */
            top: 45%;
            /* Align user card to the top */
            right: 5px;
        }

        .button-animation span {
            position: absolute;
            display: block;
        }

        .button-animation span:nth-child(1) {
            top: 0;
            left: -100%;
            width: 100%;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--accent-color));
            animation: btn-anim1 1s linear infinite;
        }

        @keyframes btn-anim1 {
            0% {
                left: -100%;
            }

            50%,
            100% {
                left: 100%;
            }
        }

        .button-animation span:nth-child(2) {
            top: -100%;
            right: 0;
            width: 2px;
            height: 100%;
            background: linear-gradient(180deg, transparent, var(--accent-color));
            animation: btn-anim2 1s linear infinite;
            animation-delay: 0.25s;
        }

        @keyframes btn-anim2 {
            0% {
                top: -100%;
            }

            50%,
            100% {
                top: 100%;
            }
        }

        .button-animation span:nth-child(3) {
            bottom: 0;
            right: -100%;
            width: 100%;
            height: 2px;
            background: linear-gradient(270deg, transparent, var(--accent-color));
            animation: btn-anim3 1s linear infinite;
            animation-delay: 0.5s;
        }

        @keyframes btn-anim3 {
            0% {
                right: -100%;
            }

            50%,
            100% {
                right: 100%;
            }
        }

        .button-animation span:nth-child(4) {
            bottom: -100%;
            left: 0;
            width: 2px;
            height: 100%;
            background: linear-gradient(360deg, transparent, var(--accent-color));
            animation: btn-anim4 1s linear infinite;
            animation-delay: 0.75s;
        }

        @keyframes btn-anim4 {
            0% {
                bottom: -100%;
            }

            50%,
            100% {
                bottom: 100%;
            }
        }

        .button-animation:hover {
            background-color: var(--accent-color);
            color: var(--white-color);
            border-radius: 5px;
            box-shadow: var(--box-shadow);
        }

        /*=============== GOOGLE FONTS ===============*/
        @import url("https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap");

        /*=============== VARIABLES CSS ===============*/
        :root {
            /*========== Colors ==========*/
            /*Color mode HSL(hue, saturation, lightness)*/
            --body-color: #393937;
            --accent-color: #03e9f4;
            --white-color: #fff;
            --box-shadow: 0 0 5px #03e9f4, 0 0 25px #03e9f4, 0 0 50px #03e9f4,
                0 0 100px #03e9f4;

            /*========== Font and typography ==========*/
            /*.5rem = 8px | 1rem = 16px ...*/
            --body-font: "Montserrat", sans-serif;
            --normal-font-size: 1rem;

            /*========== Font weight ==========*/
            --font-regular: 400;
            --font-semi-bold: 600;

            /*========== z index ==========*/
            --z-tooltip: 10;
            --z-fixed: 100;
        }

        /*=============== BASE ===============*/
        * {
            box-sizing: border-box;
            padding: 0;
            margin: 0;
        }



        ul {
            list-style: none;
        }

        a {
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="username-container">
        <?php displayUserName($user); ?>
    </div>

    <?php
    // Assuming $db is your PDO database connection object
    // Assuming $userID holds the current user's ID

    try {
        // Prepare a SQL statement to check if the user has any pending requests
        $sql = "SELECT COUNT(*) AS request_count 
        FROM passengerRequest 
        WHERE passengerID = :passengerID 
        AND (requestStatus != 'Completed' and requestStatus != 'Cancel')";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':passengerID', $passengerID);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $requestCount = $row['request_count'];

        // Determine the link URL based on the validation result
        $linkURL = ($requestCount > 0) ? "trackStatus.php" : "trackLocation.php";

        // Generate the link with the appropriate URL
        echo '<a href="' . $linkURL . '" class="button-animation" onclick="return confirmBooking()">';
        echo '<span></span>';
        echo '<span></span>';
        echo '<span></span>';
        echo '<span></span>';
        echo 'Book a Ride';
        echo '</a>';
    } catch (PDOException $e) {
        // If an exception occurs, display an error message
        echo "Error: " . $e->getMessage();
    }
    ?>

    <script>
        function confirmBooking() {
            // Assuming $db is your PDO database connection object
            // Assuming $userID holds the current user's ID

            <?php
            // Prepare a SQL statement to check if the user has any pending requests
            $sql = "SELECT COUNT(*) AS request_count 
            FROM passengerRequest 
            WHERE passengerID = :passengerID 
            AND (requestStatus != 'Completed' and requestStatus != 'Cancel')";            $stmt = $db->prepare($sql);
            $stmt->bindParam(':passengerID', $passengerID);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $requestCount = $row['request_count'];

            if ($requestCount > 0) {
                // If the user has pending requests, show an alert and return false to prevent the link from being followed
                echo 'showAlert("You already have a pending request. You can only book one request at a time.");';
                echo 'return false;';
            } else {
                // If the user doesn't have any pending requests, return true to allow the link to be followed
                echo 'return true;';
            }

            ?>
        }

        function showAlert(message) {
            // Create a div element for the alert
            var alertDiv = document.createElement("div");
            alertDiv.classList.add("alert-container");

            // Create a div element for the alert content
            var alertContent = document.createElement("div");
            alertContent.classList.add("alert-content");

            // Create an icon for the alert
            var iconDiv = document.createElement("div");
            iconDiv.classList.add("error__icon");
            iconDiv.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" height="24" fill="none"><path fill="#393a37" d="m13 13h-2v-6h2zm0 4h-2v-2h2zm-1-15c-1.3132 0-2.61358.25866-3.82683.7612-1.21326.50255-2.31565 1.23915-3.24424 2.16773-1.87536 1.87537-2.92893 4.41891-2.92893 7.07107 0 2.6522 1.05357 5.1957 2.92893 7.0711.92859.9286 2.03098 1.6651 3.24424 2.1677 1.21325.5025 2.51363.7612 3.82683.7612 2.6522 0 5.1957-1.0536 7.0711-2.9289 1.8753-1.8754 2.9289-4.4189 2.9289-7.0711 0-1.3132-.2587-2.61358-.7612-3.82683-.5026-1.21326-1.2391-2.31565-2.1677-3.24424-.9286-.92858-2.031-1.66518-3.2443-2.16773-1.2132-.50254-2.5136-.7612-3.8268-.7612z"></path></svg>';
            alertContent.appendChild(iconDiv);

            // Create a title for the alert
            var titleDiv = document.createElement("div");
            titleDiv.classList.add("error__title");
            titleDiv.textContent = message;
            alertContent.appendChild(titleDiv);

            // Create a close button for the alert
            var closeButton = document.createElement("div");
            closeButton.classList.add("error__close");
            closeButton.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" viewBox="0 0 20 20" height="20"><path fill="#393a37" d="m15.8333 5.34166-1.175-1.175-4.6583 4.65834-4.65833-4.65834-1.175 1.175 4.65833 4.65834-4.65833 4.6583 1.175 1.175 4.65833-4.6583 4.6583 4.6583 1.175-1.175-4.6583-4.6583z"></path></svg>';
            closeButton.onclick = function() {
                alertDiv.style.display = 'none';
            };
            alertContent.appendChild(closeButton);

            // Append the alert content to the alert container
            alertDiv.appendChild(alertContent);

            // Append the alert container to the document body
            document.body.appendChild(alertDiv);
        }
    </script>



</body>

</html>
<script>
    function showAlert(message) {
        // Create a div element for the alert
        var alertDiv = document.createElement("div");
        alertDiv.classList.add("alert-container");

        // Create a div element for the alert content
        var alertContent = document.createElement("div");
        alertContent.classList.add("alert-content");

        // Create an icon for the alert
        var iconDiv = document.createElement("div");
        iconDiv.classList.add("error__icon");
        iconDiv.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" height="24" fill="none"><path fill="#393a37" d="m13 13h-2v-6h2zm0 4h-2v-2h2zm-1-15c-1.3132 0-2.61358.25866-3.82683.7612-1.21326.50255-2.31565 1.23915-3.24424 2.16773-1.87536 1.87537-2.92893 4.41891-2.92893 7.07107 0 2.6522 1.05357 5.1957 2.92893 7.0711.92859.9286 2.03098 1.6651 3.24424 2.1677 1.21325.5025 2.51363.7612 3.82683.7612 2.6522 0 5.1957-1.0536 7.0711-2.9289 1.8753-1.8754 2.9289-4.4189 2.9289-7.0711 0-1.3132-.2587-2.61358-.7612-3.82683-.5026-1.21326-1.2391-2.31565-2.1677-3.24424-.9286-.92858-2.031-1.66518-3.2443-2.16773-1.2132-.50254-2.5136-.7612-3.8268-.7612z"></path></svg>';
        alertContent.appendChild(iconDiv);

        // Create a title for the alert
        var titleDiv = document.createElement("div");
        titleDiv.classList.add("error__title");
        titleDiv.textContent = message;
        alertContent.appendChild(titleDiv);

        // Create a close button for the alert
        var closeButton = document.createElement("div");
        closeButton.classList.add("error__close");
        closeButton.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" viewBox="0 0 20 20" height="20"><path fill="#393a37" d="m15.8333 5.34166-1.175-1.175-4.6583 4.65834-4.65833-4.65834-1.175 1.175 4.65833 4.65834-4.65833 4.6583 1.175 1.175 4.65833-4.6583 4.6583 4.6583 1.175-1.175-4.6583-4.6583z"></path></svg>';
        closeButton.onclick = function() {
            alertDiv.style.display = 'none';
            window.location.href = 'trackStatus.php'; // Redirect to trackStatus.php
        };
        alertContent.appendChild(closeButton);
        // Append the alert content to the alert container
        alertDiv.appendChild(alertContent);

        // Append the alert container to the document body
        document.body.appendChild(alertDiv);
    }
</script>

<style>
    .alert-container {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 1000;
        /* Ensure the alert appears on top of other content */
    }

    .alert-content {
        background-color: #EF665B;
        border-radius: 8px;
        box-shadow: 0px 0px 5px -3px #111;
        padding: 20px;
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: start;
    }

    .error__icon {
        width: 20px;
        height: 20px;
        transform: translateY(-2px);
        margin-right: 8px;
    }

    .error__icon path {
        fill: #fff;
    }

    .error__title {
        font-weight: 500;
        font-size: 14px;
        color: #fff;
    }

    .error__close {
        width: 20px;
        height: 20px;
        cursor: pointer;
        margin-left: auto;
    }

    .error__close path {
        fill: #fff;
    }
</style>