@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Edit Project: {{ $project->name }}</h2>
    
    <div class="bg-white rounded-lg shadow overflow-hidden p-6">
        <form action="{{ route('projects.update', $project) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Informasi Dasar -->
                <div class="col-span-2">
                    <h3 class="text-lg font-medium text-gray-700 mb-3">Informasi Dasar</h3>
                </div>
                
                <div class="mb-4">
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Project <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name', $project->name) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" required>
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                    <select name="status" id="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" required>
                        <option value="active" {{ old('status', $project->status) == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $project->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="maintenance" {{ old('status', $project->status) == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    </select>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" id="description" rows="3" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">{{ old('description', $project->description) }}</textarea>
                    @error('description')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <!-- Informasi Server -->
                <div class="col-span-2 mt-4">
                    <h3 class="text-lg font-medium text-gray-700 mb-3">Informasi Server</h3>
                </div>
                
                <div class="mb-4">
                    <label for="server_ip" class="block text-sm font-medium text-gray-700 mb-1">IP Server <span class="text-red-500">*</span></label>
                    <input type="text" name="server_ip" id="server_ip" value="{{ old('server_ip', $project->server_ip) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" required>
                    @error('server_ip')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="ssh_port" class="block text-sm font-medium text-gray-700 mb-1">Port SSH <span class="text-red-500">*</span></label>
                    <input type="number" name="ssh_port" id="ssh_port" value="{{ old('ssh_port', $project->ssh_port) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" required>
                    @error('ssh_port')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="ssh_username" class="block text-sm font-medium text-gray-700 mb-1">Username SSH <span class="text-red-500">*</span></label>
                    <input type="text" name="ssh_username" id="ssh_username" value="{{ old('ssh_username', $project->ssh_username) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" required>
                    @error('ssh_username')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="ssh_password" class="block text-sm font-medium text-gray-700 mb-1">Password SSH</label>
                    <input type="password" name="ssh_password" id="ssh_password" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika tidak ingin mengubah password</p>
                    @error('ssh_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="col-span-2">
                    <label for="ssh_private_key" class="block text-sm font-medium text-gray-700 mb-1">SSH Private Key</label>
                    <textarea name="ssh_private_key" id="ssh_private_key" rows="3" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50 font-mono text-sm">{{ old('ssh_private_key', $project->ssh_private_key) }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika menggunakan password</p>
                    @error('ssh_private_key')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="col-span-2">
                    <label for="vpn_config" class="block text-sm font-medium text-gray-700 mb-1">Konfigurasi VPN</label>
                    <textarea name="vpn_config" id="vpn_config" rows="3" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50 font-mono text-sm">{{ old('vpn_config', $project->vpn_config) }}</textarea>
                    <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika tidak menggunakan VPN</p>
                    @error('vpn_config')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <!-- Informasi Database -->
                <div class="col-span-2 mt-4">
                    <h3 class="text-lg font-medium text-gray-700 mb-3">Informasi Database</h3>
                </div>
                
                <div class="mb-4">
                    <label for="database_host" class="block text-sm font-medium text-gray-700 mb-1">Host Database</label>
                    <input type="text" name="database_host" id="database_host" value="{{ old('database_host', $project->database_host) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    @error('database_host')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="database_port" class="block text-sm font-medium text-gray-700 mb-1">Port Database</label>
                    <input type="number" name="database_port" id="database_port" value="{{ old('database_port', $project->database_port) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    @error('database_port')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="database_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Database</label>
                    <input type="text" name="database_name" id="database_name" value="{{ old('database_name', $project->database_name) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    @error('database_name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="database_username" class="block text-sm font-medium text-gray-700 mb-1">Username Database</label>
                    <input type="text" name="database_username" id="database_username" value="{{ old('database_username', $project->database_username) }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    @error('database_username')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="mb-4">
                    <label for="database_password" class="block text-sm font-medium text-gray-700 mb-1">Password Database</label>
                    <input type="password" name="database_password" id="database_password" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    <p class="text-xs text-gray-500 mt-1">Biarkan kosong jika tidak ingin mengubah password</p>
                    @error('database_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            
            <div class="mt-6 flex items-center justify-end">
                <a href="{{ route('projects.index') }}" class="text-gray-600 hover:text-gray-900 mr-4">Batal</a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    Perbarui Project
                </button>
            </div>
        </form>
    </div>
</div>
@endsection