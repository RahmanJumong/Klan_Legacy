
<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

// Generate a CSRF token if one does not already exist.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Protect the dashboard.
if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

require_once "db.php";

// Search and filter reservations.
$search = trim($_GET["search"] ?? "");
$statusFilter = $_GET["status"] ?? "";
$dateFilter = $_GET["date"] ?? "";

$sql = "SELECT * FROM reservations
        WHERE (
            customer_name LIKE :search
            OR phone LIKE :search
        )";

$params = [
    ":search" => "%" . $search . "%"
];

if (in_array($statusFilter, ["Pending", "Confirmed", "Cancelled"], true)) {
    $sql .= " AND status = :status";
    $params[":status"] = $statusFilter;
}

if ($dateFilter !== "") {
    $dateObject = DateTime::createFromFormat("!Y-m-d", $dateFilter);

    if ($dateObject && $dateObject->format("Y-m-d") === $dateFilter) {
        $sql .= " AND reservation_date = :date";
        $params[":date"] = $dateFilter;
    }
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$reservations = $stmt->fetchAll();

// Calculate reservation statistics.

$statsSql = "SELECT
    COUNT(*) AS total,
    SUM(status = 'Pending') AS pending,
    SUM(status = 'Confirmed') AS confirmed,
    SUM(status = 'Cancelled') AS cancelled
    FROM reservations";

$statsStmt = $pdo->query($statsSql);

$stats = $statsStmt->fetch();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Klan Legacy</title>

    <style>
        
:root {
    --forest-green: #174B36;
    --deep-green: #103525;
    --light-green: #EAF1EC;
    --cream: #F7F8F4;
    --white: #FFFFFF;
    --text-dark: #26352C;
    --text-muted: #78847B;
    --border: #E3E9E3;
    --danger: #B84242;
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

/* Dashboard header */

header {
    background: var(--forest-green);
    color: var(--white);
    padding: 25px 30px;
    border-radius: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 5px 18px rgba(16, 53, 37, 0.12);
}

header h2 {
    margin: 0 0 8px;
    font-size: 24px;
}

header p {
    margin: 0;
    color: #D5E4D9;
}

/* Main content */

.container {
    margin-top: 30px;
    background: var(--white);
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0, 0, 0, 0.04);
    overflow-x: auto;
}

.container h2 {
    color: var(--deep-green);
    margin-top: 0;
}

/* Statistics cards */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: var(--white);
    padding: 22px;
    border: 1px solid var(--border);
    border-left: 5px solid var(--forest-green);
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.03);
}

.stat-card h3 {
    font-size: 14px;
    font-weight: normal;
    color: var(--text-muted);
    margin: 0 0 12px;
}

.stat-card p {
    font-size: 30px;
    font-weight: bold;
    color: var(--forest-green);
    margin: 0;
}

/* Search and filters */

.search-form {
    display: flex;
    gap: 12px;
    margin: 22px 0;
    flex-wrap: wrap;
}

.search-form input,
.search-form select {
    padding: 12px 14px;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: var(--white);
    color: var(--text-dark);
    outline: none;
}

.search-form input:focus,
.search-form select:focus {
    border-color: var(--forest-green);
}

.search-form input[type="text"] {
    flex: 1;
    min-width: 220px;
}

.search-form button {
    background: var(--forest-green);
    color: var(--white);
    border: none;
    padding: 12px 22px;
    border-radius: 7px;
    cursor: pointer;
}

.search-form button:hover {
    background: var(--deep-green);
}

.search-form a {
    padding: 12px;
    color: var(--forest-green);
    text-decoration: none;
}

/* Reservations table */

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: var(--light-green);
    color: var(--forest-green);
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    text-align: left;
}

th, td {
    padding: 15px 13px;
    border-bottom: 1px solid var(--border);
}

td {
    font-size: 14px;
}

tbody tr:hover {
    background: #F8FAF8;
}

/* Action buttons */

td button {
    padding: 8px 12px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin: 3px;
    background: var(--forest-green);
    color: white;
}

td button:hover {
    background: var(--deep-green);
}

/* Logout */

.logout {
    color: white;
    text-decoration: none;
    background: rgba(255, 255, 255, 0.15);
    padding: 11px 18px;
    border-radius: 7px;
}

.logout:hover {
    background: rgba(255, 255, 255, 0.25);
}

/* Empty state */

.empty {
    text-align: center;
    padding: 35px;
    color: var(--text-muted);
}

/* Responsive layout */

