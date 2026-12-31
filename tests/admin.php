<?php
namespace {
 function abort_unless($v,$s){if(!$v)throw new \RuntimeException('denied',$s);}
 function now(){return 'now';}
 function redirect(){return new class{public function route($r){return $r;}};}
 final class Actor{public function __construct(public bool $active=true,private bool $admin=false){}public function isAdmin(){return $this->admin;}}
}
namespace Illuminate\Http {final class Request{public function __construct(private $actor){}public function user(){return $this->actor;}}}
namespace EveWorkbench\Seat\Models {
 final class AccessToken{
  public static $token;public static int $lookups=0;public $revoked_at=null;public $revocation_reason=null;
  public static function findOrFail($id){self::$lookups++;return self::$token;}
  public function update($v){foreach($v as $k=>$x)$this->$k=$x;}
 }
}
namespace {
 require __DIR__.'/../src/Http/AdminTokenController.php';
 use EveWorkbench\Seat\Http\AdminTokenController;
 use EveWorkbench\Seat\Models\AccessToken;
 use Illuminate\Http\Request;
 $checks=0;function check($v){global $checks;$checks++;if(!$v)throw new \RuntimeException('check '.$checks);}
 function denied($fn){try{$fn();}catch(\Throwable $e){check($e->getCode()===403);return;}throw new \RuntimeException('expected rejection');}
 $c=new AdminTokenController();AccessToken::$token=new AccessToken();
 foreach([null,new Actor(),new Actor(false,true)] as $actor){denied(fn()=>$c->index(new Request($actor)));denied(fn()=>$c->revoke(new Request($actor),'token'));}
 check(AccessToken::$lookups===0);check($c->revoke(new Request(new Actor(true,true)),'token')==='workbench.admin.tokens');check(AccessToken::$token->revocation_reason==='admin_revoked');
 echo "Passed $checks admin access checks\n";
}
