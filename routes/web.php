<?php
use Illuminate\Support\Facades\Route;
use EveWorkbench\Seat\Http\{ApiController,TokenController,TokenAuthentication,RelayController,AdminTokenController,InvitationController,HandoffController};

Route::prefix('workbench')->group(function(){
    Route::middleware(['web','auth'])->group(function(){
        Route::get('tokens',[TokenController::class,'index'])->name('workbench.tokens');
        Route::post('tokens',[TokenController::class,'create'])->middleware('throttle:10,1')->name('workbench.tokens.create');
        Route::post('tokens/{id}/revoke',[TokenController::class,'revoke'])->name('workbench.tokens.revoke');
        Route::get('admin/tokens',[AdminTokenController::class,'index'])->name('workbench.admin.tokens');
        Route::post('admin/tokens/{id}/revoke',[AdminTokenController::class,'revoke'])->middleware('throttle:30,1')->name('workbench.admin.tokens.revoke');
        Route::get('invitations',[InvitationController::class,'index'])->name('workbench.invitations');
        Route::post('invitations',[InvitationController::class,'create'])->middleware('throttle:10,1')->name('workbench.invitations.create');
        Route::post('invitations/{id}',[InvitationController::class,'respond'])->middleware('throttle:30,1')->name('workbench.invitations.respond');
    });
    Route::prefix('api/v1')->middleware('throttle:120,1')->group(function(){
        Route::get('meta',[ApiController::class,'meta']);
        Route::post('handoff',[HandoffController::class,'redeem'])->middleware('throttle:10,1');
        Route::middleware(TokenAuthentication::class)->group(function(){
            Route::get('account',[ApiController::class,'account']);
            Route::get('characters/{id}/snapshots',[ApiController::class,'snapshots'])->where('id','[1-9][0-9]{0,19}');
            Route::put('clients/{clientId}',[RelayController::class,'exchange'])->where('clientId','[a-f0-9-]{36}');
        });
    });
});
