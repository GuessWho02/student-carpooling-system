<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        .back-button {
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 20px;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <section>
        <div class="back-button" onclick="goBack()">
            &#9664; Back
        </div>

    </section>

    <script>
        function goBack() {
            window.history.back();
        }
    </script>

</body>

</html>