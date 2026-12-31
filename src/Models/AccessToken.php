<?php
namespace EveWorkbench\Seat\Models;
use Seat\Services\Models\ExtensibleModel;
final class AccessToken extends ExtensibleModel
{
    protected $table='workbench_tokens'; public $incrementing=false; protected $keyType='string';
    protected $guarded=[]; protected $hidden=['token_hash'];
    protected $casts=['scopes'=>'array','expires_at'=>'datetime','revoked_at'=>'datetime','last_used_at'=>'datetime'];
    public function owner(){return $this->belongsTo(\Seat\Web\Models\User::class,'user_id');}
    public function pilot(){return $this->belongsTo(\Seat\Eveapi\Models\Character\CharacterInfo::class,'pilot_id','character_id');}
    public function corporation(){return $this->belongsTo(\Seat\Eveapi\Models\Corporation\CorporationInfo::class,'corporation_id','corporation_id');}
}
