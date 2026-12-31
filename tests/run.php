<?php
// Dependency-free contract tests. SeAT/Laravel integration still needs a staging instance.
namespace {
    final class HttpFailure extends \RuntimeException {}
    function abort_unless($condition,$status){if(!$condition)throw new HttpFailure('http',(int)$status);}
    function abort_if($condition,$status){abort_unless(!$condition,$status);}
    function config($key){return $GLOBALS['settings'][$key]??null;}
    function app($class){return new $class();}
    function now(){return new Moment(time());}
    final class Moment {
        public function __construct(public int $time){}
        public function isFuture(){return $this->time>time();}
        public function lt($other){return $this->time<$other->time;}
        public function gte($other){return $this->time>=$other->time;}
        public function subMinutes($n){return new self($this->time-$n*60);}
        public function subHours($n){return new self($this->time-$n*3600);}
        public function utc(){return $this;}
        public function toIso8601ZuluString(){return gmdate('Y-m-d\TH:i:s\Z',$this->time);}
    }
    final class Rows {
        public function __construct(public array $rows){}
        public function with($unused){return $this;} public function get(){return $this;}
        public function count(){return count($this->rows);} public function map($fn){return new self(array_map($fn,$this->rows));}
        public function contains($fn){foreach($this->rows as $r)if($fn($r))return true;return false;}
        public function values(){return new self(array_values($this->rows));}public function all(){return $this->rows;}
        public function first($fn=null){foreach($this->rows as $r)if(!$fn||$fn($r))return $r;return null;}
    }
    final class Attributes {private array $values=[];public function set($k,$v){$this->values[$k]=$v;}public function get($k){return $this->values[$k]??null;}}
    final class FakeRequest {public Attributes $attributes;public function __construct(private string $token,private bool $secure=true){$this->attributes=new Attributes();}public function bearerToken(){return $this->token;}public function isSecure(){return $this->secure;}}
    final class FakeResponse {public Attributes $headers;public function __construct(){$this->headers=new Attributes();}}
}
namespace Seat\Web\Models {
    final class User {
        public static array $users=[];
        public function __construct(public int $id,public string $name,public bool $active,public array $owned){}
        public static function find($id){return self::$users[$id]??null;}
        public function getKey(){return $this->id;} public function characters(){return new \Rows($this->owned);}
    }
}
namespace EveWorkbench\Seat\Models {
    final class AccessToken {
        public static array $items=[];public $revoked_at=null;public $last_used_at=null;
        public function __construct(public int $user_id,public array $scopes,public ?\Moment $expires_at){}
        public static function where($key,$hash){return new \Rows(isset(self::$items[$hash])?[self::$items[$hash]]:[]);}
        public function update($v){foreach($v as $k=>$value)$this->$k=$value;}
    }
}
namespace Seat\Eveapi\Models\Character {
    final class CharacterAffiliation {public static array $items=[];public static function find($id){return self::$items[$id]??null;}}
}
namespace EveWorkbench\Seat\Services {
    final class TokenCorporationGuard { public function validate($user,$token): void {} }
}
namespace Seat\Eveapi\Models\Contacts {
    final class AllianceContact {
        public static array $items=[];
        public static function where($k,$v){return (new ContactQuery(self::$items))->where($k,$v);}
    }
    final class ContactQuery {public function __construct(private array $rows){}public function where($k,$v){$this->rows=array_values(array_filter($this->rows,fn($r)=>(string)$r->$k===(string)$v));return $this;}public function first(){return $this->rows[0]??null;}}
}
namespace {
    require __DIR__.'/../src/Http/TokenAuthentication.php';
    require __DIR__.'/../src/Services/AccountExport.php';
    require __DIR__.'/../src/Services/IntelPolicy.php';
    require __DIR__.'/../src/Services/PeerPayload.php';
    use EveWorkbench\Seat\Models\AccessToken;
    use EveWorkbench\Seat\Http\TokenAuthentication;
    use EveWorkbench\Seat\Services\{AccountExport,IntelPolicy,PeerPayload};
    use Seat\Web\Models\User;
    use Seat\Eveapi\Models\Character\CharacterAffiliation;
    use Seat\Eveapi\Models\Contacts\AllianceContact;
    $checks=0;
    function check($v){global $checks;$checks++;if(!$v)throw new \RuntimeException('assertion '.$checks);}
    function fails($fn,$code=null){try{$fn();}catch(\Throwable $e){if($code!==null)check($e->getCode()===$code);else check(true);return;}throw new \RuntimeException('expected rejection');}
    $GLOBALS['settings']=['workbench.shared_work'=>true,'workbench.intel_alliance_id'=>99000001,'workbench.intel_corporation_id'=>98000001,'workbench.affiliation_max_age_hours'=>24,'workbench.contacts_max_age_hours'=>24,'workbench.minimum_standing'=>5];
    $char=(object)['character_id'=>95670155,'name'=>'Pilot','affiliation'=>(object)['corporation_id'=>98000001,'alliance_id'=>99000001]];
    $other=(object)['character_id'=>96190038,'name'=>'Other','affiliation'=>(object)['corporation_id'=>98000002,'alliance_id'=>99000002]];
    User::$users=[1=>new User(1,'First',true,[$char]),2=>new User(2,'Second',true,[$other])];
    $plain='wb_'.str_repeat('a',43);$t=new AccessToken(1,['characters.read','snapshots.read','work.sync'],new Moment(time()+3600));AccessToken::$items=[hash('sha256',$plain)=>$t];
    $auth=new TokenAuthentication();$r=new FakeRequest($plain);
    $result=$auth->handle($r,fn()=>new FakeResponse());check($r->attributes->get('workbench.user')->id===1);check($result->headers->get('Cache-Control')==='no-store, private');
    fails(fn()=>$auth->handle(new FakeRequest($plain,false),fn()=>new FakeResponse()),426);
    fails(fn()=>$auth->handle(new FakeRequest('invalid'),fn()=>new FakeResponse()),401);
    $t->revoked_at=now();fails(fn()=>$auth->handle(new FakeRequest($plain),fn()=>new FakeResponse()),401);$t->revoked_at=null;
    $t->expires_at=new Moment(time()-1);fails(fn()=>$auth->handle(new FakeRequest($plain),fn()=>new FakeResponse()),401);$t->expires_at=new Moment(time()+3600);
    $t->expires_at=null;check($auth->handle(new FakeRequest($plain),fn()=>new FakeResponse()) instanceof FakeResponse);
    check((new AccountExport())->export(User::$users[1],$t)['expiresAt']==='9999-12-31T23:59:59Z');$t->expires_at=new Moment(time()+3600);
    User::$users[1]->active=false;fails(fn()=>$auth->handle(new FakeRequest($plain),fn()=>new FakeResponse()),403);User::$users[1]->active=true;
    $export=new AccountExport();$a=$export->export(User::$users[1],$t);$b=$export->export(User::$users[2],new AccessToken(2,['characters.read'],new Moment(time()+3600)));
    fails(fn()=>$export->export(User::$users[2],$t),403);
    check(count($a['characters'])===1&&$a['characters'][0]['id']==='95670155');check($b['characters'][0]['id']==='96190038');check(!str_contains(json_encode($a),$plain));
    CharacterAffiliation::$items['95670155']=(object)['corporation_id'=>98000001,'alliance_id'=>99000001,'updated_at'=>now()];$policy=new IntelPolicy();check($policy->allowed('95670155'));check(!$policy->allowed('0'));
    CharacterAffiliation::$items['96190038']=(object)['corporation_id'=>98000002,'alliance_id'=>99000002,'updated_at'=>now()];
    AllianceContact::$items=[(object)['alliance_id'=>99000001,'contact_type'=>'alliance','contact_id'=>99000002,'standing'=>5,'updated_at'=>now()]];check($policy->allowed('96190038'));
    AllianceContact::$items[]=(object)['alliance_id'=>99000001,'contact_type'=>'character','contact_id'=>96190038,'standing'=>-10,'updated_at'=>now()];check(!$policy->allowed('96190038'));
    AllianceContact::$items=[(object)['alliance_id'=>99000001,'contact_type'=>'alliance','contact_id'=>99000002,'standing'=>10,'updated_at'=>new Moment(time()-90000)]];check(!$policy->allowed('96190038'));
    $id='11111111-1111-4111-8111-111111111111';$payload=['format'=>3,'clientId'=>$id,'label'=>'Computer','senderPilotId'=>'95670155','sequence'=>1,'generatedAt'=>gmdate('Y-m-d\TH:i:s\Z'),'expiresAt'=>gmdate('Y-m-d\TH:i:s\Z',time()+3600),'tasks'=>[],'plans'=>[],'windows'=>[],'jobs'=>[],'intel'=>[],'market'=>[]];
    check(PeerPayload::clean($payload,$id,['95670155'],false)===$payload);
    fails(fn()=>PeerPayload::clean($payload,$id,['96190038'],false));
    $bad=$payload;$bad['intel']=[['id'=>'test']];fails(fn()=>PeerPayload::clean($bad,$id,['95670155'],false));
    $bad=$payload;$bad['tasks']=[['refresh_token'=>'fixture']];fails(fn()=>PeerPayload::clean($bad,$id,['95670155'],false));
    $bad=$payload;$bad['accountId']='other';fails(fn()=>PeerPayload::clean($bad,$id,['95670155'],false));
    $bad=$payload;$bad['expiresAt']=gmdate('Y-m-d\TH:i:s\Z',time()+90000);fails(fn()=>PeerPayload::clean($bad,$id,['95670155'],false));
    echo "Passed $checks contract checks\n";
}
