@extends('layouts.app')

@section('content')
<div class="mb-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-bold text-gray-800">Alert Detail</h2>
        <div class="flex space-x-2">
            <a href="{{ route('alerts.index') }}" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
            @if(!$alert->is_resolved)
            <form action="{{ route('alerts.resolve', $alert) }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600">
                    <i class="fas fa-check mr-1"></i> Resolve
                </button>
            </form>
            @endif
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow overflow-hidden p-6">
        <div class="flex items-center mb-4">
            <span class="mr-2 text-2xl">
                <i class="{{ $alert->typeIcon }}"></i>
            </span>
            <h3 class="text-xl font-semibold">{{ $alert->title }}</h3>
            <span class="ml-auto px-3 py-1 text-sm font-semibold rounded-full {{ $alert->severity === 'critical' ? 'bg-red-100 text-red-800' : 
                                       ($alert->severity === 'high' ? 'bg-orange-100 text-orange-800' : 
                                        ($alert->severity === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800')) }}">
                {{ ucfirst($alert->severity) }}
            </span>
        </div>
        
        <div class="border-t border-gray-200 pt-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <p class="text-sm text-gray-600">Project</p>
                    <p class="font-medium">{{ $alert->project->name }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Type</p>
                    <p class="font-medium">{{ ucfirst(str_replace('_', ' ', $alert->type)) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Created</p>
                    <p class="font-medium">{{ $alert->created_at->format('M d, Y H:i:s') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Status</p>
                    <p class="font-medium">
                        @if($alert->is_resolved)
                            <span class="text-green-600">Resolved ({{ $alert->resolved_at->format('M d, Y H:i:s') }})</span>
                        @else
                            <span class="text-red-600">Unresolved</span>
                        @endif
                    </p>
                </div>
            </div>
            
            <div class="mb-4">
                <p class="text-sm text-gray-600 mb-1">Message</p>
                <div class="p-3 bg-gray-50 rounded">
                    <p>{{ $alert->message }}</p>
                </div>
            </div>
            
            @if($alert->metadata && count($alert->metadata) > 0)
            <div>
                <p class="text-sm text-gray-600 mb-1">Additional Data</p>
                <div class="p-3 bg-gray-50 rounded overflow-x-auto">
                    <pre class="text-sm">{{ json_encode($alert->metadata, JSON_PRETTY_PRINT) }}</pre>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection