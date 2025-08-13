<?php

header("Content-Type: application/json");

try {
    // Ensure request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new Exception($_SERVER['REQUEST_METHOD'] . " method not allowed. Use POST.");
    }

    // Validate required fields
    if (!isset($_POST['PrincipalAmount'], $_POST['Interest_Rate'], $_POST['From_Date'], $_POST['To_Date'], $_POST['Compound_Frequency'])) {
        http_response_code(400);
        throw new Exception("Missing required fields: PrincipalAmount, Interest_Rate, From_Date, To_Date, and Compound_Frequency.");
    }

    // Extract and sanitize input
    $principal = floatval($_POST['PrincipalAmount']);
    $rate = floatval($_POST['Interest_Rate']) / 100;
    $fromDateStr = $_POST['From_Date'];   // Format: DD-MM-YYYY
    $toDateStr = $_POST['To_Date'];       // Format: DD-MM-YYYY
    $frequencyStr = strtolower(trim($_POST['Compound_Frequency']));

    // Parse dates
    $fromDate = DateTime::createFromFormat('d-m-Y', $fromDateStr);
    $toDate = DateTime::createFromFormat('d-m-Y', $toDateStr);

    if (!$fromDate || !$toDate) {
        http_response_code(400);
        throw new Exception("Invalid date format. Use DD-MM-YYYY.");
    }

    // Frequency mapping
    $frequencyMap = [
        'annually' => 1,
        'half-yearly' => 2,
        'quarterly' => 4
    ];

    if (!isset($frequencyMap[$frequencyStr])) {
        http_response_code(400);
        throw new Exception("Invalid frequency. Use annually, half-yearly, or quarterly.");
    }

    $n = $frequencyMap[$frequencyStr];

    // Calculate time in years
    $interval = $fromDate->diff($toDate);
    $years = $interval->y + ($interval->m / 12) + ($interval->d / 365);

    // Compound Interest Calculation: A = P * (1 + r/n)^(nt)
    $amount = $principal * pow(1 + $rate / $n, $n * $years);
    $compoundInterest = $amount - $principal;

    // Respond with JSON
    echo json_encode([
        "status" => 200,
        "message" => "Compound Interest calculated successfully.",
        "PrincipalAmount" => $principal,
        "Interest_Rate" => $rate * 100,
        "From_Date" => $fromDateStr,
        "To_Date" => $toDateStr,
        "Frequency_Per_Year" => $n,
        "Years" => $interval->y,
        "Months" => $interval->m,
        "Days" => $interval->d,
        "Total_Years" => round($years, 4),
        "Compound_Interest" => round($compoundInterest, 2),
        "Total_Amount" => round($amount, 2)
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => http_response_code() ?: 500,
        "error" => $e->getMessage()
    ]);
}
?>
