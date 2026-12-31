<?php
namespace EveWorkbench\Seat\Services;
use Illuminate\Support\Facades\DB;
use Seat\Web\Models\User;
final class WorkInvitations
{
    public function related(string $a,string $b,string $scope): bool
    {
        $x=\Seat\Eveapi\Models\Character\CharacterAffiliation::find($a);$y=\Seat\Eveapi\Models\Character\CharacterAffiliation::find($b);
        if(!$x||!$y||!$x->updated_at||!$y->updated_at||$x->updated_at->lt(now()->subHours(24))||$y->updated_at->lt(now()->subHours(24)))return false;
        return $scope==='corporation'?(bool)$x->corporation_id&&(string)$x->corporation_id===(string)$y->corporation_id:($scope==='alliance'&&(bool)$x->alliance_id&&(string)$x->alliance_id===(string)$y->alliance_id);
    }
    public function accepted($row): bool
    {
        $owner=User::find($row->owner_user_id);$recipient=User::find($row->recipient_user_id);
        return $row->status==='accepted'&&$owner?->active&&$recipient?->active
            &&$owner->characters()->where('character_infos.character_id',$row->owner_pilot_id)->exists()
            &&$recipient->characters()->where('character_infos.character_id',$row->recipient_pilot_id)->exists()
            &&$this->related((string)$row->owner_pilot_id,(string)$row->recipient_pilot_id,$row->scope);
    }
    public function choices(int $userId): array
    {
        $out=[];foreach(DB::table('workbench_clients')->where('user_id',$userId)->where('expires_at','>',now())->limit(50)->get() as $row){$v=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);foreach(['tasks'=>'task','plans'=>'plan'] as $k=>$prefix)foreach($v[$k] as $i)$out[$prefix.':'.$i['id']]=$i['title'];}return $out;
    }
}
