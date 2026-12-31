<?php
namespace EveWorkbench\Seat\Http;
use EveWorkbench\Seat\Services\AccountExport;
use EveWorkbench\Seat\Services\SnapshotExport;
use Illuminate\Http\Request;

final class ApiController
{
    public function meta() { return response()->json(['product'=>'eve-workbench-seat','protocol'=>1,'seatMajor'=>5,'version'=>'0.2.0'])->header('Cache-Control','no-store'); }
    public function account(Request $r,AccountExport $export) { return response()->json($export->export($r->attributes->get('workbench.user'),$r->attributes->get('workbench.token'))); }
    public function snapshots(Request $r,string $id,AccountExport $account,SnapshotExport $snapshots)
    {
        $token=$r->attributes->get('workbench.token'); abort_unless(in_array('snapshots.read',$token->scopes??[],true),403);
        $character=$account->characters($r->attributes->get('workbench.user'))->first(fn($c)=>(string)$c->character_id===$id);
        abort_unless($character,404); return response()->json($snapshots->export($character));
    }
}
