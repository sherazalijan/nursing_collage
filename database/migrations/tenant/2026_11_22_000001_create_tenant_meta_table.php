<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_meta', function (Blueprint $table) {
            $table->unsignedSmallInteger('id')->primary();
            $table->uuid('tenant_uuid')->unique();
            $table->string('college_name');
            $table->string('schema_version')->default('1.0.0');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_meta');
    }
};
