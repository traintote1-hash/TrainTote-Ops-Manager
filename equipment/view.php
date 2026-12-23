<?php

session_start();

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_GET['id'])) {
    die('Equipment ID missing.');
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT

        e.*,

        i.industry_name AS current_location

    FROM equipment e

    LEFT JOIN industries i
        ON e.current_industry_id = i.id

    JOIN railroads r
        ON e.railroad_id = r.id

    WHERE e.id = :id
    AND r.user_id = :user_id

    LIMIT 1
");

$stmt->execute([

    'id' => $id,

    'user_id' => $_SESSION['user_id']

]);

$equipment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$equipment) {
    die('Equipment not found.');
}

$storageBox = null;
if (!empty($equipment['traintote_box_id'])) {
    $boxStmt = $pdo->prepare('SELECT id, box_label FROM traintote_boxes WHERE id = ? AND railroad_id = ?');
    $boxStmt->execute([$equipment['traintote_box_id'], $equipment['railroad_id']]);
    $storageBox = $boxStmt->fetch(PDO::FETCH_ASSOC);
}

$previousEquipmentId = null;
$nextEquipmentId = null;

require_once __DIR__ . '/list_context.php';
$listContext = tt_equipment_list_context();
$listContextSuffix = htmlspecialchars(tt_equipment_context_suffix($listContext), ENT_QUOTES, 'UTF-8');
$listUrl = htmlspecialchars(tt_equipment_list_url($listContext), ENT_QUOTES, 'UTF-8');
$equipmentIds = tt_equipment_navigation_ids($pdo, (int)$equipment['railroad_id'], $listContext);
$currentEquipmentIndex = array_search($equipment['id'], $equipmentIds);

if ($currentEquipmentIndex !== false) {
    if ($currentEquipmentIndex > 0) {
        $previousEquipmentId = $equipmentIds[$currentEquipmentIndex - 1];
    }

    if ($currentEquipmentIndex < count($equipmentIds) - 1) {
        $nextEquipmentId = $equipmentIds[$currentEquipmentIndex + 1];
    }
}

?>

<?php include '../includes/header.php'; ?>

<title>Equipment Details</title>
<link rel="stylesheet" href="../assets/css/equipment_view.css">

</head>

<body>

<?php include '../includes/navbar.php'; ?>

<div class="container mt-5">

<h1>

<?php

echo htmlspecialchars(
    $equipment['reporting_marks']
    . ' '
    . $equipment['road_number']
);

?>

</h1>

<div class="card">

<div class="card-body">

<?php if (!empty($equipment['photo_filename'])): ?>

<div class="mb-4 text-center">

<a
href="../uploads/<?php echo htmlspecialchars($equipment['photo_filename']); ?>?v=<?php echo filemtime(dirname(__DIR__) . '/uploads/' . $equipment['photo_filename']); ?>"
target="_blank">

<img
src="../uploads/<?php echo htmlspecialchars($equipment['photo_filename']); ?>?v=<?php echo filemtime(dirname(__DIR__) . '/uploads/' . $equipment['photo_filename']); ?>"
class="img-fluid rounded border"
style="max-height:300px;"
title="Click for full size">

</a>

</div>

<?php else: ?>

<div class="alert alert-secondary text-center">

No Photo Uploaded

</div>

<?php endif; ?>

<hr>
<p>

<strong>Road Name:</strong>

<?php echo htmlspecialchars($equipment['road_name']); ?>

</p>

<p>

<strong>Equipment Class:</strong>

<?php echo htmlspecialchars($equipment['equipment_class']); ?>

</p>

<p>

<strong>Equipment Type:</strong>

<?php echo htmlspecialchars($equipment['equipment_type']); ?>

</p>

<p>

<strong>Prototype:</strong>

<?php echo htmlspecialchars($equipment['prototype']); ?>

</p>

<p>

<strong>Service:</strong>

<?php echo htmlspecialchars($equipment['service']); ?>

</p>

<p>

<strong>Operations Service:</strong>

<?php echo htmlspecialchars($equipment['operations_service'] ?? ''); ?>

</p>

<p>

<strong>Manufacturer:</strong>

<?php echo htmlspecialchars($equipment['manufacturer']); ?>

</p>

<p>

