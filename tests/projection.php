<?php
require __DIR__.'/../src/Services/SharedProjection.php';
use EveWorkbench\Seat\Services\SharedProjection;
$checks=0;function check($v){global $checks;$checks++;if(!$v)throw new RuntimeException('check '.$checks);}
$a=['format'=>3,'clientId'=>'11111111-1111-4111-8111-111111111111','senderPilotId'=>'95670155','sequence'=>4,'generatedAt'=>gmdate('Y-m-d\TH:i:s\Z'),'expiresAt'=>gmdate('Y-m-d\TH:i:s\Z',time()+86400),'label'=>'Private computer','tasks'=>[['id'=>'task-a','title'=>'Shared'],['id'=>'task-b','title'=>'Private']],'plans'=>[['id'=>'plan-a'],['id'=>'plan-b']],'windows'=>[['id'=>'task:task-a','kind'=>'task'],['id'=>'task:task-b','kind'=>'task'],['id'=>'fleet:private','kind'=>'fleet']],'jobs'=>[['private'=>true]],'market'=>[['private'=>true]],'intel'=>[['id'=>'intel-a']]];
$intel=SharedProjection::project($a,'intel:user:client','Интел альянса',[],[],true);
check($intel['intel']===$a['intel']);foreach(['tasks','plans','windows','jobs','market'] as $k)check($intel[$k]===[]);
check($intel['label']!==$a['label']);check($intel['clientId']!==$a['clientId']);check(strtotime($intel['expiresAt'])-strtotime($a['generatedAt'])===120);
$work=SharedProjection::project($a,'invite:1:client','Work',['task-a'],['plan-a']);
check(count($work['tasks'])===1&&$work['tasks'][0]['id']==='task-a');check(count($work['plans'])===1&&$work['plans'][0]['id']==='plan-a');check(count($work['windows'])===1&&$work['windows'][0]['id']==='task:task-a');check($work['intel']===[]&&$work['market']===[]&&$work['jobs']===[]);
check(SharedProjection::project($a,'invite:1:client','Work',['task-a'],['plan-a'])===$work);check($work['clientId']!==$intel['clientId']);
echo "Passed $checks projection checks\n";
