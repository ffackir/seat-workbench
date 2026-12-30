<?php
namespace EveWorkbench\Seat\Http;
use EveWorkbench\Seat\Models\AccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class TokenController
{
    public function index(Request $r)
    {
        abort_unless($r->user()->active,403);
        return response()->view('workbench::tokens',['tokens'=>AccessToken::where('user_id',$r->user()->getKey())->latest()->get(),'plain'=>null])->header('Cache-Control','no-store, private');
    }
    public function create(Request $r)
    {
        abort_unless($r->isSecure(),426); abort_unless($r->user()->active,403);
        $v=$r->validate(['label'=>'required|string|max:80','consent'=>'accepted','data'=>'nullable|accepted','work'=>'nullable|accepted','intel'=>'nullable|accepted']);
        abort_if(AccessToken::where('user_id',$r->user()->getKey())->whereNull('revoked_at')->where('expires_at','>',now())->count()>=20,422);
        $plain='wb_'.rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'='); $scopes=['characters.read'];
        if($r->boolean('data'))$scopes[]='snapshots.read';
        if($r->boolean('work')&&config('workbench.shared_work'))$scopes[]='work.sync';
        if($r->boolean('intel')&&config('workbench.intel_alliance_id'))$scopes[]='intel.sync';
        AccessToken::create(['id'=>(string)Str::uuid(),'user_id'=>$r->user()->getKey(),'label'=>$v['label'],
            'token_hash'=>hash('sha256',$plain),'scopes'=>$scopes,'expires_at'=>now()->addDays((int)config('workbench.token_days'))]);
        return response()->view('workbench::tokens',['tokens'=>AccessToken::where('user_id',$r->user()->getKey())->latest()->get(),'plain'=>$plain])->header('Cache-Control','no-store, private');
    }
    public function revoke(Request $r,string $id)
    {
        abort_unless($r->user()->active,403); $token=AccessToken::where('user_id',$r->user()->getKey())->findOrFail($id);
        $token->update(['revoked_at'=>now()]); return redirect()->route('workbench.tokens');
    }
}
