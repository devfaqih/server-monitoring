<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company . ' Server',
            'description' => $this->faker->sentence(),
            'server_ip' => $this->faker->localIpv4(),
            'ssh_port' => $this->faker->randomElement([22, 2222, 2200]),
            'ssh_username' => $this->faker->userName(),
            'database_host' => $this->faker->localIpv4(),
            'database_port' => $this->faker->randomElement([3306, 5432, 1521]),
            'database_name' => $this->faker->slug() . '_db',
            'database_username' => $this->faker->userName(),
            'status' => $this->faker->randomElement(['active', 'inactive', 'maintenance']),
            'monitoring_config' => [
                'check_interval' => $this->faker->randomElement([30, 60, 120, 300]),
                'cpu_threshold' => $this->faker->numberBetween(70, 90),
                'memory_threshold' => $this->faker->numberBetween(75, 90),
                'disk_threshold' => $this->faker->numberBetween(80, 95),
                'response_time_threshold' => $this->faker->numberBetween(3000, 10000),
            ],
        ];
    }
}