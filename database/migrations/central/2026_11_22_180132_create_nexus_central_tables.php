
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colleges', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('is_demo')->default(false);
            $table->string('timezone')->default('Asia/Karachi');
            $table->string('locale')->default('en');
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenant_databases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->unique()
                ->constrained()->cascadeOnDelete();
            $table->string('cluster')->default('default');
            $table->string('database_name')->unique();
            $table->string('role_name')->unique();
            $table->text('encrypted_credentials')->nullable();
            $table->string('schema_version')->nullable();
            $table->string('status')->default('provisioning');
            $table->timestamps();
        });

        Schema::create('college_domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')
                ->constrained()->cascadeOnDelete();
            $table->string('hostname')->unique();
            $table->string('type')->default('subdomain');
            $table->string('verification_token')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('tls_status')->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('provisioning_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')
                ->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->string('current_step')->nullable();
            $table->json('completed_steps')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')
                ->constrained()->cascadeOnDelete();
            $table->string('plan_name');
            $table->string('status')->default('trial');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plan_entitlements', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->string('feature_key');
            $table->json('feature_value')->nullable();
            $table->unique(['plan_name', 'feature_key']);
        });

        Schema::create('college_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')
                ->constrained()->cascadeOnDelete();
            $table->string('feature_key');
            $table->json('feature_value')->nullable();
            $table->unique(['college_id', 'feature_key']);
        });

        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('mfa_enabled')->default(false);
            $table->text('mfa_secret')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('support_access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')
                ->constrained('super_admins');
            $table->string('reason');
            $table->json('scope');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('actor_type')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->uuid('request_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('support_access_grants');
        Schema::dropIfExists('super_admins');
        Schema::dropIfExists('college_entitlements');
        Schema::dropIfExists('plan_entitlements');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('provisioning_jobs');
        Schema::dropIfExists('college_domains');
        Schema::dropIfExists('tenant_databases');
        Schema::dropIfExists('colleges');
    }
};
