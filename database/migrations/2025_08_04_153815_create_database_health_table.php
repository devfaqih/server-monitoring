<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('database_healths', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->boolean('is_connected')->default(false);
            $table->float('response_time', 8, 2)->nullable();
            $table->integer('active_connections')->nullable();
            $table->integer('max_connections')->nullable();
            $table->string('database_size')->nullable();
            $table->json('slow_queries')->nullable();
            $table->string('version')->nullable();
            $table->float('cache_hit_ratio', 5, 2)->nullable();
            $table->json('table_sizes')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            
            $table->index(['project_id', 'checked_at']);
            $table->index(['is_connected', 'checked_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('database_healths');
    }
};