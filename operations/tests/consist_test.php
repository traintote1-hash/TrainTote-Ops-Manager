<?php
require_once dirname(__DIR__).'/consist_service.php';
function consistExpect(bool $condition, string $message): void { if(!$condition) throw new RuntimeException($message); }
$members=ttNormalizeConsistMembers([22,11,22],[11=>1,22=>2],[11=>'forward',22=>'reverse']);
consistExpect(array_column($members,'id')===[11,22], 'Members are unique and sorted by configured order.');
consistExpect($members[1]['direction']==='reverse', 'Member direction is retained.');
try { ttNormalizeConsistMembers([11],[],[]); throw new RuntimeException('Expected single-member rejection.'); } catch (RuntimeException $e) { consistExpect(strpos($e->getMessage(),'between 2 and 100')!==false,'A single locomotive is rejected.'); }
try { ttNormalizeConsistMembers([11,22],[],[22=>'sideways']); throw new RuntimeException('Expected direction rejection.'); } catch (RuntimeException $e) { consistExpect(strpos($e->getMessage(),'valid direction')!==false,'Invalid directions are rejected.'); }
$groups=[
    ['id'=>10,'name'=>'Pair','members'=>[['equipment_id'=>11],['equipment_id'=>12]]],
    ['id'=>20,'name'=>'Trio','members'=>[['equipment_id'=>21],['equipment_id'=>22],['equipment_id'=>23]]]
];
[$checked,$grouped]=ttConsistSelectionForAssignment($groups,[11,12,99]);
consistExpect($checked===[10], 'A complete group is selected when editing an assignment.');
consistExpect(isset($grouped[11],$grouped[12],$grouped[21],$grouped[22],$grouped[23]) && !isset($grouped[99]), 'Members are not offered individually.');
[$checked]=ttConsistSelectionForAssignment($groups,[11,21,22]);
consistExpect($checked===[], 'A partial consist is never silently shown as a full selection.');
[$checked]=ttConsistSelectionForAssignment($groups,[11,12,21,22,23]);
consistExpect($checked===[10,20], 'Multiple full consists remain selected.');
$service=file_get_contents(dirname(__DIR__).'/consist_service.php');
$assignment=file_get_contents(dirname(__DIR__).'/assignment_service.php');
$session=file_get_contents(dirname(__DIR__).'/session_edit.php');
$edit=file_get_contents(dirname(__DIR__).'/assignment_edit.php');
$manager=file_get_contents(dirname(__DIR__).'/consists.php');
$migration=file_get_contents(dirname(__DIR__,2).'/database/migrations/20261223_add_permanent_consists.sql');
consistExpect(strpos($service,'must be assigned with its whole consist')!==false,'Direct partial selection must be rejected.');
consistExpect(strpos($assignment,'A permanent consist must be assigned together.')!==false,'Assignment replacement must enforce whole-consist membership.');
consistExpect(strpos($assignment,'FOR UPDATE')!==false && strpos($manager,'ttLockConsistRailroad')!==false,'Assignment and roster changes must use locking.');
consistExpect(strpos($session,"['consist_snapshots']")!==false && strpos($edit,"['consist_snapshots']")!==false,'Create and edit must save direction snapshots.');
consistExpect(strpos($migration,'UNIQUE KEY uq_consist_equipment')!==false,'A locomotive can only belong to one permanent consist.');
consistExpect(strpos($migration,'ON DELETE CASCADE')!==false,'Snapshots must follow assignment locomotive deletion.');
echo "consist_test: OK\n";
