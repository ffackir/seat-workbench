<?php
namespace EveWorkbench\Seat\Services;
use Carbon\Carbon;

final class SnapshotExport
{
    private function value($model,string $field)
    {
        $v=$model->getAttribute($field); if($v===null)return null;
        if(str_ends_with($field,'_date'))return Carbon::parse($v)->utc()->toIso8601ZuluString();
        if(str_ends_with($field,'_id')||in_array($field,['quantity','skillpoints_in_skill'],true))return (string)$v;
        return $v;
    }
    public function export($character): array
    {
        $spec=[
            'assets'=>['assets',['item_id','type_id','location_id','quantity','location_flag','location_type','is_singleton']],
            'blueprints'=>['blueprints',['item_id','type_id','location_id','location_flag','quantity','material_efficiency','time_efficiency','runs']],
            'skills'=>['skills',['skill_id','active_skill_level','trained_skill_level','skillpoints_in_skill']],
            'skillqueue'=>['skill_queue',['skill_id','queue_position','finished_level','start_date','finish_date','level_start_sp','level_end_sp','training_start_sp']],
            'jobs'=>['industry',['job_id','installer_id','facility_id','station_id','blueprint_id','blueprint_type_id','blueprint_location_id','output_location_id','product_type_id','activity_id','runs','status','duration','start_date','end_date','pause_date','completed_date','cost']],
        ];
        $snapshots=[]; $limit=(int)config('workbench.max_rows');
        foreach($spec as $kind=>[$relation,$fields]) {
            $rows=$character->$relation()->limit($limit+1)->get(); if($rows->isEmpty())continue;
            $truncated=$rows->count()>$limit; $rows=$rows->take($limit); $when=$rows->min('updated_at'); if(!$when)continue;
            $data=$rows->map(function($row)use($fields){$r=[];foreach($fields as $f){$v=$this->value($row,$f);if($v!==null)$r[$f]=$v;}return $r;})->values()->all();
            if($kind==='skills')$data=['skills'=>$data];
            // SeAT table contents do not prove that the latest ESI collection finished.
            // Missing/empty rows are never represented as a complete empty inventory.
            $snapshots[]=['kind'=>$kind,'observedAt'=>Carbon::parse($when)->utc()->toIso8601ZuluString(),'completeness'=>'partial','truncated'=>$truncated,'data'=>$data];
        }
        foreach(['location'=>['solar_system_id','station_id','structure_id'],'ship'=>['ship_item_id','ship_type_id','ship_name']] as $relation=>$fields) {
            $row=$character->$relation()->first(); if(!$row||!$row->updated_at)continue;
            $data=[];foreach($fields as $f){$v=$this->value($row,$f);if($v!==null)$data[$f]=$v;}
            $snapshots[]=['kind'=>$relation,'observedAt'=>$row->updated_at->utc()->toIso8601ZuluString(),'completeness'=>'partial','data'=>$data];
        }
        return ['protocol'=>1,'characterId'=>(string)$character->character_id,'snapshots'=>$snapshots];
    }
}
