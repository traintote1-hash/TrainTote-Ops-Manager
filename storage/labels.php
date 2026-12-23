<?php
session_start();
require_once '../config/database.php';
require_once __DIR__ . '/lib.php';
$railroad = ttStorageOwner($pdo);
if (isset($_GET['id'])) {
    try { $id = ttStorageChoice($pdo, (int)$railroad['id'], $_GET['id']); }
    catch (RuntimeException $e) { $id = null; }
    if ($id === null) { http_response_code(404); exit('Box not found.'); }
    $stmt = $pdo->prepare('SELECT id, box_label FROM traintote_boxes WHERE id = ? AND railroad_id = ?');
    $stmt->execute([$id, $railroad['id']]);
    $boxes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $boxes = ttStorageBoxes($pdo, (int)$railroad['id']);
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Print TrainTote Box Labels</title>
<style>
body { font-family: sans-serif; margin: 1rem; color: #111; background: white; }
.labels { display: flex; flex-wrap: wrap; gap: 0.3in; }
.label { border: 1px solid #777; padding: 0.15in; text-align: center; width: 2.15in; break-inside: avoid; }
.qr { width: 192px; height: 192px; margin: .1in auto; background: white; padding: 12px; box-sizing: content-box; }
.qr img, .qr canvas { display: block; width: 192px; height: 192px; }
@media print { .controls { display: none; } body { margin: 0; } }
</style></head><body>
<div class="controls"><p>Print these labels and attach them to your boxes. Scanning opens the box after you sign in.</p><p><button type="button" onclick="window.print()">Print Labels</button> <a href="index.php">Back to Boxes</a></p></div>
<div class="labels">
<?php foreach ($boxes as $box): ?><div class="label"><strong>TrainTote Box <?= ttStorageEscape($box['box_label']) ?></strong><div class="qr" data-url="<?= ttStorageEscape(ttStorageBoxUrl((int)$box['id'])) ?>"></div></div><?php endforeach; ?>
</div>
<script src="../assets/vendor/qrcode.min.js"></script>
<script>document.querySelectorAll('.qr').forEach(function (element) { new QRCode(element, { text: element.dataset.url, width: 192, height: 192, correctLevel: QRCode.CorrectLevel.M }); });</script>
</body></html>
