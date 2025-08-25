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
        Schema::create('zoho_crm_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('user_mail')->unique();
            $table->string('client_id');
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestamp('expires_in');
            $table->timestamps();
            
            $table->index(['user_mail', 'client_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zoho_crm_tokens');
    }
};