<strong>Color:</strong>

<?php echo htmlspecialchars($equipment['color']); ?>

</p>

<p>

<strong>Length:</strong>

<?php echo htmlspecialchars($equipment['length_ft']); ?>'

</p>

<p>

<strong>Scale:</strong>

<?php echo htmlspecialchars($equipment['scale']); ?>

</p>

<?php if ($equipment['equipment_class'] === 'Locomotive' && (!empty($equipment['dcc_address']) || !empty($equipment['dcc_decoder']))): ?>
<hr>
<p><strong>DCC Address:</strong> <?php echo htmlspecialchars($equipment['dcc_address'] ?: 'Not set'); ?></p>
<p><strong>DCC Decoder:</strong> <?php echo htmlspecialchars($equipment['dcc_decoder'] ?: 'Not set'); ?></p>
<?php endif; ?>

<p>

<strong>Load Status:</strong>

<?php echo htmlspecialchars($equipment['load_status']); ?>

</p>

<hr>

<div class="card border-primary bg-light mb-3">

<div class="card-header">

📍 <strong>Current Location</strong>

</div>

<div class="card-body">

<div class="row">

<div class="col-md-6">

<strong>Industry</strong>

<br>

<?php

echo htmlspecialchars(
    $equipment['current_location']
    ?: 'Not Assigned'
);

?>

</div>

<div class="col-md-6">

<strong>Track</strong>

<br>

<?php

echo !empty($equipment['current_track'])
    ? htmlspecialchars($equipment['current_track'])
    : 'Not Assigned';

?>

</div>

</div>

</div>

</div>

<p>

<strong>TrainTote Box:</strong>
<?php if ($storageBox): ?>
<a href="../storage/box.php?id=<?= (int)$storageBox['id'] ?>"><?= htmlspecialchars($storageBox['box_label'], ENT_QUOTES, 'UTF-8') ?></a>
<?php else: ?>Not assigned<?php endif; ?>
</p>
<p>
<strong>Notes:</strong>

<br>

<?php echo nl2br(htmlspecialchars($equipment['notes'])); ?>

</p>
</div>

</div>

<nav class="equipment-actions mt-3 mb-5" aria-label="Equipment actions">
<div class="equipment-actions-navigation" role="group" aria-label="Browse equipment">

<?php if ($previousEquipmentId): ?>

<a
href="view.php?id=<?php echo (int)$previousEquipmentId; ?><?php echo $listContextSuffix; ?>"
class="btn equipment-action">

Previous Equipment

</a>

<?php else: ?>

<span class="btn equipment-action disabled" aria-disabled="true">

Previous Equipment

</span>

<?php endif; ?>

<?php if ($nextEquipmentId): ?>

<a
href="view.php?id=<?php echo (int)$nextEquipmentId; ?><?php echo $listContextSuffix; ?>"
class="btn equipment-action">

Next Equipment

</a>

<?php else: ?>

<span class="btn equipment-action disabled" aria-disabled="true">

Next Equipment

</span>

<?php endif; ?>


</div>
<div class="equipment-actions-tools" role="group" aria-label="Manage equipment">
<a
href="edit.php?id=<?php echo $equipment['id']; ?><?php echo $listContextSuffix; ?>"
class="btn equipment-action equipment-action-primary">

Edit Equipment

</a>

<a
href="upload_photo.php?id=<?php echo $equipment['id']; ?>"
class="btn equipment-action">

Upload Photo

</a>

<?php if (!empty($equipment['photo_filename'])): ?>

<a
href="../photo_editor/edit.php?type=equipment&id=<?php echo $equipment['id']; ?>"
class="btn equipment-action">

Edit Photo

</a>

<a
href="car_card_v3.php?id=<?php echo $equipment['id']; ?>"
class="btn equipment-action">

Print Car Card

</a>

<?php endif; ?>

<a
href="add_select.php"
class="btn equipment-action">

Add Another

</a>

<a
href="delete.php?id=<?php echo $equipment['id']; ?>"
class="btn equipment-action equipment-action-danger">

Delete Equipment

</a>

<a
href="<?php echo $listUrl; ?>"
class="btn equipment-action">

Back to List

</a>
</div>
</nav>

</div>

<?php include '../includes/footer.php'; ?>
