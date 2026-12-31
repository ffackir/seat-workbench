<?php
namespace EveWorkbench\Seat\Services;
use Illuminate\Support\Facades\{Cache,Http};
final class TokenCorporationGuard
{
    public function corporation(string $pilotId): string
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,19}$/D',$pilotId),403);
        try {
            return Cache::remember('workbench:corporation:'.$pilotId,(int)config('workbench.corporation_check_seconds'),function()use($pilotId){
                $r=Http::acceptJson()->withHeaders(['User-Agent'=>'EVE-Workbench-SeAT/0.2.0'])->timeout(10)
                    ->get('https://esi.evetech.net/latest/characters/'.$pilotId.'/')->throw()->json();
                if(!is_int($r['corporation_id']??null)||$r['corporation_id']<=0)throw new \RuntimeException('invalid_affiliation');
                if(isset($r['alliance_id'])&&(!is_int($r['alliance_id'])||$r['alliance_id']<=0))throw new \RuntimeException('invalid_alliance');
                $affiliation=\Seat\Eveapi\Models\Character\CharacterAffiliation::find($pilotId);
                if($affiliation)$affiliation->forceFill(['corporation_id'=>$r['corporation_id'],'alliance_id'=>$r['alliance_id']??null,'updated_at'=>now()])->save();
                return (string)$r['corporation_id'];
            });
        }catch(\Throwable $e){abort(503,'Не удалось проверить корпорацию пилота. Повторите позже.');}
    }
    public function validate($user,$token): void
    {
        abort_unless(!$token->revoked_at,401);
        if(!$token->pilot_id||!$token->corporation_id){$this->revoke($token,'missing_corporation_binding');}
        if(!$user->characters()->where('character_infos.character_id',$token->pilot_id)->exists())$this->revoke($token,'character_unlinked');
        if($this->corporation((string)$token->pilot_id)!==(string)$token->corporation_id)$this->revoke($token,'corporation_changed');
    }
    private function revoke($token,string $reason): never
    {
        $token->update(['revoked_at'=>now(),'revocation_reason'=>$reason]);
        abort(401,'Подключение отозвано.');
    }
}
