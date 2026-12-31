<?php
namespace EveWorkbench\Seat\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Seat\Web\Models\User;
use EveWorkbench\Seat\Services\WorkInvitations;
final class InvitationController
{
    public function index(Request $r,WorkInvitations $service)
    {
        abort_unless($r->user()->active,403);$id=$r->user()->getKey();$pilot=(string)$r->user()->main_character_id;
        $a=$r->user()->main_character?->affiliation;
        $candidates=$a?User::with('main_character')->where('active',true)->where('id','<>',$id)->whereHas('main_character.affiliation',function($q)use($a){$q->where('corporation_id',$a->corporation_id);if($a->alliance_id)$q->orWhere('alliance_id',$a->alliance_id);})->limit(200)->get()->filter(fn($u)=>$service->related($pilot,(string)$u->main_character_id,'corporation')||$service->related($pilot,(string)$u->main_character_id,'alliance')):collect();
        $rows=DB::table('workbench_invitations')->where(fn($q)=>$q->where('owner_user_id',$id)->orWhere('recipient_user_id',$id))->orderByDesc('created_at')->limit(200)->get();
        return response()->view('workbench::invitations',['choices'=>$service->choices($id),'candidates'=>$candidates,'invitations'=>$rows])->header('Cache-Control','no-store, private');
    }
    public function create(Request $r,WorkInvitations $service)
    {
        abort_unless($r->user()->active,403);$v=$r->validate(['recipient'=>'required|integer','scope'=>'required|in:corporation,alliance','title'=>'required|string|max:160','items'=>'required|array|min:1|max:200','items.*'=>'required|string|max:50']);
        $target=User::findOrFail($v['recipient']);$owner=$r->user();abort_unless($target->active&&$target->id!==$owner->id&&$service->related((string)$owner->main_character_id,(string)$target->main_character_id,$v['scope']),403);
        $choices=$service->choices($owner->id);$tasks=[];$plans=[];foreach(array_unique($v['items']) as $item){abort_unless(isset($choices[$item]),422);if(str_starts_with($item,'task:'))$tasks[]=substr($item,5);else $plans[]=substr($item,5);}sort($tasks);sort($plans);
        $fp=hash('sha256',json_encode([$owner->id,$target->id,$v['scope'],$tasks,$plans]));
        abort_if(DB::table('workbench_invitations')->where('fingerprint',$fp)->exists(),409,'Приглашение для этих работ уже существует.');
        DB::table('workbench_invitations')->insert(['id'=>(string)Str::uuid(),'owner_user_id'=>$owner->id,'recipient_user_id'=>$target->id,'owner_pilot_id'=>$owner->main_character_id,'recipient_pilot_id'=>$target->main_character_id,'scope'=>$v['scope'],'title'=>$v['title'],'task_ids'=>json_encode($tasks),'plan_ids'=>json_encode($plans),'status'=>'pending','fingerprint'=>$fp,'created_at'=>now(),'updated_at'=>now()]);
        return redirect()->route('workbench.invitations');
    }
    public function respond(Request $r,string $id,WorkInvitations $service)
    {
        abort_unless($r->user()->active,403);$v=$r->validate(['action'=>'required|in:accept,decline,revoke']);
        DB::transaction(function()use($r,$id,$v,$service){$row=DB::table('workbench_invitations')->where('id',$id)->lockForUpdate()->first();abort_unless($row,404);
            if($v['action']==='revoke'){abort_unless((int)$row->owner_user_id===(int)$r->user()->id,403);$status='revoked';}
            else{abort_unless((int)$row->recipient_user_id===(int)$r->user()->id&&$row->status==='pending',403);if($v['action']==='accept')abort_unless($service->related((string)$row->owner_pilot_id,(string)$row->recipient_pilot_id,$row->scope),403);$status=$v['action']==='accept'?'accepted':'declined';}
            DB::table('workbench_invitations')->where('id',$id)->update(['status'=>$status,'updated_at'=>now()]);
        });return redirect()->route('workbench.invitations');
    }
}
