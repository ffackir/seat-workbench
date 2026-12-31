<?php
namespace EveWorkbench\Seat\Http;
use EveWorkbench\Seat\Models\AccessToken;
use Illuminate\Http\Request;
final class AdminTokenController
{
    public function index(Request $r)
    {
        abort_unless($r->user()?->active&&$r->user()->isAdmin(),403);
        return response()->view('workbench::admin-tokens',['tokens'=>AccessToken::latest()->paginate(50)])->header('Cache-Control','no-store, private');
    }
    public function revoke(Request $r,string $id)
    {
        abort_unless($r->user()?->active&&$r->user()->isAdmin(),403);
        $token=AccessToken::findOrFail($id);
        if(!$token->revoked_at)$token->update(['revoked_at'=>now(),'revocation_reason'=>'admin_revoked']);
        return redirect()->route('workbench.admin.tokens');
    }
}
