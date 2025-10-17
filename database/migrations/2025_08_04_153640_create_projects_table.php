<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('server_ip');
            $table->integer('ssh_port')->default(22);
            $table->string('ssh_username');
            $table->text('ssh_private_key')->nullable();
            $table->string('ssh_password')->nullable();
            $table->string('vpn_config')->nullable();
            $table->string('database_host')->nullable();
            $table->integer('database_port')->nullable();
            $table->string('database_name')->nullable();
            $table->string('database_username')->nullable();
            $table->string('database_password')->nullable();
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active');
            $table->json('monitoring_config')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('projects');
    }
};