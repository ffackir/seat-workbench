<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('workbench_tokens', function (Blueprint $t) {
            $t->uuid('id')->primary(); $t->unsignedInteger('user_id')->index();
            $t->string('label',80); $t->char('token_hash',64)->unique(); $t->json('scopes');
            $t->timestamp('expires_at')->index(); $t->timestamp('revoked_at')->nullable();
            $t->timestamp('last_used_at')->nullable(); $t->timestamps();
        });
        Schema::create('workbench_clients', function (Blueprint $t) {
            $t->bigIncrements('id'); $t->unsignedInteger('user_id')->index(); $t->uuid('client_id');
            $t->unsignedBigInteger('sequence'); $t->char('payload_hash',64); $t->longText('payload');
            $t->timestamp('expires_at')->index(); $t->timestamps(); $t->unique(['user_id','client_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('workbench_clients'); Schema::dropIfExists('workbench_tokens'); }
};
