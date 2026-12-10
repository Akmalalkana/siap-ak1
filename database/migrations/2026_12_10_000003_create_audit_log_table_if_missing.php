<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_log')) {
            Schema::create('audit_log', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->dateTime('created_at')->index();
                $table->integer('user_id')->nullable()->index();
                $table->string('username', 100)->nullable();
                $table->string('ip_address', 45);
                $table->string('action', 50);
                $table->string('entity', 50)->nullable();
                $table->integer('entity_id')->nullable();
                $table->string('detail', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
    }
};
