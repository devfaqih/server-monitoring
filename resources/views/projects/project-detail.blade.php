@extends('layouts.app')

@section('title', 'Project Detail - ' . $project->name)

@section('content')
<main class="container mx-auto py-8 px-4">
<div class="container-fluid">
    <!-- Project Header -->
    <div class="row">
        <!-- Header Halaman Proyek -->
        <div class="flex flex-col md:flex-row justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">{{ $project->name }}</h2>
            <div class="flex items-center space-x-4">
                
                <!-- Breadcrumb -->
                <ol class="flex items-center space-x-2 text-gray-500 text-sm">
                    <li><a href="#" class="hover:underline">Dashboard</a></li>
                    <li class="text-gray-400">/</li>
                    <li><a href="#" class="hover:underline">Projects</a></li>
                    <li class="text-gray-400">/</li>
                    <li class="text-blue-600 font-semibold">{{ $project->name }}</li>
                </ol>
            </div>
        </div>

    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
            <div class="flex">
                <div class="py-1">
                    <i class="fas fa-check-circle mr-2"></i>
                </div>
                <div>
                    <p class="font-bold">Success!</p>
                    <p class="text-sm">{{ session('success') }}</p>
                    @if(session('monitoring_output'))
                        <details class="mt-2">
                            <summary class="cursor-pointer text-sm font-medium">Lihat Output Monitoring</summary>
                            <pre class="mt-2 text-xs bg-gray-100 p-2 rounded overflow-x-auto">{{ session('monitoring_output') }}</pre>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
            <div class="flex">
                <div class="py-1">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                </div>
                <div>
                    <p class="font-bold">Error!</p>
                    <p class="text-sm">{{ session('error') }}</p>
                </div>
            </div>
        </div>
    @endif 

    <!-- Project Info Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-6 mb-8">
        <!-- Card status proyek -->
        <div class="bg-white rounded-xl shadow-md p-6 flex items-start space-x-4">
            <div class="card-icon-container flex-shrink-0 flex items-center justify-center rounded-xl bg-gray-100 text-green-500">
                <i class="fas fa-server text-2xl"></i>
            </div>
            <div class="flex-grow">
                <p class="text-sm text-gray-500 font-medium">Server Status</p>
                <h4 class="text-2xl font-bold text-gray-800">{{ $project->isOnline() ? 'Online' : 'Offline' }}</h4>
                <p class="text-muted mb-0">
                    <span class="badge badge-soft-{{ $project->isOnline() ? 'success' : 'danger' }}">
                        {{ $project->isOnline() ? 'Active' : 'Down' }}
                    </span>
                </p>
            </div>
            <!-- Manual Monitoring Button -->
            <form action="{{ route('projects.manual-monitoring', $project) }}" method="POST" class="inline">
                @csrf
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg shadow-sm transition duration-200 ease-in-out flex items-center space-x-2"
                        onclick="return confirm('Apakah Anda yakin ingin menjalankan manual monitoring untuk project ini?')">
                    <i class="fas fa-play text-sm"></i>
                    <span>Run Manual Monitoring</span>
                </button>
            </form>
        </div>
        
    </div>
        
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <!-- Melakukan loop untuk setiap server dan menampilkan metriknya -->
        @if ($metrics->isNotEmpty())
            @foreach ($metrics as $metric)
                <!-- Card untuk CPU Usage -->
                <div class="bg-white rounded-xl shadow-md p-6 flex items-start space-x-4">
                    <div class="flex-shrink-0 h-10 w-10 flex items-center justify-center bg-gray-100 text-green-500 rounded-full">
                        <i class="fas fa-microchip text-2xl"></i>
                    </div>
                    <div class="flex-grow">
                        <p class="text-sm text-gray-500 font-medium">CPU Usage (ID: {{ $metric->id }})</p>
                        <h4 class="text-2xl font-bold text-gray-800">{{ number_format($metric->cpu_usage, 1) }}%</h4>
                        <p class="text-xs text-gray-400 mt-1">
                        @if ($metric->cpu_usage > 70)
                            <span class="text-red-500 font-semibold mr-1">
                                <i class="fas fa-arrow-up mr-1"></i> High
                            </span>
                        @else
                            <span class="text-green-500 font-semibold mr-1">
                                <i class="fas fa-arrow-down mr-1"></i> Normal
                            </span>
                        @endif
                            <span>Terakhir diperbarui: {{ \Carbon\Carbon::parse($metric->updated_at)->diffForHumans() }}</span>
                        </p>
                    </div>
                </div>

                <!-- Contoh card untuk metrik Memory -->
                <div class="bg-white rounded-xl shadow-md p-6 flex items-start space-x-4">
                    <div class="flex-shrink-0 h-10 w-10 flex items-center justify-center bg-gray-100 text-indigo-500 rounded-full">
                        <i class="fas fa-database text-2xl"></i>
                    </div>
                    <div class="flex-grow">
                        <p class="text-sm text-gray-500 mb-1">Memory Usage (ID: {{ $metric->id }})</p>
                        @php
                            $memoryUsagePercent = ($metric->memory_total > 0) ? ($metric->memory_usage / $metric->memory_total) * 100 : 0;
                        @endphp
                        <h4 class="text-2xl font-semibold mb-1">{{ number_format($memoryUsagePercent, 1) }}%</h4>
                        <p class="text-xs text-gray-400">
                            <span class="text-{{ $memoryUsagePercent > 80 ? 'red' : 'green' }}-500 font-semibold mr-1">
                                <i class="fas fa-arrow-{{ $memoryUsagePercent > 80 ? 'up' : 'down' }} mr-1 align-middle"></i>
                            </span>
                            {{ number_format($metric->memory_usage, 1) }}GB / {{ number_format($metric->memory_total, 1) }}GB
                        </p>
                    </div>
                </div>

                <!-- Contoh card untuk metrik Disk -->
                <div class="bg-white rounded-xl shadow-md p-6 flex items-start space-x-4">
                    <div class="flex-shrink-0 h-10 w-10 flex items-center justify-center bg-gray-100 text-orange-500 rounded-full">
                        <i class="fas fa-hard-drive text-2xl"></i>
                    </div>
                    <div class="flex-grow">
                        <p class="text-sm text-gray-500 mb-1">Disk Usage (ID: {{ $metric->id }})</p>
                        @php
                            $diskUsagePercent = ($metric->disk_total > 0) ? ($metric->disk_usage / $metric->disk_total) * 100 : 0;
                        @endphp
                        <h4 class="text-2xl font-semibold text-{{ $diskUsagePercent > 80 ? 'red' : 'green' }}-600 mb-1">{{ number_format($diskUsagePercent, 1) }}%</h4>
                        <p class="text-xs text-gray-400">
                            <span class="text-{{ $diskUsagePercent > 80 ? 'red' : 'green' }}-500 font-semibold mr-1">
                                <i class="fas fa-arrow-{{ $diskUsagePercent > 80 ? 'up' : 'down' }} mr-1 align-middle"></i>
                            </span>
                            {{ number_format($metric->disk_usage, 1) }}GB / {{ number_format($metric->disk_total, 1) }}GB
                        </p>
                    </div>
                </div>

            @endforeach
        @else
            <div class="col-12">
                <p>Tidak ada data metrik server yang tersedia.</p>
            </div>
        @endif
    </div>

    <!-- Uptime Statistics -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h4 class="text-xl font-bold mb-4">Uptime Statistics</h4>
        <div class="grid grid-cols-1 md:grid-cols-3">
            <div class="text-center p-4">
                <h5 class="text-2xl font-bold">{{ number_format($uptimeStats['24h'], 1) }}%</h5>
                <p class="text-gray-500">24 Hours</p>
            </div>
            <div class="text-center p-4">
                <h5 class="text-2xl font-bold">{{ number_format($uptimeStats['7d'], 1) }}%</h5>
                <p class="text-gray-500">7 Days</p>
            </div>
            <div class="text-center p-4">
                <h5 class="text-2xl font-bold">{{ number_format($uptimeStats['30d'], 1) }}%</h5>
                <p class="text-gray-500">30 Days</p>
            </div>
        </div>
    </div>

    <!-- Project Details and Database Health -->
    <!--
    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Project Information</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-nowrap mb-0">
                            <tbody>
                                <tr>
                                    <th scope="row">Project Name:</th>
                                    <td>{{ $project->name }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Description:</th>
                                    <td>{{ $project->description ?? 'No description' }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Server IP:</th>
                                    <td>{{ $project->server_ip }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">SSH Port:</th>
                                    <td>{{ $project->ssh_port }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Database Host:</th>
                                    <td>{{ $project->database_host }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Database Port:</th>
                                    <td>{{ $project->database_port }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Status:</th>
                                    <td>
                                        <span class="badge badge-soft-{{ $project->status_color }}">
                                            {{ ucfirst($project->status) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Last Check:</th>
                                    <td>{{ $metrics->isNotEmpty() ? $metrics->last()->checked_at->format('d M Y, H:i:s') : 'Never' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0">Database Health</h4>
                </div>
                <div class="card-body">
                    @if(!$dbHealth)
                        <div class="d-flex align-items-center mb-3">
                            <div class="avatar-xs me-3">
                                <span class="avatar-title rounded-circle bg-{{ $dbHealth->status === 'healthy' ? 'success' : 'danger' }} text-white">
                                    <i class="ri-database-2-line"></i>
                                </span>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-0">{{ ucfirst($dbHealth->status) }}</h6>
                                <p class="text-muted mb-0">{{ \Carbon\Carbon::parse($dbHealth->checked_at)->diffForHumans() }}</p>
                            </div>
                        </div>
                        
                        @if($dbHealth->response_time)
                            <div class="mb-3">
                                <p class="text-muted mb-1">Response Time</p>
                                <h6 class="mb-0">{{ $dbHealth->response_time }}ms</h6>
                            </div>
                        @endif
                        
                        @if($dbHealth->error_message)
                            <div class="alert alert-danger" role="alert">
                                <strong>Error:</strong> {{ $dbHealth->error_message }}
                            </div>
                        @endif
                    @else
                        <div class="text-center">
                            <div class="avatar-md mx-auto mb-4">
                                <div class="avatar-title bg-light text-muted rounded-circle font-size-40">
                                    <i class="ri-database-2-line"></i>
                                </div>
                            </div>
                            <h5>No Database Health Data</h5>
                            <p class="text-muted">Database health check has not been performed yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    -->


    <!-- Project Details and Database Health -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <div class="col-span-2 bg-white rounded-lg shadow-md p-6">
            <h4 class="text-xl font-bold mb-4">Project Information</h4>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Project Name:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $project->name }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Description:</th>
                            <td class="px-6 py-4 text-sm text-gray-900">{{ $project->description ?? 'No description' }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Server IP:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $project->server_ip }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">SSH Port:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $project->ssh_port }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Database Host:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $project->database_host }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Database Port:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $project->database_port }}</td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Status:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <span class="badge badge-soft-{{ $project->status_color }}">
                                    {{ ucfirst($project->status) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium text-gray-500">Last Check:</th>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $metrics->isNotEmpty() ? $metrics->last()->checked_at->format('d M Y, H:i:s') : 'Never' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        @if($dbHealth->isNotEmpty())
        @foreach ($dbHealth as $dbHealth)
            <div class="bg-white rounded-lg shadow-md p-6">
                <h4 class="text-xl font-bold mb-4">Database Health</h4>
                <div class="flex items-center mb-4">
                    <div class="flex-shrink-0 h-8 w-8 flex items-center justify-center rounded-full bg-{{ $dbHealth->is_connected === true ? 'green' : 'red' }}-500 text-white mr-3">
                        <i class="ri-database-2-line"></i>
                    </div>
                    <div class="flex-grow">
                        <h6 class="text-base font-semibold">Healthy</h6>
                        <p class="text-sm text-gray-500">{{ \Carbon\Carbon::parse($dbHealth->checked_at)->diffForHumans() }}</p>
                    </div>
                </div>

                @if($dbHealth->response_time)
                    <div class="mb-3">
                        <p class="text-muted mb-1">Response Time</p>
                        <h6 class="mb-0">{{ $dbHealth->response_time }}ms</h6>
                    </div>
                @endif
            </div>
        @endforeach
        @else
            <div class="text-center">
                <div class="avatar-md mx-auto mb-4">
                    <div class="avatar-title bg-light text-muted rounded-circle font-size-40">
                        <i class="ri-database-2-line"></i>
                    </div>
                </div>
                <h5>No Database Health Data</h5>
                <p class="text-muted">Database health check has not been performed yet.</p>
            </div>
        @endif
    </div>

    <!-- Recent Alerts -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h4 class="text-xl font-bold mb-4">Recent Alerts</h4>
        <div class="overflow-x-auto">
            @if($alerts->count() > 0)
            <div class="table-responsive">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Severity</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($alerts as $alert)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <i class="{{ $alert->type_icon }} text-{{ $alert->severity_color }}500 me-2"></i>
                                    {{ ucfirst(str_replace('_', ' ', $alert->type)) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <span class="badge badge-soft-{{ $alert->severity_color }}">
                                        {{ ucfirst($alert->severity) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $alert->title }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ Str::limit($alert->message, 50) }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    @if($alert->is_resolved)
                                        <span class="badge badge-soft-success">Resolved</span>
                                    @else
                                        <span class="badge badge-soft-warning">Active</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $alert->created_at->format('d M Y, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <div class="text-center">
                    <div class="avatar-md mx-auto mb-4">
                        <div class="avatar-title bg-light text-muted rounded-circle font-size-40">
                            <i class="ri-notification-line"></i>
                        </div>
                    </div>
                    <h5>No Alerts</h5>
                    <p class="text-muted">No alerts have been generated for this project.</p>
                </div>
            @endif
        </div>
    </div>



</div>
</main>
@endsection

@section('script')
<script>
    // Auto refresh page every 30 seconds
    setTimeout(function(){
        location.reload();
    }, 30000);
</script>
@endsection
