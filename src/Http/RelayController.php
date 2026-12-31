<?php
namespace EveWorkbench\Seat\Http;
use Carbon\Carbon;
use EveWorkbench\Seat\Services\AccountExport;
use EveWorkbench\Seat\Services\IntelPolicy;
use EveWorkbench\Seat\Services\PeerPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use EveWorkbench\Seat\Models\AccessToken;
use EveWorkbench\Seat\Services\{SharedProjection,WorkInvitations,TokenCorporationGuard};
use Seat\Web\Models\User;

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
        DB::transaction(function()use($user,$token,$canIntel,$clientId,$value,$json,$hash){
            DB::table('workbench_clients')->where('user_id',$user->getKey())->where('expires_at','<',now()->subDays(7))->delete();
            $q=DB::table('workbench_clients')->where('user_id',$user->getKey())->where('client_id',$clientId);
            $old=$q->lockForUpdate()->first();
            if($old){abort_if((int)$old->sequence>$value['sequence']||((int)$old->sequence===$value['sequence']&&!hash_equals($old->payload_hash,$hash)),409);}
            else abort_if(DB::table('workbench_clients')->where('user_id',$user->getKey())->count()>=50,422);
            $row=['sequence'=>$value['sequence'],'payload_hash'=>$hash,'payload'=>$json,'expires_at'=>Carbon::parse($value['expiresAt'])->utc(),'updated_at'=>now(),'token_id'=>$token->id,'intel_alliance_id'=>$canIntel?(int)config('workbench.intel_alliance_id'):null];
            if($old)$q->update($row);else DB::table('workbench_clients')->insert($row+['user_id'=>$user->getKey(),'client_id'=>$clientId,'created_at'=>now()]);
        });
        // Full private work stays within the authenticated account.
        $rows=DB::table('workbench_clients')->where('user_id',$user->getKey())->where('client_id','<>',$clientId)->where('expires_at','>',now())->limit(50)->get();
        $clients=$rows->map(function($row)use($canIntel){$v=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);if(!$canIntel)$v['intel']=[];return $v;})->all();
        $invitations=app(WorkInvitations::class);
        $invites=DB::table('workbench_invitations')->where('recipient_user_id',$user->getKey())->where('status','accepted')->limit(100)->get()->filter(fn($i)=>$invitations->accepted($i));
        $owners=$invites->pluck('owner_user_id')->unique()->all();
        if($canIntel||count($owners)){
            $external=DB::table('workbench_clients')->where('user_id','<>',$user->getKey())->where('expires_at','>',now())->where('updated_at','>',now()->subMinutes(2))
                ->where(function($q)use($canIntel,$owners){$q->whereIn('user_id',$owners);if($canIntel)$q->orWhere('intel_alliance_id',(int)config('workbench.intel_alliance_id'));})->orderByDesc('updated_at')->limit(50)->get();
            foreach($external as $row){
                if(count($clients)>=50)break;
                $sourceToken=$row->token_id?AccessToken::find($row->token_id):null;$sourceUser=User::find($row->user_id);
                if(!$sourceToken||$sourceToken->revoked_at||($sourceToken->expires_at&&!$sourceToken->expires_at->isFuture())||!$sourceUser?->active)continue;
                try{app(TokenCorporationGuard::class)->validate($sourceUser,$sourceToken);}catch(\Throwable $e){continue;}
                $source=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
                if(strtotime($source['generatedAt'])+120<=time())continue;
                if($canIntel&&in_array('intel.sync',$sourceToken->scopes??[],true)&&$row->intel_alliance_id==(int)config('workbench.intel_alliance_id')&&$intel->allowed($source['senderPilotId'])){
                    // Private tasks, market and inventory never enter the alliance feed.
                    $copy=$source;$checked=array_filter($copy['intel'],fn($i)=>is_string($i['senderPilotId']??null)&&$intel->allowed($i['senderPilotId']));
                    if(count($checked)===count($copy['intel'])&&count($checked))$clients[]=SharedProjection::project($copy,'intel:'.$row->user_id.':'.$row->client_id,'Интел альянса',[],[],true);
                }
                if(!in_array('work.sync',$sourceToken->scopes??[],true))continue;
                foreach($invites->filter(fn($i)=>(int)$i->owner_user_id===(int)$row->user_id) as $invite){
                    if(count($clients)>=50)break;
                    $clients[]=SharedProjection::project($source,'work:'.$invite->id.':'.$row->client_id,mb_substr('Работа · '.$invite->title,0,80),json_decode($invite->task_ids,true),json_decode($invite->plan_ids,true));
                }
            }
        }
        return response()->json(['protocol'=>1,'clients'=>$clients]);
    }
}
