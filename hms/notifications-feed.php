<?php
/**
 * The alert bell's data source.
 *
 * Every signed-in staff screen polls this a few times a minute for anything
 * addressed to their role. Alerts are written by hms_notify(), which addresses
 * them either to a whole role (user_id NULL - "any laboratory technician") or
 * to one person (user_id set - "this doctor's result is ready").
 *
 * Reads are scoped to the SESSION's role, never to anything the caller sends,
 * so one role can never poll another's alerts by changing a parameter.
 */

session_start();
include 'include/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$role   = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
$userId = isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0;

if ($role === '' || $userId <= 0) {
    http_response_code(401);
    echo json_encode(array('error' => 'not signed in'));
    exit;
}

if (!hms_table_exists($con, 'notifications')) {
    echo json_encode(array('count' => 0, 'items' => array()));
    exit;
}

/* Addressed to my role generally, or to me specifically. */
$scope  = 'n.user_type = ? AND (n.user_id IS NULL OR n.user_id = ?)';
$types  = 'si';
$params = array($role, $userId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* A read is a state change, so it carries the same CSRF token as any form. */
    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        echo json_encode(array('error' => 'bad token'));
        exit;
    }

    $action = isset($_POST['action']) ? (string) $_POST['action'] : '';

    if ($action === 'read_all') {
        hms_execute(
            $con,
            'UPDATE notifications n SET n.is_read = 1, n.read_at = NOW() WHERE n.is_read = 0 AND ' . $scope,
            $types,
            $params
        );
    } elseif ($action === 'read_one') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id > 0) {
            hms_execute(
                $con,
                'UPDATE notifications n SET n.is_read = 1, n.read_at = NOW() WHERE n.id = ? AND ' . $scope,
                'i' . $types,
                array_merge(array($id), $params)
            );
        }
    }
}

$rows = hms_fetch_all(
    $con,
    'SELECT n.id, n.title, n.message, n.created_at
     FROM notifications n
     WHERE n.is_read = 0 AND ' . $scope . '
     ORDER BY n.created_at DESC, n.id DESC
     LIMIT 15',
    $types,
    $params
);

$items = array();
foreach ($rows as $row) {
    $items[] = array(
        'id'      => (int) $row['id'],
        'title'   => (string) $row['title'],
        'message' => (string) $row['message'],
        'ago'     => hms_time_ago($row['created_at'])
    );
}

echo json_encode(array(
    'count' => (int) hms_scalar($con, 'SELECT COUNT(*) FROM notifications n WHERE n.is_read = 0 AND ' . $scope, $types, $params),
    'items' => $items
));
