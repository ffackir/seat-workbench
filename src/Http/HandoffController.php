<?php
namespace EveWorkbench\Seat\Http;
use EveWorkbench\Seat\Models\AccessToken;
use EveWorkbench\Seat\Services\TokenCorporationGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};
use Seat\Web\Models\User;
final class HandoffController
{
    public static function issue(AccessToken $token,string $plain): string
    {
        $code=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        DB::table('workbench_handoffs')->where('expires_at','<',now())->delete();
        DB::table('workbench_handoffs')->insert(['code_hash'=>hash('sha256',$code),'token_id'=>$token->id,'encrypted_token'=>Crypt::encryptString($plain),'expires_at'=>now()->addMinutes(2),'created_at'=>now(),'updated_at'=>now()]);
        $data=rtrim(strtr(base64_encode(json_encode(['site'=>rtrim(config('app.url'),'/'),'code'=>$code],JSON_THROW_ON_ERROR)),'+/','-_'),'=');
        return 'http://127.0.0.1:8431/#seat-connect='.$data;
    }
    public function redeem(Request $r)
    {
        abort_unless($r->isSecure(),426);$v=$r->validate(['code'=>'required|string|regex:/^[A-Za-z0-9_-]{43}$/D']);
        $check=DB::table('workbench_handoffs')->where('code_hash',hash('sha256',$v['code']))->first();
        abort_unless($check&&!$check->redeemed_at&&strtotime($check->expires_at)>time(),401);
        $checkedToken=AccessToken::find($check->token_id);abort_unless($checkedToken&&!$checkedToken->revoked_at,401);
        $checkedUser=User::find($checkedToken->user_id);abort_unless($checkedUser?->active,403);
        app(TokenCorporationGuard::class)->validate($checkedUser,$checkedToken);
        $plain=DB::transaction(function()use($v){
            $q=DB::table('workbench_handoffs')->where('code_hash',hash('sha256',$v['code']));$row=$q->lockForUpdate()->first();
            abort_unless($row&&!$row->redeemed_at&&strtotime($row->expires_at)>time(),401);
            $token=AccessToken::find($row->token_id);abort_unless($token&&!$token->revoked_at&&(!$token->expires_at||$token->expires_at->isFuture()),401);
            $plain=Crypt::decryptString($row->encrypted_token);
            $q->update(['redeemed_at'=>now(),'encrypted_token'=>'','updated_at'=>now()]);return $plain;
        });
        return response()->json(['protocol'=>1,'token'=>$plain])->header('Cache-Control','no-store, private');
    }
}
