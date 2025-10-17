@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Alert</h2>
    
    <!-- Form Pencarian -->
    <div class="bg-white rounded-lg shadow overflow-hidden mb-6 p-4">
        <form action="{{ route('alerts.index') }}" method="GET" class="flex flex-wrap gap-4">
            <div class="flex-1 min-w-[200px]">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Cari</label>
                <input type="text" name="search" id="search" value="{{ $search ?? '' }}" placeholder="Cari judul atau pesan..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
            </div>
            
            <div class="w-full md:w-auto">
                <label for="severity" class="block text-sm font-medium text-gray-700 mb-1">Severity</label>
                <select name="severity" id="severity" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">Semua</option>
                    <option value="low" {{ isset($severity) && $severity === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ isset($severity) && $severity === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ isset($severity) && $severity === 'high' ? 'selected' : '' }}>High</option>
                    <option value="critical" {{ isset($severity) && $severity === 'critical' ? 'selected' : '' }}>Critical</option>
                </select>
            </div>
            
            <div class="w-full md:w-auto">
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="status" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">Semua</option>
                    <option value="open" {{ isset($status) && $status === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="resolved" {{ isset($status) && $status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
            </div>
            
            <div class="w-full md:w-auto">
                <label for="project" class="block text-sm font-medium text-gray-700 mb-1">Project</label>
                <select name="project" id="project" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                    <option value="">Semua</option>
                    @foreach($projects as $proj)
                        <option value="{{ $proj->id }}" {{ isset($project) && $project == $proj->id ? 'selected' : '' }}>{{ $proj->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="w-full md:w-auto self-end">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Cari
                </button>
                <a href="{{ route('alerts.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Reset
                </a>
            </div>
        </form>
    </div>
    
    <div class="bg-white rounded-lg shadow overflow-hidden">
        @if($alerts->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Project</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Severity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Resolved At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($alerts as $alert)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $alert->title }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $alert->project->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $alert->severity === 'critical' ? 'bg-red-100 text-red-800' : 
                                       ($alert->severity === 'high' ? 'bg-orange-100 text-orange-800' : 
                                        ($alert->severity === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800')) }}">
                                {{ ucfirst($alert->severity) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $alert->created_at->diffForHumans() }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $alert->is_resolved ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $alert->is_resolved ? 'Resolved' : 'Open' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $alert->resolved_at ? $alert->resolved_at->diffForHumans() : '-' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <a href="{{ route('alerts.show', $alert) }}" class="text-blue-600 hover:text-blue-900">View</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="p-6 text-center text-gray-500">
                No alerts found. Start by adding a new alert.
            </div>
        @endif
    </div>
</div>
@endsection