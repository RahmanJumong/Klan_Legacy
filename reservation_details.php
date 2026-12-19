<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

// Protect the page.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

require_once "db.php";

// Generate CSRF token if one does not exist.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Escape displayed information.
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Validate reservation ID.
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit("Invalid reservation ID.");
}

// Handle reservation editing.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token.
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        http_response_code(403);
        exit("Invalid security token. Please refresh the page and try again.");
    }

    $reservationId = filter_var(
        $_POST["reservation_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $customerName = trim($_POST["customer_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $reservationDate = $_POST["reservation_date"] ?? "";
    $reservationTime = $_POST["reservation_time"] ?? "";
    $guests = filter_var(
        $_POST["guests"] ?? null,
        FILTER_VALIDATE_INT
    );
    $specialRequest = trim($_POST["special_request"] ?? "");

    // Validate date.
    $dateObject = DateTime::createFromFormat('!Y-m-d', $reservationDate);
    $validDate = $dateObject &&
        $dateObject->format('Y-m-d') === $reservationDate;

    // Validate time.
    $timeObject = DateTime::createFromFormat('!H:i', $reservationTime);
    $validTime = $timeObject &&
        $timeObject->format('H:i') === $reservationTime;

    // Validate all fields.
    if (
        !$reservationId ||
        $reservationId !== $id ||
        $customerName === "" ||
        $phone === "" ||
        !$validDate ||
        !$validTime ||
        !$guests ||
        $guests < 1
    ) {
        $_SESSION["flash_message"] = "Please enter valid reservation information.";
        $_SESSION["flash_type"] = "error";

        header("Location: reservation_details.php?id=" . $id);
        exit;
    }

    try {

        // Check that the reservation exists.
        $check = $pdo->prepare(
            "SELECT id FROM reservations WHERE id = :id"
        );

        $check->execute([":id" => $reservationId]);

        if (!$check->fetch()) {
            http_response_code(404);
            exit("Reservation not found.");
        }

        // Update reservation details.
        // Existing status is preserved.
        $sql = "UPDATE reservations SET
                    customer_name = :customer_name,
                    phone = :phone,
                    reservation_date = :reservation_date,
                    reservation_time = :reservation_time,
                    guests = :guests,
                    special_request = :special_request
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":customer_name" => $customerName,
            ":phone" => $phone,
            ":reservation_date" => $reservationDate,
            ":reservation_time" => $reservationTime,
            ":guests" => $guests,
            ":special_request" => $specialRequest,
            ":id" => $reservationId
        ]);

        $_SESSION["flash_message"] = "Reservation updated successfully.";
        $_SESSION["flash_type"] = "success";
    } catch (PDOException $e) {

        error_log("Reservation update error: " . $e->getMessage());

        $_SESSION["flash_message"] = "Unable to update reservation. Please try again.";
        $_SESSION["flash_type"] = "error";
    }

    header("Location: reservation_details.php?id=" . $id);
    exit;
}

// Retrieve reservation details.
$sql = "SELECT * FROM reservations WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([":id" => $id]);

$reservation = $stmt->fetch();

