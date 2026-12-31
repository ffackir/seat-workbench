<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void
    {
        // SeAT uses MySQL/MariaDB. Avoid DBAL timestamp introspection incompatibility.
        if(DB::getDriverName()!=='mysql')throw new RuntimeException('Workbench requires the SeAT MySQL/MariaDB database');
        DB::statement('ALTER TABLE workbench_tokens MODIFY COLUMN expires_at TIMESTAMP NULL DEFAULT NULL');
        Schema::table('workbench_tokens',function(Blueprint $t){
            $t->unsignedBigInteger('pilot_id')->nullable()->index();
            $t->unsignedBigInteger('corporation_id')->nullable();
            $t->string('revocation_reason',80)->nullable();
        });
        Schema::table('workbench_clients',function(Blueprint $t){$t->uuid('token_id')->nullable()->index();$t->unsignedBigInteger('intel_alliance_id')->nullable()->index();});
        Schema::create('workbench_invitations',function(Blueprint $t){
            $t->uuid('id')->primary();$t->unsignedInteger('owner_user_id')->index();$t->unsignedInteger('recipient_user_id')->index();
            $t->unsignedBigInteger('owner_pilot_id');$t->unsignedBigInteger('recipient_pilot_id');$t->string('scope',20);
            $t->string('title',160);$t->json('task_ids');$t->json('plan_ids');$t->string('status',20)->default('pending');$t->char('fingerprint',64)->unique();$t->timestamps();
        });
        Schema::create('workbench_handoffs',function(Blueprint $t){$t->char('code_hash',64)->primary();$t->uuid('token_id')->index();$t->text('encrypted_token');$t->timestamp('expires_at')->index();$t->timestamp('redeemed_at')->nullable();$t->timestamps();});
    }
    public function down(): void
    {
        // Keep nullable expiry for existing indefinite tokens during code rollback.
        Schema::table('workbench_tokens',fn(Blueprint $t)=>$t->dropColumn(['pilot_id','corporation_id','revocation_reason']));
        Schema::table('workbench_clients',fn(Blueprint $t)=>$t->dropColumn(['token_id','intel_alliance_id']));
        Schema::dropIfExists('workbench_invitations');Schema::dropIfExists('workbench_handoffs');
    }
};
