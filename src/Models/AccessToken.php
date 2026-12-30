<?php
namespace EveWorkbench\Seat\Models;
use Seat\Services\Models\ExtensibleModel;
final class AccessToken extends ExtensibleModel
{
    protected $table='workbench_tokens'; public $incrementing=false; protected $keyType='string';
    protected $guarded=[]; protected $hidden=['token_hash'];
    protected $casts=['scopes'=>'array','expires_at'=>'datetime','revoked_at'=>'datetime','last_used_at'=>'datetime'];
}