if (!$reservation) {
    http_response_code(404);
    exit("Reservation not found.");
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reservation Details | Klan Legacy</title>

    <style>
        :root {
            --forest-green: #174B36;
            --deep-green: #103525;
            --cream: #F7F8F4;
            --border: #E3E9E3;
            --text-dark: #26352C;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: var(--cream);
            color: var(--text-dark);
            margin: 0;
            padding: 30px;
        }

        .details-container {
            max-width: 850px;
            margin: 30px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.05);
        }

        .details-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 20px;
        }

        .details-header h2 {
            color: var(--forest-green);
            margin: 0;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .detail-item {
            padding: 16px;
            background: var(--cream);
            border-radius: 8px;
        }

        .detail-item label {
            display: block;
            color: #78847B;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .detail-item p {
            margin: 0;
            font-size: 16px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .special-request {
            grid-column: 1 / -1;
        }

        .back-button {
            display: inline-block;
            background: var(--forest-green);
            color: white;
            padding: 11px 18px;
            border-radius: 6px;
            text-decoration: none;
        }

        .back-button:hover {
            background: var(--deep-green);
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .details-container {
                padding: 20px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .special-request {
                grid-column: auto;
            }
        }

        /* Reservation management buttons */

        .management-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .management-form button {
            padding: 11px 18px;
            border: none;
            border-radius: 6px;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        .confirm-button {
            background: #174B36;
        }

        .confirm-button:hover {
            background: #103525;
        }

        .cancel-button {
            background: #B84242;
        }

        .cancel-button:hover {
            background: #873030;
        }

        .status-pending {
            color: #A66A12;
        }

        .status-confirmed {
            color: #174B36;
        }

        .status-cancelled {
            color: #B84242;
        }


        /* Edit Reservation Form */

        .edit-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-top: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: bold;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 14px;
            background: #FFFFFF;
            color: var(--text-dark);
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--forest-green);
            box-shadow: 0 0 0 2px rgba(23, 75, 54, 0.10);
        }

        .form-group textarea {
            resize: vertical;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .save-button {
            background: var(--forest-green);
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        .save-button:hover {
            background: var(--deep-green);
        }

        /* Notification messages */

        .alert {
            padding: 14px 18px;
            margin-bottom: 22px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
        }

        .alert-success {
            background: #EAF1EC;
            color: #174B36;
            border: 1px solid #174B36;
        }

        .alert-error {
            background: #FCEAEA;
            color: #B84242;
            border: 1px solid #B84242;
        }

        @media (max-width: 600px) {
            .edit-form {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

    <div class="details-container">

        <?php if (!empty($_SESSION["flash_message"])): ?>

            <div class="alert alert-<?= e($_SESSION["flash_type"]) ?>">
                <?= e($_SESSION["flash_message"]) ?>
            </div>

            <?php
            unset($_SESSION["flash_message"]);
            unset($_SESSION["flash_type"]);
            ?>

        <?php endif; ?>

        <div class="details-header">

            <h2>Reservation Details</h2>

            <a href="admin_dashboard.php#reservations"
                class="back-button">
                Back to Dashboard
            </a>

        </div>

        <div class="details-grid">

            <div class="detail-item">
                <label>Reservation ID</label>
                <p><?= (int)$reservation["id"] ?></p>
            </div>

            <div class="detail-item">
                <label>Customer Name</label>
                <p><?= e($reservation["customer_name"]) ?></p>
            </div>

            <div class="detail-item">
                <label>Phone Number</label>
                <p><?= e($reservation["phone"]) ?></p>
            </div>

            <div class="detail-item">
                <label>Reservation Date</label>
                <p><?= e($reservation["reservation_date"]) ?></p>
            </div>

            <div class="detail-item">
                <label>Reservation Time</label>
                <p><?= e($reservation["reservation_time"]) ?></p>
            </div>

            <div class="detail-item">
                <label>Number of Guests</label>
                <p><?= (int)$reservation["guests"] ?></p>
            </div>

            <div class="detail-item">
                <label>Reservation Status</label>
                <p><?= e($reservation["status"]) ?></p>
            </div>

            <div class="detail-item">
                <label>Date Submitted</label>
                <p><?= e($reservation["created_at"]) ?></p>
            </div>

            <div class="detail-item special-request">
                <label>Special Requests</label>
                <p>
                    <?= $reservation["special_request"] !== ""
                        ? nl2br(e($reservation["special_request"]))
                        : "No special requests provided." ?>
                </p>
            </div>


            <!-- Edit Reservation Section -->
            <div class="detail-item special-request">

                <h3>Edit Reservation</h3>

                <form action="reservation_details.php?id=<?= (int)$reservation['id'] ?>"
                    method="POST"
                    class="edit-form">

                    <input type="hidden"
                        name="reservation_id"
                        value="<?= (int)$reservation['id'] ?>">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>">

                    <div class="form-group">
                        <label>Customer Name</label>

                        <input type="text"
                            name="customer_name"
                            value="<?= e($reservation['customer_name']) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>

                        <input type="tel"
                            name="phone"
                            value="<?= e($reservation['phone']) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Reservation Date</label>

                        <input type="date"
                            name="reservation_date"
                            value="<?= e($reservation['reservation_date']) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Reservation Time</label>

                        <input type="time"
                            name="reservation_time"
                            value="<?= e(substr($reservation['reservation_time'], 0, 5)) ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>Number of Guests</label>

                        <input type="number"
                            name="guests"
                            min="1"
                            value="<?= (int)$reservation['guests'] ?>"
                            required>
                    </div>

                    <div class="form-group full-width">
                        <label>Special Requests</label>

                        <textarea name="special_request"
                            rows="4"><?= e($reservation['special_request']) ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <button type="submit" class="save-button">
                            Save Changes
                        </button>
                    </div>

                </form>

            </div>


            <div class="detail-item special-request">

                <label>Reservation Management</label>

                <?php if ($reservation["status"] === "Pending"): ?>

                    <form action="update_reservations.php" method="POST"
                        class="management-form">

                        <input type="hidden" name="csrf_token"
                            value="<?= e($_SESSION["csrf_token"]) ?>">

                        <input type="hidden" name="reservation_id"
                            value="<?= (int)$reservation["id"] ?>">

                        <input type="hidden" name="redirect_to"
                            value="details">

                        <button type="submit" name="status"
                            value="Confirmed" class="confirm-button">
                            Confirm Reservation
                        </button>

                        <button type="submit" name="status"
                            value="Cancelled" class="cancel-button">
                            Cancel Reservation
                        </button>

                    </form>

                <?php else: ?>

                    <p class="status-<?= strtolower(e($reservation["status"])) ?>">
                        <?= e($reservation["status"]) ?>
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>

</body>

</html>