<?php
session_start();
require_once '../config/database.php';
require_once 'lib.php';
require_once 'consist_service.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
$railroad = ttOperationsRailroad($pdo, (int)$_SESSION['user_id']);
$railroadId = (int)$railroad['id'];
ttOperationsRequireRailroadOwner($pdo, $railroadId, (int)$_SESSION['user_id']);
$error = '';
$editId = max(0,(int)($_GET['id'] ?? $_POST['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        ttOperationsRequireCsrf();
        $action = (string)($_POST['action'] ?? '');
        if (!in_array($action,['save','delete'],true)) throw new RuntimeException('Invalid action.');
        $pdo->beginTransaction();
        ttLockConsistRailroad($pdo,$railroadId);
        $oldIds = [];
        if ($editId) {
            $stmt=$pdo->prepare('SELECT id FROM locomotive_consists WHERE id=? AND railroad_id=? FOR UPDATE');
            $stmt->execute([$editId,$railroadId]);
            if (!$stmt->fetchColumn()) throw new RuntimeException('Consist not found.');
            $stmt=$pdo->prepare('SELECT equipment_id FROM locomotive_consist_members WHERE consist_id=? FOR UPDATE');
            $stmt->execute([$editId]); $oldIds=array_map('intval',$stmt->fetchAll(PDO::FETCH_COLUMN));
        } elseif ($action==='delete') throw new RuntimeException('Consist not found.');

        $selected=[];
        if ($action==='save') {
            $name=trim((string)($_POST['name'] ?? ''));
            if ($name==='' || strlen($name)>120) throw new RuntimeException('Enter a consist name of up to 120 characters.');
            $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['members'] ?? [])),static fn($id)=>$id>0)));
            $selected=ttNormalizeConsistMembers($ids,(array)($_POST['order'] ?? []),(array)($_POST['direction'] ?? []));
            $validate=$pdo->prepare("SELECT id FROM equipment WHERE id=? AND railroad_id=? AND active=1 AND equipment_class='Locomotive' FOR UPDATE");
            $membership=$pdo->prepare('SELECT consist_id FROM locomotive_consist_members WHERE equipment_id=? FOR UPDATE');
            foreach($ids as $id) {
                $validate->execute([$id,$railroadId]); if(!$validate->fetchColumn()) throw new RuntimeException('Every member must be an active locomotive on your railroad.');
                $membership->execute([$id]); $existing=$membership->fetchColumn();
                if($existing && (int)$existing!==$editId) throw new RuntimeException('A locomotive is already in another permanent consist.');
            }
        }
        $affected=array_values(array_unique(array_merge($oldIds,array_column($selected,'id'))));
        if($affected) {
            $marks=implode(',',array_fill(0,count($affected),'?'));
            $stmt=$pdo->prepare("SELECT al.equipment_id FROM operation_assignment_locomotives al JOIN operation_assignments a ON a.id=al.assignment_id WHERE a.railroad_id=? AND a.status IN('draft','ready','waiting','in_progress','needs_review') AND al.equipment_id IN ($marks) LIMIT 1 FOR UPDATE");
            $stmt->execute(array_merge([$railroadId],$affected));
            if($stmt->fetchColumn()) throw new RuntimeException('Finish or release active assignments using these locomotives before changing this consist.');
        }
        if ($action==='delete') {
            $pdo->prepare('DELETE FROM locomotive_consists WHERE id=? AND railroad_id=?')->execute([$editId,$railroadId]);
        } else {
            if ($editId) {
                $pdo->prepare('UPDATE locomotive_consists SET name=? WHERE id=? AND railroad_id=?')->execute([$name,$editId,$railroadId]);
                $pdo->prepare('DELETE FROM locomotive_consist_members WHERE consist_id=?')->execute([$editId]);
            } else {
                $pdo->prepare('INSERT INTO locomotive_consists(railroad_id,name) VALUES(?,?)')->execute([$railroadId,$name]);
                $editId=(int)$pdo->lastInsertId();
            }
            $insert=$pdo->prepare('INSERT INTO locomotive_consist_members(consist_id,equipment_id,position,direction) VALUES(?,?,?,?)');
            foreach($selected as $i=>$member) $insert->execute([$editId,$member['id'],$i+1,$member['direction']]);
        }
        $pdo->commit(); header('Location: consists.php'); exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error=$e instanceof PDOException ? 'Unable to save. Check that the name and locomotives are not already in use.' : $e->getMessage();
    }
}
$consists=ttConsistsForRailroad($pdo,$railroadId);
$editing=null; foreach($consists as $group) if((int)$group['id']===$editId) $editing=$group;
if($editId && !$editing && !$error){http_response_code(404);die('Consist not found.');}
$selectedMap=[]; if($editing) foreach($editing['members'] as $member) $selectedMap[(int)$member['equipment_id']]=$member;
$stmt=$pdo->prepare("SELECT e.id,e.reporting_marks,e.road_number,e.road_name,e.active,m.consist_id FROM equipment e LEFT JOIN locomotive_consist_members m ON m.equipment_id=e.id WHERE e.railroad_id=? AND e.equipment_class='Locomotive' ORDER BY e.reporting_marks,e.road_number,e.id");
$stmt->execute([$railroadId]); $locomotives=$stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header.php'; ?><title>Permanent Consists</title><link rel="stylesheet" href="../assets/css/operations.css"></head><body>
<?php include '../includes/navbar.php'; ?><div class="tt-operations-shell"><?php include '../assets/components/sidebar.php'; ?><section class="tt-ops-page">
<p class="tt-eyebrow">Operations</p><h1>Permanent Consists</h1>
<p>Group locomotives that always operate together. Directions describe how each unit faces relative to the lead unit; this does not program your DCC system.</p>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?=ttHtml($error)?></div><?php endif; ?>
<?php if($consists): ?><div class="row g-3 mb-4"><?php foreach($consists as $group): ?><div class="col-md-6"><article class="card h-100"><div class="card-body"><h2 class="h5"><?=ttHtml($group['name'])?></h2><ol><?php foreach($group['members'] as $member): ?><li><?=ttHtml(trim((string)$member['reporting_marks'].' '.(string)$member['road_number'].' '.(string)$member['road_name']) ?: 'Unavailable locomotive #'.(int)$member['equipment_id'])?> — <?=ttHtml(ucfirst($member['direction']))?><?= (int)$member['active']===1?'':' (inactive)' ?></li><?php endforeach; ?></ol><a class="btn btn-outline-primary" href="consists.php?id=<?=(int)$group['id']?>">Edit</a> <form method="post" class="d-inline" onsubmit="return confirm('Delete this permanent consist? The locomotives will remain in your roster.')"><input type="hidden" name="csrf_token" value="<?=ttHtml(ttOperationsCsrfToken())?>"><input type="hidden" name="id" value="<?=(int)$group['id']?>"><button class="btn btn-outline-danger" name="action" value="delete">Delete</button></form></div></article></div><?php endforeach; ?></div><?php else: ?><p class="text-muted">No permanent consists yet.</p><?php endif; ?>
<div class="card"><div class="card-body"><h2 class="h4"><?=$editing?'Edit Consist':'Create Consist'?></h2>
<form method="post"><input type="hidden" name="csrf_token" value="<?=ttHtml(ttOperationsCsrfToken())?>"><input type="hidden" name="id" value="<?=$editId?>">
<label for="consistName" class="form-label">Consist name</label><input class="form-control mb-3" id="consistName" name="name" maxlength="120" required value="<?=ttHtml($editing['name'] ?? '')?>">
<p>Choose at least two active locomotives. Use order 1 for the lead unit.</p>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Include</th><th>Locomotive</th><th>Order</th><th>Direction</th></tr></thead><tbody>
<?php foreach($locomotives as $l): $lid=(int)$l['id']; $member=$selectedMap[$lid]??null; $unavailable=((int)$l['active']!==1 || (!empty($l['consist_id']) && (int)$l['consist_id']!==$editId)); ?>
<tr><td><input type="checkbox" name="members[]" value="<?=$lid?>" aria-label="Include <?=ttHtml(trim($l['reporting_marks'].' '.$l['road_number']))?>" <?=$member?'checked':''?> <?=$unavailable?'disabled':''?>></td><td><?=ttHtml(trim($l['reporting_marks'].' '.$l['road_number'].' '.$l['road_name']))?> <?=$unavailable?'<small class="text-muted">(inactive or in another consist)</small>':''?></td><td><input type="number" class="form-control" name="order[<?=$lid?>]" aria-label="Order for <?=ttHtml(trim($l['reporting_marks'].' '.$l['road_number']))?>" min="1" max="100" value="<?=ttHtml($member['position']??'')?>"></td><td><select class="form-select" name="direction[<?=$lid?>]" aria-label="Direction for <?=ttHtml(trim($l['reporting_marks'].' '.$l['road_number']))?>"><option value="forward">Forward</option><option value="reverse" <?=($member['direction']??'')==='reverse'?'selected':''?>>Reverse</option></select></td></tr>
<?php endforeach; ?></tbody></table></div>
<button class="btn btn-primary" name="action" value="save">Save Consist</button> <?php if($editing): ?><a class="btn btn-secondary" href="consists.php">Cancel</a><?php endif; ?></form></div></div>
</section></div><?php include '../includes/footer.php'; ?>
