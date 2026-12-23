<?php
/* Permanent consist helpers. Assignment rows remain individual locomotive snapshots. */
function ttLockConsistRailroad(PDO $pdo, int $railroadId): void
{
    $stmt = $pdo->prepare('SELECT id FROM railroads WHERE id=? FOR UPDATE');
    $stmt->execute([$railroadId]);
    if (!$stmt->fetchColumn()) throw new RuntimeException('Railroad not found.');
}

function ttNormalizeConsistMembers(array $ids, array $orders, array $directions): array
{
    $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($id)=>$id>0)));
    if(count($ids)<2 || count($ids)>100) throw new RuntimeException('Choose between 2 and 100 locomotives.');
    $members=[];
    foreach($ids as $id) {
        $order=(int)($orders[$id] ?? 0);
        $direction=(string)($directions[$id] ?? 'forward');
        if(!in_array($direction,['forward','reverse'],true)) throw new RuntimeException('Choose a valid direction.');
        $members[]=['id'=>$id,'order'=>$order>0?$order:1000,'direction'=>$direction];
    }
    usort($members,static fn($a,$b)=>($a['order']<=>$b['order']) ?: ($a['id']<=>$b['id']));
    return $members;
}

function ttConsistsForRailroad(PDO $pdo, int $railroadId): array
{
    $stmt = $pdo->prepare("SELECT c.id,c.name,m.equipment_id,m.position,m.direction,e.reporting_marks,e.road_number,e.road_name,e.active,e.equipment_class
        FROM locomotive_consists c JOIN locomotive_consist_members m ON m.consist_id=c.id
        LEFT JOIN equipment e ON e.id=m.equipment_id AND e.railroad_id=c.railroad_id
        WHERE c.railroad_id=? ORDER BY c.name,c.id,m.position");
    $stmt->execute([$railroadId]);
    $groups = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id = (int)$row['id'];
        if (!isset($groups[$id])) $groups[$id] = ['id'=>$id, 'name'=>$row['name'], 'members'=>[]];
        $groups[$id]['members'][] = $row;
    }
    return array_values($groups);
}

function ttExpandConsistLocomotives(PDO $pdo, int $railroadId, array $input): array
{
    $individual = array_values(array_unique(array_filter(array_map('intval', (array)($input['locomotive_ids'] ?? [])), static fn($id)=>$id>0)));
    $consistIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['consist_ids'] ?? [])), static fn($id)=>$id>0)));
    $ids = []; $snapshots = [];
    $memberCheck = $pdo->prepare('SELECT m.equipment_id FROM locomotive_consist_members m JOIN locomotive_consists c ON c.id=m.consist_id WHERE m.equipment_id=? AND c.railroad_id=? FOR UPDATE');
    foreach ($individual as $id) {
        $memberCheck->execute([$id, $railroadId]);
        if ($memberCheck->fetchColumn()) throw new RuntimeException('A locomotive in a permanent consist must be assigned with its whole consist.');
        $ids[] = $id;
    }
    $group = $pdo->prepare('SELECT id,name FROM locomotive_consists WHERE id=? AND railroad_id=? FOR UPDATE');
    $memberCount = $pdo->prepare('SELECT equipment_id FROM locomotive_consist_members WHERE consist_id=? FOR UPDATE');
    $members = $pdo->prepare("SELECT m.equipment_id,m.direction,e.active,e.equipment_class FROM locomotive_consist_members m JOIN equipment e ON e.id=m.equipment_id AND e.railroad_id=? WHERE m.consist_id=? ORDER BY m.position FOR UPDATE");
    foreach ($consistIds as $id) {
        $group->execute([$id,$railroadId]); $consist = $group->fetch(PDO::FETCH_ASSOC);
        if (!$consist) throw new RuntimeException('A selected consist was not found.');
        $members->execute([$railroadId,$id]); $rows = $members->fetchAll(PDO::FETCH_ASSOC);
        $memberCount->execute([$id]);
        if (count($rows)<2 || count($rows)!==count($memberCount->fetchAll(PDO::FETCH_COLUMN))) throw new RuntimeException('A selected consist has missing or invalid locomotives.');
        foreach ($rows as $row) {
            $equipmentId=(int)$row['equipment_id'];
            if ((int)$row['active']!==1 || strcasecmp((string)$row['equipment_class'],'Locomotive')!==0) throw new RuntimeException('Every locomotive in a selected consist must be active.');
            if (in_array($equipmentId,$ids,true)) throw new RuntimeException('A locomotive cannot be selected twice.');
            $ids[]=$equipmentId;
            $snapshots[$equipmentId]=['name'=>$consist['name'],'direction'=>$row['direction']];
        }
    }
    return [$ids,$snapshots];
}

function ttConsistSelectionForAssignment(array $consists, array $selected): array
{
    $selectedGroups=[]; $grouped=[];
    foreach ($consists as $consist) {
        $ids=array_map(static fn($m)=>(int)$m['equipment_id'],$consist['members']);
        foreach ($ids as $id) $grouped[$id]=true;
        if ($ids && count(array_intersect($ids,$selected))===count($ids)) $selectedGroups[]=(int)$consist['id'];
    }
    return [$selectedGroups,$grouped];
}

function ttRenderLocomotiveChoices(array $locomotives,array $consists,array $selected=[]): void
{
    [$selectedGroups,$grouped]=ttConsistSelectionForAssignment($consists,$selected);
    echo '<label class="form-label">Locomotives and permanent consists</label>';
    echo '<p class="form-text"><a href="consists.php" target="_blank" rel="noopener">Manage permanent consists</a> (opens in a new tab). Refresh this page to see roster changes.</p>';
    if ($consists) {
        echo '<div class="tt-check-grid">';
        foreach($consists as $consist) {
            $labels=[]; $inactive=false;
            foreach($consist['members'] as $member) {
                $unit=trim((string)$member['reporting_marks'].' '.(string)$member['road_number']);
                $labels[]=($unit!==''?$unit:'Unavailable locomotive #'.(int)$member['equipment_id']).' ('.ucfirst($member['direction']).')';
                if((int)$member['active']!==1) $inactive=true;
            }
            echo '<label><input type="checkbox" name="consist_ids[]" value="'.(int)$consist['id'].'" '.(in_array((int)$consist['id'],$selectedGroups,true)?'checked':'').'> '.ttHtml($consist['name'].' — '.implode(', ',$labels).($inactive?' — contains inactive units':'')).'</label>';
        }
        echo '</div>';
    }
    echo '<div class="tt-check-grid">';
    foreach($locomotives as $l) {
        if(isset($grouped[(int)$l['id']])) continue;
        echo '<label><input type="checkbox" name="locomotive_ids[]" value="'.(int)$l['id'].'" '.(in_array((int)$l['id'],$selected,true)?'checked':'').'> '.ttHtml(trim($l['reporting_marks'].' '.$l['road_number'].' '.$l['road_name'])).'</label>';
    }
    echo '</div>';
}
