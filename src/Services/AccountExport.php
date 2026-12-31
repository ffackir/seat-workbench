<?php
namespace EveWorkbench\Seat\Services;
use EveWorkbench\Seat\Models\AccessToken;
use Seat\Web\Models\User;

final class AccountExport
{
    public function characters(User $user)
    {
        // This relation is bounded to active refresh tokens linked to this SeAT user.
        $characters=$user->characters()->with('affiliation')->get(); abort_if($characters->count()>200,422);
        return $characters;
    }
    public function capabilities(User $user, AccessToken $token): array
    {
        $scopes=array_values(array_intersect($token->scopes??[],['characters.read','snapshots.read','work.sync']));
        if(!config('workbench.shared_work'))$scopes=array_values(array_diff($scopes,['work.sync']));
        if(in_array('intel.sync',$token->scopes??[],true)&&$this->characters($user)->contains(fn($c)=>app(IntelPolicy::class)->allowed((string)$c->character_id)))$scopes[]='intel.sync';
        return $scopes;
    }
    public function export(User $user, AccessToken $token): array
    {
        abort_unless((string)$token->user_id===(string)$user->getKey(),403);
        abort_unless(in_array('characters.read',$token->scopes??[],true),403);
        return ['protocol'=>1,'accountId'=>(string)$user->getKey(),'name'=>(string)$user->name,
            'expiresAt'=>$token->expires_at?->utc()->toIso8601ZuluString()??'9999-12-31T23:59:59Z','capabilities'=>$this->capabilities($user,$token),
            'intelPilotIds'=>in_array('intel.sync',$token->scopes??[],true)?$this->characters($user)->filter(fn($c)=>app(IntelPolicy::class)->allowed((string)$c->character_id))->map(fn($c)=>(string)$c->character_id)->values()->all():[],
            'characters'=>$this->characters($user)->map(fn($c)=>['id'=>(string)$c->character_id,'name'=>$c->name,
                'corporationId'=>$c->affiliation->corporation_id?(string)$c->affiliation->corporation_id:null,
                'allianceId'=>$c->affiliation->alliance_id?(string)$c->affiliation->alliance_id:null])->values()->all()];
    }
}
