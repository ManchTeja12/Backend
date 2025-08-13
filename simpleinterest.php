<?php
header("Content-Type: application/json");

try {
    // Ensure POST method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new Exception($_SERVER['REQUEST_METHOD'] . " method not allowed. Use POST.");
    }

    // Required parameters
    if (!isset($_POST['PrincipalAmount'], $_POST['Interest_Rate'], $_POST['From_Date'], $_POST['To_Date'])) {
        http_response_code(400);
        throw new Exception("Missing required parameters.");
    }

    // Get POST parameters
    $principal = floatval($_POST['PrincipalAmount']);
    $rate = floatval($_POST['Interest_Rate']);
    $fromDateStr = $_POST['From_Date'];
    $toDateStr = $_POST['To_Date'];

    // Validate input
    if ($principal <= 0 || $rate <= 0) {
        http_response_code(400);
        throw new Exception("Principal and Interest Rate must be greater than zero.");
    }

    // Try parsing dates
    $fromDate = DateTime::createFromFormat('d-m-Y', $fromDateStr);
    $toDate = DateTime::createFromFormat('d-m-Y', $toDateStr);

    if (!$fromDate || !$toDate) {
        http_response_code(400);
        throw new Exception("Invalid date format. Use dd-mm-yyyy.");
    }

    if ($toDate < $fromDate) {
        http_response_code(400);
        throw new Exception("To_Date must be after From_Date.");
    }

    // Calculate difference in days
    $interval = $fromDate->diff($toDate);
    $days = $interval->days;
    $years = $days / 365.0;

    // Calculate Simple Interest
    $simpleInterest = ($principal * $rate * $years) / 100;
    $totalAmount = $principal + $simpleInterest;

    echo json_encode([
        "status" => 200,
        "message" => "Calculation successful",
        "PrincipalAmount" => $principal,
        "Interest_Rate" => $rate,
        "From_Date" => $fromDateStr,
        "To_Date" => $toDateStr,
        "Time_Period" => $interval->format('%y years, %m months, %d days'),
        "Total_Years" => round($years, 4),
        "simple_interest" => round($simpleInterest, 2),
        "Total_Amount" => round($totalAmount, 2)
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => 400,
        "message" => $e->getMessage()
    ]);
}
