<?php
header("Content-Type: application/json");

// Database connection
$host = "localhost";  
$user = "root";       // default XAMPP MySQL user
$pass = "";           // default password is empty in XAMPP
$dbname = "interest"; // make sure you created this DB

$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode([
        "status" => 0,
        "message" => "Database connection failed: " . $conn->connect_error
    ]);
    exit;
}

// Read input (POST)
$loan_amount       = isset($_POST['loan_amount']) ? floatval($_POST['loan_amount']) : 0;
$interest_rate     = isset($_POST['interest_rate']) ? floatval($_POST['interest_rate']) : 0;
$course_duration   = isset($_POST['course_duration']) ? intval($_POST['course_duration']) : 0;
$repayment_years   = isset($_POST['repayment_years']) ? intval($_POST['repayment_years']) : 0;
$moratorium_months = isset($_POST['moratorium_months']) ? intval($_POST['moratorium_months']) : 0;
$interest_type     = isset($_POST['interest_type']) ? $_POST['interest_type'] : "compound"; // simple/compound

if ($loan_amount <= 0 || $interest_rate <= 0 || $repayment_years <= 0) {
    echo json_encode([
        "status" => 0,
        "message" => "Invalid input parameters"
    ]);
    exit;
}

// Convert values
$monthly_rate = $interest_rate / (12 * 100);
$repayment_months = $repayment_years * 12;

// Calculate Moratorium Interest
$moratorium_interest = 0;
if ($moratorium_months > 0) {
    if ($interest_type == "simple") {
        $moratorium_interest = $loan_amount * ($interest_rate/100) * ($moratorium_months/12);
    } else {
        $moratorium_interest = $loan_amount * (pow((1+$monthly_rate), $moratorium_months) - 1);
    }
}

// New principal after moratorium
$new_principal = $loan_amount + $moratorium_interest;

// EMI Calculation
$emi = 0;
if ($monthly_rate > 0) {
    $emi = ($new_principal * $monthly_rate * pow(1 + $monthly_rate, $repayment_months)) / 
           (pow(1 + $monthly_rate, $repayment_months) - 1);
} else {
    $emi = $new_principal / $repayment_months;
}

// Total Payment and Interest
$total_payment = $emi * $repayment_months;
$total_interest = $total_payment - $loan_amount;

// Save calculation into DB
$stmt = $conn->prepare("INSERT INTO education_loans 
    (loan_amount, interest_rate, course_duration, repayment_years, moratorium_months, interest_type, moratorium_interest, monthly_emi, total_interest, total_payment) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("diiisdddd",
    $loan_amount, $interest_rate, $course_duration, $repayment_years, $moratorium_months,
    $interest_type, $moratorium_interest, $emi, $total_interest, $total_payment
);

if ($stmt->execute()) {
    $status = 1;
    $message = "Calculation successful and saved to database";
} else {
    $status = 0;
    $message = "Database insert failed: " . $stmt->error;
}

// Response
$response = [
    "status" => $status,
    "loan_amount" => round($loan_amount,2),
    "interest_rate" => $interest_rate,
    "course_duration_years" => $course_duration,
    "repayment_years" => $repayment_years,
    "moratorium_months" => $moratorium_months,
    "interest_type" => $interest_type,
    "moratorium_interest" => round($moratorium_interest,2),
    "monthly_emi" => round($emi,2),
    "total_interest" => round($total_interest,2),
    "total_payment" => round($total_payment,2),
    "message" => $message
];

echo json_encode($response, JSON_PRETTY_PRINT);

// Close
$stmt->close();
$conn->close();
?>
