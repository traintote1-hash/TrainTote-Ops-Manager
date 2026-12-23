<?php
require_once __DIR__ . '/../storage/lib.php';
function storageAssert($condition, $message) {
    if (!$condition) { fwrite(STDERR, $message . PHP_EOL); exit(1); }
}
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('CREATE TABLE traintote_boxes (id INTEGER PRIMARY KEY, railroad_id INTEGER NOT NULL, box_label TEXT NOT NULL)');
$pdo->exec("INSERT INTO traintote_boxes VALUES (1, 10, 'A-1'), (2, 20, 'A-1')");
storageAssert(ttStorageChoice($pdo, 10, '') === null, 'Empty choice should unassign.');
storageAssert(ttStorageChoice($pdo, 10, '1') === 1, 'Owned box should be selectable.');
foreach (['2', '1.0', '0', ['1']] as $badChoice) {
    $rejected = false;
    try { ttStorageChoice($pdo, 10, $badChoice); } catch (RuntimeException $e) { $rejected = true; }
    storageAssert($rejected, 'Other owners and invalid box identifiers must be rejected.');
}
$boxes = ttStorageBoxes($pdo, 10);
storageAssert(count($boxes) === 1 && (int)$boxes[0]['id'] === 1, 'Box lists must be owner scoped.');
storageAssert(ttStorageBoxUrl(1) === 'https://ops.traintote.com/storage/box.php?id=1', 'QR URL must be stable.');
storageAssert(ttStorageEscape('<script>') === '&lt;script&gt;', 'Labels must be escaped.');
echo "Storage box checks passed.\n";
