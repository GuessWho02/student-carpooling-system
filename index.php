<?php
session_start();
session_destroy();
// Include the db_config.php file to establish a database connection
include 'base.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carpooling</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #3498db;
            /* Blue background color */
            display: flex;
            flex-direction: column;
            min-height: 80vh;
        }

        header {
            background-color: #333;
            color: #fff;
            text-align: center;
            padding: 10px;
        }

        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .login-buttons {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: auto;
        }

        .login-button {
            width: 200px;
            padding: 10px;
            margin: 10px;
            font-size: 16px;
            background-color: #fff;
            /* White button background */
            color: #3498db;
            /* Blue text color */
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        #image-container {
            text-align: center;
            margin-top: auto;
        }

        #app-image {
            width: 200px;
            /* Adjust the width based on your image size */
            height: auto;
        }
    </style>
</head>

<body>
    <main>
        <div id="image-container">
            <img id="app-image" src="_image/tarumt-logo1.png" alt="App Image">
        </div>

        <div class="login-buttons">
            <button class="login-button" onclick="redirectTo('passenger/passengerLogin.php')">Passenger</button>
            <button class="login-button" onclick="redirectTo('Driver/driverLogin.php')">Driver</button>
        </div>



    </main>

    <script>
        // Function to redirect to a specific page
        function redirectTo(page) {
            window.location.href = page;
        }
    </script>

</body>

</html>