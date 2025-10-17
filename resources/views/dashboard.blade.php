@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Dashboard Overview</h2>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-server text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Projects</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total_projects'] }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Online</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['online_projects'] }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600">
                    <i class="fas fa-times-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Offline</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['offline_projects'] }}</p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                    <i class="fas fa-exclamation-triangle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Critical Alerts</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['critical_alerts'] }}</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Projects Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
    
        @foreach($projects as $project)
            @php
                $latestMetric = $project->latestServerMetric;
                $latestDbHealth = $project->databaseHealth->first();
                $isOnline = $latestMetric && $latestMetric->is_online;
            @endphp
            
            <div class="bg-white rounded-lg shadow hover:shadow-lg transition-shadow">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">{{ $project->name }}</h3>
                        <span class="px-2 py-1 text-xs rounded-full {{ $isOnline ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $isOnline ? 'Online' : 'Offline' }}
                        </span>
                    </div>
                    
                    <p class="text-sm text-gray-600 mb-4">{{ $project->description }}</p>
                    
                    @if($latestMetric)
                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">CPU:</span>
                                <span class="font-medium">{{ number_format($latestMetric->cpu_usage ?? 0, 1) }}%</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Memory:</span>
                                <span class="font-medium">{{ number_format($latestMetric->memory_usage_percentage ?? 0, 1) }}%</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Disk:</span>
                                <span class="font-medium">{{ number_format($latestMetric->disk_usage_percentage ?? 0, 1) }}%</span>
                            </div>
                        </div>
                    @endif
                    
                    <div class="flex justify-between items-center">
                        <span class="text-xs text-gray-500">
                            Last check: {{ $latestMetric ? $latestMetric->checked_at->diffForHumans() : 'Never' }}
                        </span>
                        <a href="{{ route('project.detail', $project) }}" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                            View Details →
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    
    @if($recentAlerts->count() > 0)
        <!-- Recent Alerts -->
        <div class="mt-8">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Alerts</h3>
            <div class="bg-white rounded-lg shadow">
                @foreach($recentAlerts as $alert)
                    <div class="p-4 border-b border-gray-200 last:border-b-0">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <span class="px-2 py-1 text-xs rounded-full mr-3 
                                    {{ $alert->severity === 'critical' ? 'bg-red-100 text-red-800' : 
                                       ($alert->severity === 'high' ? 'bg-orange-100 text-orange-800' : 
                                        ($alert->severity === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800')) }}">
                                    {{ ucfirst($alert->severity) }}
                                </span>
                                <div>
                                    <p class="font-medium text-gray-900">{{ $alert->title }}</p>
                                    <p class="text-sm text-gray-600">{{ $alert->project->name }} • {{ $alert->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <a href="{{ route('alerts.show', $alert) }}" class="text-blue-600 hover:text-blue-800 text-sm">
                                View
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection