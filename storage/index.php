<?php
session_start();
require_once '../config/database.php';
require_once __DIR__ . '/lib.php';
$railroad = ttStorageOwner($pdo);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !is_string($_POST['csrf']) || !hash_equals(ttStorageToken(), $_POST['csrf'])) {
        http_response_code(403);
        exit('Your session expired. Please refresh and try again.');
    }
    $label = trim(is_string($_POST['box_label'] ?? null) ? $_POST['box_label'] : '');
    $action = $_POST['action'] ?? '';
    if ($label === '' || strlen($label) > 80) {
        $error = 'Enter a box number or name of up to 80 characters.';
    } elseif ($action !== 'create' && $action !== 'rename') {
        $error = 'Invalid action.';
    } else {
        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO traintote_boxes (railroad_id, box_label) VALUES (?, ?)');
                $stmt->execute([$railroad['id'], $label]);
            } else {
                $id = ttStorageChoice($pdo, (int)$railroad['id'], $_POST['id'] ?? '');
                if ($id === null) throw new RuntimeException('Box not found.');
                $stmt = $pdo->prepare('UPDATE traintote_boxes SET box_label = ? WHERE id = ? AND railroad_id = ?');
                $stmt->execute([$label, $id, $railroad['id']]);
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $error = 'That box number or name is already in use.';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}
$stmt = $pdo->prepare('SELECT b.id, b.box_label, COUNT(e.id) AS equipment_count FROM traintote_boxes b LEFT JOIN equipment e ON e.traintote_box_id = b.id AND e.railroad_id = b.railroad_id WHERE b.railroad_id = ? GROUP BY b.id, b.box_label ORDER BY b.box_label');
$stmt->execute([$railroad['id']]);
$boxes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header.php'; ?>
<title>TrainTote Boxes</title>
</head><body>
<?php include '../includes/navbar.php'; ?>
<main class="container my-4">
<h1>TrainTote Boxes</h1>
<p>Create a box using a number, letter, or combination. Assign equipment to it on the equipment add or edit page. Box assignments are separate from operating locations.</p>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= ttStorageEscape($error) ?></div><?php endif; ?>
<form method="post" class="d-flex flex-wrap gap-2 mb-4">
<input type="hidden" name="csrf" value="<?= ttStorageEscape(ttStorageToken()) ?>">
<input type="hidden" name="action" value="create">
<label for="new-box" class="visually-hidden">Box number or name</label>
<input class="form-control" style="max-width:20rem" id="new-box" name="box_label" maxlength="80" placeholder="Box number or name" required>
<button class="btn btn-primary" type="submit">Add Box</button>
<?php if ($boxes): ?><a class="btn btn-outline-secondary" href="labels.php">Print All Labels</a><?php endif; ?>
</form>
<?php if (!$boxes): ?><p>No boxes yet.</p><?php endif; ?>
<div class="row g-3">
<?php foreach ($boxes as $box): ?>
<div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body">
<h2 class="h5">Box <?= ttStorageEscape($box['box_label']) ?></h2>
<p><?= (int)$box['equipment_count'] ?> equipment item(s)</p>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-primary" href="box.php?id=<?= (int)$box['id'] ?>">View Contents</a><a class="btn btn-outline-secondary" href="labels.php?id=<?= (int)$box['id'] ?>">Print Label</a></div>
<form method="post" class="d-flex gap-2">
<input type="hidden" name="csrf" value="<?= ttStorageEscape(ttStorageToken()) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= (int)$box['id'] ?>">
<label class="visually-hidden" for="box-<?= (int)$box['id'] ?>">Box number or name</label>
<input class="form-control" id="box-<?= (int)$box['id'] ?>" name="box_label" value="<?= ttStorageEscape($box['box_label']) ?>" maxlength="80" required>
<button class="btn btn-outline-secondary" type="submit">Rename</button>
</form></div></div></div>
<?php endforeach; ?>
</div></main>
<?php include '../includes/footer.php'; ?>
</body></html>
