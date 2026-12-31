<?php
namespace {
 function abort($status,$message=''){throw new \RuntimeException($message,$status);}
 function abort_unless($v,$s){if(!$v)abort($s);}
 function config($k){return 300;}
 function now(){return 'now';}
 final class Owned {
  public function __construct(private bool $owned){}public function where($k,$v){return $this;}public function exists(){return $this->owned;}
 }
 final class PilotUser {public function __construct(private bool $owned=true){}public function characters(){return new Owned($this->owned);}}
 final class Token {public $pilot_id='95670155';public $corporation_id='98000001';public $revoked_at=null;public $revocation_reason=null;public function update($v){foreach($v as $k=>$x)$this->$k=$x;}}
}
namespace Illuminate\Support\Facades {
 final class Cache {public static function remember($k,$ttl,$fn){return $fn();}}
 final class Http {
  public static $body=['corporation_id'=>98000001];public static bool $fail=false;
  public static function acceptJson(){return new self();}public function withHeaders($h){return $this;}public function timeout($n){return $this;}
  public function get($u){if(self::$fail)throw new \RuntimeException('outage');return $this;}public function throw(){return $this;}public function json(){return self::$body;}
 }
}
namespace Seat\Eveapi\Models\Character {final class CharacterAffiliation{public static function find($id){return null;}}}
namespace {
 require __DIR__.'/../src/Services/TokenCorporationGuard.php';
 use EveWorkbench\Seat\Services\TokenCorporationGuard;
 use Illuminate\Support\Facades\Http;
 $g=new TokenCorporationGuard();$checks=0;
 function check($v){global $checks;$checks++;if(!$v)throw new \RuntimeException('failed check '.$checks);}
 function fails($fn,$status){try{$fn();}catch(\Throwable $e){check($e->getCode()===$status);return;}throw new \RuntimeException('expected rejection');}
 $t=new Token();$g->validate(new PilotUser(),$t);check($t->revoked_at===null);
 Http::$body=['corporation_id'=>98000002];fails(fn()=>$g->validate(new PilotUser(),$t),401);check($t->revocation_reason==='corporation_changed');
 Http::$body=['corporation_id'=>98000001];fails(fn()=>$g->validate(new PilotUser(),$t),401);check($t->revoked_at!==null);
 $t=new Token();fails(fn()=>$g->validate(new PilotUser(false),$t),401);check($t->revocation_reason==='character_unlinked');
 $t=new Token();$t->pilot_id=null;fails(fn()=>$g->validate(new PilotUser(),$t),401);
 $t=new Token();Http::$fail=true;fails(fn()=>$g->validate(new PilotUser(),$t),503);check($t->revoked_at===null);Http::$fail=false;
 Http::$body=['corporation_id'=>'invalid'];fails(fn()=>$g->validate(new PilotUser(),new Token()),503);
 echo "Passed $checks corporation guard checks\n";
}
