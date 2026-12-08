<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bảng có thể đã được tạo thủ công trên môi trường cũ.
        if (Schema::hasTable('Mindigo_id_tokens')) {
            return;
        }

        Schema::create('Mindigo_id_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('token', 64)->index();
            $table->string('otp', 6)->nullable();
            $table->string('type', 20);
            $table->boolean('used')->default(false);
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['email', 'type', 'used']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Mindigo_id_tokens');
    }
};