@media (max-width: 900px) {
    body {
        padding: 18px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    body {
        padding: 12px;
    }

    header {
        padding: 20px;
        gap: 15px;
        align-items: flex-start;
    }

    header h2 {
        font-size: 19px;
    }

    .container {
        padding: 17px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .search-form {
        flex-direction: column;
    }

    .search-form input,
    .search-form select,
    .search-form button,
    .search-form a {
        width: 100%;
    }
}


/* SIDEBAR NAVIGATION */

body {
    padding-left: 270px;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 240px;
    height: 100vh;
    background: var(--deep-green);
    color: white;
    padding: 28px 18px;
    display: flex;
    flex-direction: column;
    z-index: 1000;
}

.sidebar-brand {
    padding: 0 10px 30px;
    border-bottom: 1px solid rgba(255,255,255,0.15);
}

.sidebar-brand h2 {
    font-size: 20px;
    letter-spacing: 1px;
    margin: 0 0 8px;
}

.sidebar-brand p {
    color: #B8CDBF;
    font-size: 12px;
    margin: 0;
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 30px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    color: #D5E4D9;
    text-decoration: none;
    border-radius: 7px;
    transition: 0.2s;
}

.nav-link span {
    font-size: 18px;
}

.nav-link:hover,
.nav-link.active {
    background: var(--forest-green);
    color: white;
}

.sidebar-footer {
    margin-top: auto;
    padding: 15px 10px 0;
    border-top: 1px solid rgba(255,255,255,0.15);
    font-size: 13px;
    color: #B8CDBF;
}

.sidebar-footer strong {
    display: block;
    color: white;
    margin-top: 5px;
}

.sidebar-logout {
    display: block;
    margin-top: 18px;
    padding: 11px;
    text-align: center;
    text-decoration: none;
    color: white;
    background: #A63D3D;
    border-radius: 6px;
}

.sidebar-logout:hover {
    background: #873030;
}

/* MOBILE NAVIGATION */

@media (max-width: 768px) {

    body {
        padding: 15px;
    }

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 18px;
        border-radius: 10px;
        margin-bottom: 20px;
    }

    .sidebar-brand {
        padding-bottom: 15px;
    }

    .sidebar-nav {
        flex-direction: row;
        flex-wrap: wrap;
        margin-top: 15px;
    }

    .nav-link {
        flex: 1;
        min-width: 130px;
    }

    .sidebar-footer {
        margin-top: 15px;
    }

}

.view-button {
    display: inline-block;
    padding: 8px 15px;
    background: #EAF1EC;
    color: #174B36;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    font-weight: bold;
    transition: 0.2s;
}

.view-button:hover {
    background: #174B36;
    color: #FFFFFF;
}


    </style>

</head>

<body>


<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>KLAN LEGACY</h2>
        <p>Restaurant Management</p>
    </div>

    <nav class="sidebar-nav">

        <a href="admin_dashboard.php" class="nav-link active">
            <span>▦</span>
            Dashboard
        </a>

        <a href="#reservations" class="nav-link">
            <span>▤</span>
            Reservations
        </a>

    </nav>

    <div class="sidebar-footer">

        <p>
            Logged in as:
            <strong>
                <?= htmlspecialchars($_SESSION["admin_username"]) ?>
            </strong>
        </p>

        <a href="admin_logout.php" class="sidebar-logout">
            Logout
        </a>

    </div>

</aside>


    <header>

        <div>
            <h2>Klan Legacy Admin</h2>
            <p>
                Welcome,
                <?= htmlspecialchars($_SESSION["admin_username"]) ?>
            </p>
        </div>

        <a href="admin_logout.php" class="logout">
            Logout
        </a>

    </header>

    <div class="container" id="reservations">


<div class="stats-grid">

    <div class="stat-card">
        <h3>Total Reservations</h3>
        <p><?= (int)$stats["total"] ?></p>
    </div>

    <div class="stat-card">
        <h3>Pending</h3>
        <p><?= (int)$stats["pending"] ?></p>
    </div>

    <div class="stat-card">
        <h3>Confirmed</h3>
        <p><?= (int)$stats["confirmed"] ?></p>
    </div>

    <div class="stat-card">
        <h3>Cancelled</h3>
        <p><?= (int)$stats["cancelled"] ?></p>
    </div>

</div>


        <h2>Customer Reservations</h2>



<form method="GET" action="admin_dashboard.php" class="search-form">

    <input
        type="text"
        name="search"
        placeholder="Search by customer name or phone..."
        value="<?= htmlspecialchars($search) ?>"
    >

    <select name="status">
        <option value="">All Statuses</option>

        <option value="Pending"
            <?= $statusFilter === "Pending" ? "selected" : "" ?>>
            Pending
        </option>

        <option value="Confirmed"
            <?= $statusFilter === "Confirmed" ? "selected" : "" ?>>
            Confirmed
        </option>

        <option value="Cancelled"
            <?= $statusFilter === "Cancelled" ? "selected" : "" ?>>
            Cancelled
        </option>
    </select>

    <input
        type="date"
        name="date"
        value="<?= htmlspecialchars($dateFilter) ?>"
    >

    <button type="submit">Filter</button>

    <a href="admin_dashboard.php">Clear Filters</a>

</form>



        <p>
            Total Reservations:
            <strong><?= count($reservations) ?></strong>
        </p>

        <?php if (count($reservations) > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Guests</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($reservations as $reservation): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars((string)$reservation["id"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($reservation["customer_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($reservation["phone"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($reservation["reservation_date"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($reservation["reservation_time"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars((string)$reservation["guests"]) ?>
                            </td>

                            <td>

    <?= htmlspecialchars($reservation["status"]) ?>

    <?php if ($reservation["status"] === "Pending"): ?>

        <form action="update_reservations.php" method="POST"
              style="display:inline;">

              <input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
>

            <input
                type="hidden"
                name="reservation_id"
                value="<?= (int)$reservation["id"] ?>"
            >

            <input
                type="hidden"
                name="status"
                value="Confirmed"
            >

            <button type="submit">
                Confirm
            </button>

        </form>

        <form action="update_reservations.php" method="POST"
              style="display:inline;">

              <input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
>

            <input
                type="hidden"
                name="reservation_id"
                value="<?= (int)$reservation["id"] ?>"
            >

            <input
                type="hidden"
                name="status"
                value="Cancelled"
            >

            <button type="submit">
                Cancel
            </button>

        </form>

    <?php endif; ?>

</td>

<td>
    <a href="reservation_details.php?id=<?= (int)$reservation['id'] ?>"
       class="view-button">
        View
    </a>
</td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p class="empty">
                No reservations have been received yet.
            </p>

        <?php endif; ?>

    </div>

</body>
</html>
