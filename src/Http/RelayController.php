<?php
namespace EveWorkbench\Seat\Http;
use Carbon\Carbon;
use EveWorkbench\Seat\Services\AccountExport;
use EveWorkbench\Seat\Services\IntelPolicy;
use EveWorkbench\Seat\Services\PeerPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class RelayController
{
    public function exchange(Request $r,string $clientId,AccountExport $accounts,IntelPolicy $intel)
    {
        $user=$r->attributes->get('workbench.user'); $token=$r->attributes->get('workbench.token');
        abort_unless(config('workbench.shared_work')&&in_array('work.sync',$token->scopes??[],true),403);
        abort_if(strlen($r->getContent())>524288,413);
        $owned=$accounts->characters($user)->map(fn($c)=>(string)$c->character_id)->all();
        $canIntel=in_array('intel.sync',$token->scopes??[],true)&&is_string($r->input('senderPilotId'))&&in_array($r->input('senderPilotId'),$owned,true)&&$intel->allowed($r->input('senderPilotId'));
        try{$value=PeerPayload::clean($r->json()->all(),$clientId,$owned,$canIntel);}catch(\InvalidArgumentException $e){abort(422,$e->getMessage());}
        $json=json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE); $hash=hash('sha256',$json);
        DB::transaction(function()use($user,$clientId,$value,$json,$hash){
            DB::table('workbench_clients')->where('user_id',$user->getKey())->where('expires_at','<',now()->subDays(7))->delete();
            $q=DB::table('workbench_clients')->where('user_id',$user->getKey())->where('client_id',$clientId);
            $old=$q->lockForUpdate()->first();
            if($old){abort_if((int)$old->sequence>$value['sequence']||((int)$old->sequence===$value['sequence']&&!hash_equals($old->payload_hash,$hash)),409);}
            else abort_if(DB::table('workbench_clients')->where('user_id',$user->getKey())->count()>=50,422);
            $row=['sequence'=>$value['sequence'],'payload_hash'=>$hash,'payload'=>$json,'expires_at'=>Carbon::parse($value['expiresAt'])->utc(),'updated_at'=>now()];
            if($old)$q->update($row);else DB::table('workbench_clients')->insert($row+['user_id'=>$user->getKey(),'client_id'=>$clientId,'created_at'=>now()]);
        });
        // Account boundary is enforced here, never by a desktop-supplied user id.
        $rows=DB::table('workbench_clients')->where('user_id',$user->getKey())->where('client_id','<>',$clientId)->where('expires_at','>',now())->limit(50)->get();
        $clients=$rows->map(function($row)use($canIntel){$v=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);if(!$canIntel)$v['intel']=[];return $v;})->all();
        return response()->json(['protocol'=>1,'clients'=>$clients]);
    }
}
