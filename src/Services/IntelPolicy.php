<?php
namespace EveWorkbench\Seat\Services;
use Seat\Eveapi\Models\Character\CharacterAffiliation;
use Seat\Eveapi\Models\Contacts\AllianceContact;

final class IntelPolicy
{
    public function allowed(string $pilotId): bool
    {
        $alliance=(int)config('workbench.intel_alliance_id'); if(!$alliance)return false;
        $p=CharacterAffiliation::find($pilotId);
        if(!$p)return false;
        if(!$p->updated_at||$p->updated_at->lt(now()->subHours(config('workbench.affiliation_max_age_hours')))){
            try{app(TokenCorporationGuard::class)->corporation($pilotId);$p=CharacterAffiliation::find($pilotId);}catch(\Throwable $e){return false;}
            if(!$p||!$p->updated_at||$p->updated_at->lt(now()->subHours(config('workbench.affiliation_max_age_hours'))))return false;
        }
        $corp=(int)config('workbench.intel_corporation_id');
        if(($corp&&(int)$p->corporation_id===$corp)||(int)$p->alliance_id===$alliance)return true;
        // Explicit character contact takes precedence over corporation, then alliance.
        foreach([['character',$pilotId],['corporation',$p->corporation_id],['alliance',$p->alliance_id]] as [$type,$id]) {
            if(!$id)continue;
            $c=AllianceContact::where('alliance_id',$alliance)->where('contact_type',$type)->where('contact_id',$id)->first();
            if($c)return $c->updated_at&&$c->updated_at->gte(now()->subHours(config('workbench.contacts_max_age_hours')))&&(float)$c->standing>=(float)config('workbench.minimum_standing');
        }
        return false;
    }
}
