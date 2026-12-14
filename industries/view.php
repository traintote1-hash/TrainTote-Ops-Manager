<?php

session_start();

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

if (!isset($_GET['id'])) {
    die('Industry ID missing.');
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT i.*
    FROM industries i
    JOIN railroads r
        ON i.railroad_id = r.id
    WHERE i.id = :id
    AND r.user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    'id' => $id,
    'user_id' => $_SESSION['user_id']
]);

$industry = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$industry) {
    die('Industry not found.');
}

$industryActive = !array_key_exists('active', $industry) || $industry['active'] === null
    ? 1
    : ((int)$industry['active'] === 1 ? 1 : 0);

$previousIndustryId = null;
$nextIndustryId = null;

$stmt = $pdo->prepare("
    SELECT id
    FROM industries
    WHERE railroad_id = :railroad_id
    ORDER BY industry_name ASC, id ASC
");

$stmt->execute([
    'railroad_id' => $industry['railroad_id']
]);

$industryIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
$currentIndustryIndex = array_search($industry['id'], $industryIds);

if ($currentIndustryIndex !== false) {
    if ($currentIndustryIndex > 0) {
        $previousIndustryId = $industryIds[$currentIndustryIndex - 1];
    }

    if ($currentIndustryIndex < count($industryIds) - 1) {
        $nextIndustryId = $industryIds[$currentIndustryIndex + 1];
    }
}

function formatIndustryServiceList($value): string
{
    $parts = preg_split('/[\r\n,]+/', (string)$value);
    $services = [];

    foreach ($parts as $part) {
        $service = trim($part);

        if ($service === '') {
            continue;
        }

        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $service)));

        if (in_array($normalized, ['all', 'all / any service', 'any', '*'], true)) {
            $service = 'All / Any Service';
            $normalized = 'all';
        }

        if (!isset($services[$normalized])) {
            $services[$normalized] = $service;
        }
    }

    return implode(', ', array_values($services));
}
?>

<?php include '../includes/header.php'; ?>

<link rel="stylesheet" href="../assets/css/equipment_view.css">

<title>Industry Details</title>

</head>

<body>

<?php include '../includes/navbar.php'; ?>

<div class="container mt-5">

<h1>Industry Details</h1>

<div class="card">

<div class="card-body">

<?php if (!empty($industry['photo_filename'])): ?>

<div class="mb-4">

<img
src="../uploads/<?php echo htmlspecialchars($industry['photo_filename']); ?>?v=<?php echo filemtime(dirname(__DIR__) . '/uploads/' . $industry['photo_filename']); ?>"
class="img-fluid rounded border"
style="max-height:250px; max-width:400px;">

</div>

<?php else: ?>

<div class="alert alert-secondary text-center">

No Photo Uploaded

</div>

<?php endif; ?>

<h3>

<?php echo htmlspecialchars($industry['industry_name']); ?>

</h3>

<hr>

<p>
<strong>Industry Type:</strong>
<?php echo htmlspecialchars($industry['industry_type']); ?>
</p>

<p>
<strong>Location:</strong>
<?php echo htmlspecialchars($industry['location']); ?>
</p>

<p>
<strong>Industry Status:</strong>
<?php if ($industryActive === 1): ?>
<span class="badge bg-success">Active</span>
<?php else: ?>
<span class="badge bg-secondary">Inactive</span>
<?php endif; ?>
</p>

<p>
<strong>Track Capacity:</strong>
<?php echo htmlspecialchars($industry['track_capacity']); ?> Cars
</p>

<p>
<strong>Unloads Inbound Cars Carrying:</strong><br>
<?php echo htmlspecialchars(formatIndustryServiceList($industry['receives_services'] ?? '') ?: '-'); ?>
</p>

<p>
<strong>Loads Outbound Cars With:</strong><br>
<?php echo htmlspecialchars(formatIndustryServiceList($industry['ships_services'] ?? '') ?: '-'); ?>
</p>

<p>
<strong>Notes:</strong><br>
<?php echo nl2br(htmlspecialchars($industry['notes'])); ?>
</p>

</div>

</div>

<nav class="equipment-actions mt-3 mb-5" aria-label="Industry actions">
<div class="equipment-actions-navigation" role="group" aria-label="Browse industries">
<?php if ($previousIndustryId): ?>

<a
href="view.php?id=<?php echo (int)$previousIndustryId; ?>"
class="btn equipment-action">
Previous Industry

</a>

<?php else: ?>

<span class="btn equipment-action disabled" aria-disabled="true">
Previous Industry

</span>

<?php endif; ?>

<?php if ($nextIndustryId): ?>

<a
href="view.php?id=<?php echo (int)$nextIndustryId; ?>"
class="btn equipment-action">
Next Industry

</a>

<?php else: ?>

<span class="btn equipment-action disabled" aria-disabled="true">
Next Industry

</span>

<?php endif; ?>


</div>
<div class="equipment-actions-tools" role="group" aria-label="Manage industry">
<a
href="edit.php?id=<?php echo $industry['id']; ?>"
class="btn equipment-action equipment-action-primary">

Edit Industry

</a>

<a
href="upload_photo.php?id=<?php echo $industry['id']; ?>"
class="btn equipment-action">

Upload Photo

</a>

<?php if (!empty($industry['photo_filename'])): ?>

<a
href="../photo_editor/edit.php?type=industry&id=<?php echo $industry['id']; ?>"
class="btn equipment-action">

Edit Photo

</a>

<?php endif; ?>

<a
href="add.php"
class="btn equipment-action">

Add Another

</a>

<a
href="delete.php?id=<?php echo $industry['id']; ?>"
class="btn equipment-action equipment-action-danger">

Delete Industry

</a>

<a
href="list.php"
class="btn equipment-action">

Back to List

</a>

</div>
</nav>

</div>

<?php include '../includes/footer.php'; ?>

