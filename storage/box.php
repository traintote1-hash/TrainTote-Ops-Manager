<?php
session_start();
require_once '../config/database.php';
require_once __DIR__ . '/lib.php';
$railroad = ttStorageOwner($pdo);
try { $id = ttStorageChoice($pdo, (int)$railroad['id'], $_GET['id'] ?? ''); }
catch (RuntimeException $e) { $id = null; }
if ($id === null) { http_response_code(404); exit('Box not found.'); }
$stmt = $pdo->prepare('SELECT box_label FROM traintote_boxes WHERE id = ? AND railroad_id = ?');
$stmt->execute([$id, $railroad['id']]);
$label = $stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT id, reporting_marks, road_number, road_name, equipment_type FROM equipment WHERE railroad_id = ? AND traintote_box_id = ? ORDER BY reporting_marks, road_number');
$stmt->execute([$railroad['id'], $id]);
$equipment = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header.php'; ?>
<title>Box <?= ttStorageEscape($label) ?></title>
</head><body><?php include '../includes/navbar.php'; ?>
<main class="container my-4">
<h1>Box <?= ttStorageEscape($label) ?></h1>
<p><?= count($equipment) ?> equipment item(s) assigned to this box.</p>
<p><a class="btn btn-outline-secondary" href="index.php">All Boxes</a> <a class="btn btn-outline-secondary" href="labels.php?id=<?= (int)$id ?>">Print Label</a> <a class="btn btn-outline-primary" href="../equipment/add.php">Add Equipment</a></p>
<?php if (!$equipment): ?><p>No equipment is assigned to this box yet. Choose this box when adding or editing equipment.</p><?php else: ?>
<div class="list-group">
<?php foreach ($equipment as $item): ?>
<a class="list-group-item list-group-item-action" href="../equipment/view.php?id=<?= (int)$item['id'] ?>">
<strong><?= ttStorageEscape(trim(($item['reporting_marks'] ?? '') . ' ' . ($item['road_number'] ?? ''))) ?></strong>
<span> — <?= ttStorageEscape($item['road_name'] ?? '') ?> <?= ttStorageEscape($item['equipment_type'] ?? '') ?></span>
</a>
<?php endforeach; ?>
</div><?php endif; ?>
</main><?php include '../includes/footer.php'; ?></body></html>
