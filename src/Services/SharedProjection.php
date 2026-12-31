<?php
namespace EveWorkbench\Seat\Services;
final class SharedProjection
{
    public static function project(array $source,string $key,string $label,array $taskIds=[],array $planIds=[],bool $intel=false): array
    {
        $h=hash('sha256',$key);$id=substr($h,0,8).'-'.substr($h,8,4).'-4'.substr($h,13,3).'-a'.substr($h,17,3).'-'.substr($h,20,12);
        $base=array_intersect_key($source,array_flip(['format','senderPilotId','sequence','generatedAt']));
        $base+=['clientId'=>$id,'label'=>$label,'expiresAt'=>gmdate('Y-m-d\TH:i:s\Z',strtotime($source['generatedAt'])+120),'tasks'=>[],'plans'=>[],'windows'=>[],'jobs'=>[],'intel'=>[],'market'=>[]];
        if($intel){$base['intel']=$source['intel'];return $base;}
        $base['tasks']=array_values(array_filter($source['tasks'],fn($t)=>in_array($t['id'],$taskIds,true)));
        $base['plans']=array_values(array_filter($source['plans'],fn($p)=>in_array($p['id'],$planIds,true)));
        $base['windows']=array_values(array_filter($source['windows'],fn($w)=>$w['kind']==='task'&&in_array(substr($w['id'],5),$taskIds,true)&&str_starts_with($w['id'],'task:')));
        return $base;
    }
}
