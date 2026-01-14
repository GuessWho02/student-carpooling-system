<?php
include '../base.php';
include '../AutoRefresh.php';
include '../_backArrow.php';
include '../footer.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Reload</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #3498db;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            height: 100vh;
        }

        .container {
            width: 90%;
            max-width: 800px;
            margin-top: 250px;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        h3 {
            margin-bottom: 20px;
            font-size: 24px;
        }

        .button-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
        }

        .amount-button {
            padding: 15px 30px;
            margin: 10px;
            background-color: #3498db;
            border: none;
            border-radius: 8px;
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease;
            text-transform: uppercase;
        }

        .amount-button:hover {
            background-color: #2980b9;
            transform: scale(1.05);
        }

        .amount-button:active {
            background-color: #1f6e99;
        }

        #customAmountForm {
            display: none;
        }
    </style>
</head>

<body>
    <div class="container">
        <h3>Please select an amount to reload</h3>
        <div class="button-container">
            <button class="amount-button" onclick="reload(10)">RM 10</button>
            <button class="amount-button" onclick="reload(30)">RM 30</button>
            <button class="amount-button" onclick="reload(50)">RM 50</button>
            <!-- <button class="amount-button" onclick="selectCustomAmount()">Other Amount</button> -->
        </div>
        <form id="customAmountForm" action="ewalletPayment.php" method="post">
            <input type="hidden" name="amount" id="customAmountInput">
        </form>
    </div>

    <script>
        function reload(amount) {
            document.getElementById('customAmountInput').value = amount;
            document.getElementById('customAmountForm').submit();
        }

        // function selectCustomAmount() {
        //     var customAmount = prompt("Enter custom amount:");
        //     if (customAmount !== null && customAmount.trim() !== "") {
        //         document.getElementById('customAmountInput').value = customAmount;
        //         document.getElementById('customAmountForm').submit();
        //     }
        // }
    </script>
</body>

</html>
