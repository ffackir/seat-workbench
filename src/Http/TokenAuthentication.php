<?php
namespace EveWorkbench\Seat\Http;
use Closure;
use EveWorkbench\Seat\Models\AccessToken;
use Seat\Web\Models\User;

final class TokenAuthentication
{
    public function handle($request, Closure $next)
    {
        abort_unless($request->isSecure(),426);
        $plain=$request->bearerToken();
        abort_unless(is_string($plain)&&preg_match('/^wb_[A-Za-z0-9_-]{43}$/D',$plain),401);
        $token=AccessToken::where('token_hash',hash('sha256',$plain))->first();
        abort_unless($token&&!$token->revoked_at&&(!$token->expires_at||$token->expires_at->isFuture()),401);
        $user=User::find($token->user_id); abort_unless($user&&$user->active,403);
        app(\EveWorkbench\Seat\Services\TokenCorporationGuard::class)->validate($user,$token);
        $request->attributes->set('workbench.user',$user); $request->attributes->set('workbench.token',$token);
        if(!$token->last_used_at||$token->last_used_at->lt(now()->subMinutes(5)))$token->update(['last_used_at'=>now()]);
        $response=$next($request); $response->headers->set('Cache-Control','no-store, private');
        return $response;
    }
}
