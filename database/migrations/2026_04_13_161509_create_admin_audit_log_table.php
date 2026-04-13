<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admin_audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action');          // ban, unban, shadow_ban, hide_post, delete_post, delete_user, etc.
            $table->string('target_type');     // user | post | comment | category | tag
            $table->unsignedBigInteger('target_id');
            $table->string('target_label')->nullable(); // human-readable label e.g. "John Doe" or "Rice (Lagos)"
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_audit_log');
    }
};
