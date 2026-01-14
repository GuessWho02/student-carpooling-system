<?php
require_once('../tcpdf/tcpdf.php');

include '../base.php';
include '../_backArrow.php';

// GET -------------------------------------------------------------------------
$stmt = $db->prepare("
    SELECT t.date, b.bookingTime, b.bookingStatus, t.amount AS amount
    FROM bookings AS b
    LEFT JOIN transaction AS t ON b.bookingID = t.bookingID
    WHERE b.driverID = :driverID AND t.type = 'Receive'
");
$stmt->bindParam(':driverID', $_SESSION['driverID'], PDO::PARAM_STR);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total amount
$totalAmount = 0;
foreach ($history as $booking) {
    $totalAmount += $booking['amount'];
}

// Function to generate PDF
ob_start();

function generatePDF($history, $totalAmount) {
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Your Name');
    $pdf->SetTitle('Driver Earnings Report');
    $pdf->SetSubject('Earnings Report');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    $pdf->AddPage();

    $html = '<h1>Driver Earnings Report</h1>';
    $html .= '<table border="1">';
    $html .= '<tr><th>Booking Time</th><th>Booking Status</th><th>Amount</th></tr>';
    foreach ($history as $booking) {
        $html .= '<tr>';
        $html .= '<td>' . $booking['bookingTime'] . '</td>';
        $html .= '<td>' . $booking['bookingStatus'] . '</td>';
        $html .= '<td>+RM ' . number_format($booking['amount'], 2) . '</td>';
        $html .= '</tr>';
    }
    $html .= '<tr><td colspan="2">Total Earn</td><td>+RM ' . number_format($totalAmount, 2) . '</td></tr>';
    $html .= '</table>';

    $pdf->writeHTML($html, true, false, true, false, '');

    $pdf->Output('driver_earnings_report.pdf', 'D'); // 'D' to force download

    exit;

    ob_end_flush();
}

// Check if the PDF generation button is clicked
if (isset($_POST['generate_pdf'])) {
    generatePDF($history, $totalAmount);
}
?>

<style>
   body {
            font-family: Arial, sans-serif;
            /* margin: 0;
            padding: 0; */
            background-color: #3498db;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            margin-top: 60px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f2f2f2;
        } 

        /* Style for positive transaction amounts */
        .amount {
            color: green;
        }

        .total {
            font-weight: bold;
        }
</style>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver History</title>
</head>

<body>

<?php if (empty($history)) : ?>
    <p>No history found.</p>
<?php else : ?>
    <table class="table">
        <tr>
            <th>Booking Time</th>
            <th>Booking Status</th>
            <th>Amount</th>
        </tr>

        <?php foreach ($history as $booking) : ?>
            <tr>
                <td><?= $booking['bookingTime']; ?></td>
                <td><?= $booking['bookingStatus']; ?></td>
                <td class="amount">+RM <?= number_format($booking['amount'], 2); ?></td>
            </tr>
        <?php endforeach; ?>
        <tr class="total">
            <td colspan="2">Total Earn</td>
            <td class="amount">+RM <?= number_format($totalAmount, 2); ?></td>
        </tr>
    </table>

    <!-- Button to generate PDF -->
    <form method="post">
        <button type="submit" name="generate_pdf">Generate PDF</button>
    </form>
<?php endif; ?>
</body>
</html>