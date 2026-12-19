<?php require __DIR__ . '/../includes/site.php';
require __DIR__ . '/../db.php';
header('Content-Type: application/json');
$me = $_SESSION['staff'] ?? null;
if (!$me) {
    http_response_code(403);
    exit('{}');
}
function n($pdo, $sql, $p = [])
{
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return (int)$s->fetchColumn();
}
echo json_encode([
    'placed' => n($pdo, "SELECT COUNT(*) FROM orders WHERE status='Placed'"),
    'confirmed' => n($pdo, "SELECT COUNT(*) FROM orders WHERE status='Confirmed'"),
    'mine' => n($pdo, "SELECT COUNT(*) FROM orders WHERE status='Out for delivery' AND rider_id=?", [$me['id']])
]);
