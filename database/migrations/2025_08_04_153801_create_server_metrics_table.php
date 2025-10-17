<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->boolean('is_online')->default(false);
            $table->float('cpu_usage', 5, 2)->nullable();
            $table->float('memory_usage', 10, 2)->nullable();
            $table->float('memory_total', 10, 2)->nullable();
            $table->float('disk_usage', 10, 2)->nullable();
            $table->float('disk_total', 10, 2)->nullable();
            $table->json('network_traffic')->nullable();
            $table->float('load_average', 5, 2)->nullable();
            $table->integer('uptime')->nullable();
            $table->integer('process_count')->nullable();
            $table->json('top_processes')->nullable();
            $table->float('response_time', 8, 2)->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            
            $table->index(['project_id', 'checked_at']);
            $table->index(['is_online', 'checked_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('server_metrics');
    }
};