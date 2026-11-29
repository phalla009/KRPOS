<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('question');
            $table->longText('answer')->nullable();
            $table->json('tools_used')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        // Register the permission used by AiChatController (grant it to a role
        // from your existing "User Roles" screen).
        if (Schema::hasTable('permissions')
            && ! DB::table('permissions')->where('slug', 'ai-chat')->exists()) {
            DB::table('permissions')->insert([
                'permission_name' => 'AI Chat',
                'slug'            => 'ai-chat',
                'description'     => 'Ask the AI assistant about sales and stock',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_logs');
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('slug', 'ai-chat')->delete();
        }
    }
};
