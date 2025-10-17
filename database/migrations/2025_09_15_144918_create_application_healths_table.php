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
        Schema::create('application_healths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->boolean('is_web_accessible');
            $table->integer('http_status_code')->nullable();
            $table->decimal('response_time_ms', 8, 2)->nullable();
            $table->boolean('web_server_running')->default(false);
            $table->string('web_server_type')->nullable();
            $table->text('web_server_errors')->nullable();
            $table->json('services_status')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('application_healths');
    }
};
