<?php
// Storage boxes are separate from the operating location of equipment.
function ttStorageEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function ttStorageBoxes(PDO $pdo, int $railroadId): array {
    $stmt = $pdo->prepare('SELECT id, box_label FROM traintote_boxes WHERE railroad_id = ? ORDER BY box_label');
    $stmt->execute([$railroadId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ttStorageChoice(PDO $pdo, int $railroadId, $value): ?int {
    if ($value === '' || $value === null) return null;
    if (!is_string($value) && !is_int($value)) throw new RuntimeException('Please select a valid TrainTote box.');
    if (!ctype_digit((string)$value) || (int)$value < 1) throw new RuntimeException('Please select a valid TrainTote box.');
    $stmt = $pdo->prepare('SELECT id FROM traintote_boxes WHERE id = ? AND railroad_id = ?');
    $stmt->execute([(int)$value, $railroadId]);
    if (!$stmt->fetchColumn()) throw new RuntimeException('The selected TrainTote box was not found.');
    return (int)$value;
}

function ttStorageOwner(PDO $pdo): array {
    if (empty($_SESSION['user_id'])) {
        $target = $_SERVER['REQUEST_URI'] ?? '/storage/index.php';
        if (!is_string($target) || strncmp($target, '/storage/', 9) !== 0 || strpos($target, "\r") !== false || strpos($target, "\n") !== false) $target = '/storage/index.php';
        header('Location: /login.php?redirect=' . rawurlencode($target));
        exit;
    }
    $stmt = $pdo->prepare('SELECT id FROM railroads WHERE user_id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $railroad = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$railroad) { http_response_code(404); exit('No railroad found.'); }
    return $railroad;
}

function ttStorageToken(): string {
    if (empty($_SESSION['storage_csrf'])) $_SESSION['storage_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['storage_csrf'];
}

function ttStorageBoxUrl(int $id): string {
    return 'https://ops.traintote.com/storage/box.php?id=' . $id;
}
