
<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";

if (
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    http_response_code(403);
    exit("Invalid security token. Please refresh the dashboard and try again.");
}


$reservationId = filter_var(
    $_POST["reservation_id"] ?? null,
    FILTER_VALIDATE_INT
);

$status = $_POST["status"] ?? "";

$allowedStatuses = ["Confirmed", "Cancelled"];

if (
    !$reservationId ||
    !in_array($status, $allowedStatuses, true)
) {
    header("Location: admin_dashboard.php");
    exit;
}

$sql = "UPDATE reservations
        SET status = :status
        WHERE id = :id";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ":status" => $status,
    ":id" => $reservationId
]);

// Redirect to the page where the action originated.
if (($_POST["redirect_to"] ?? "") === "details") {

    header("Location: reservation_details.php?id=" . $reservationId);

} else {

    header("Location: admin_dashboard.php");

}

exit;
