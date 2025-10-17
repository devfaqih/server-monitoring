<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;

class ProjectController extends Controller
{
    /**
     * Display a listing of the projects.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // $projects = Project::all();

        $projects = Project::with('latestServerMetric','latestDatabaseHealth')->orderBy('id')->get();

        return view('projects.index', compact('projects'));
    }
    
    /**
     * Show the form for creating a new project.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('projects.create');
    }

    /**
     * Store a newly created project in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'server_ip' => 'required|string|max:255',
            'ssh_port' => 'required|integer',
            'ssh_username' => 'required|string|max:255',
            'ssh_password' => 'nullable|string|max:255',
            'ssh_private_key' => 'nullable|string',
            'vpn_config' => 'nullable|string',
            'database_host' => 'nullable|string|max:255',
            'database_port' => 'nullable|integer',
            'database_name' => 'nullable|string|max:255',
            'database_username' => 'nullable|string|max:255',
            'database_password' => 'nullable|string|max:255',
            'status' => 'required|string|in:active,inactive,maintenance',
            'monitoring_config' => 'nullable|array',
        ]);

        // Enkripsi password SSH dan database jika disediakan (menggunakan enkripsi dua arah)
        if (!empty($validated['ssh_password'])) {
            $validated['ssh_password'] = Crypt::encrypt($validated['ssh_password']);
        }

        if (!empty($validated['database_password'])) {
            $validated['database_password'] = Crypt::encrypt($validated['database_password']);
        }

        // Biarkan database yang menentukan ID (auto-increment)
        // Jangan mencoba menetapkan ID secara manual
        $project = new Project($validated);
        $project->save();

        return redirect()->route('projects.index')
            ->with('success', 'Project berhasil dibuat.');
    }
    
    /**
     * Display the specified project.
     *
     * @param  \App\Models\Project  $project
     * @return \Illuminate\Http\Response
     */
    public function show(Project $project)
    {
        return view('projects.show', compact('project'));
    }

    /**
     * Show the form for editing the specified project.
     *
     * @param  \App\Models\Project  $project
     * @return \Illuminate\Http\Response
     */
    public function edit(Project $project)
    {
        return view('projects.edit', compact('project'));
    }

    /**
     * Update the specified project in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Project  $project
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'server_ip' => 'required|string|max:255',
            'ssh_port' => 'required|integer',
            'ssh_username' => 'required|string|max:255',
            'ssh_password' => 'nullable|string|max:255',
            'ssh_private_key' => 'nullable|string',
            'vpn_config' => 'nullable|string',
            'database_host' => 'nullable|string|max:255',
            'database_port' => 'nullable|integer',
            'database_name' => 'nullable|string|max:255',
            'database_username' => 'nullable|string|max:255',
            'database_password' => 'nullable|string|max:255',
            'status' => 'required|string|in:active,inactive,maintenance',
            'monitoring_config' => 'nullable|array',
        ]);

        // Enkripsi password SSH dan database hanya jika disediakan
        if (!empty($validated['ssh_password'])) {
            $validated['ssh_password'] = Crypt::encrypt($validated['ssh_password']);
        } else {
            // Jika password tidak diubah, hapus dari array validated agar tidak diupdate
            unset($validated['ssh_password']);
        }

        if (!empty($validated['database_password'])) {
            $validated['database_password'] = Crypt::encrypt($validated['database_password']);
        } else {
            // Jika password tidak diubah, hapus dari array validated agar tidak diupdate
            unset($validated['database_password']);
        }

        $project->update($validated);

        return redirect()->route('projects.index')
            ->with('success', 'Project berhasil diperbarui.');
    }

    /**
     * Remove the specified project from storage.
     *
     * @param  \App\Models\Project  $project
     * @return \Illuminate\Http\Response
     */
    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project berhasil dihapus.');
    }

    /**
     * Run manual monitoring for specific project
     *
     * @param  \App\Models\Project  $project
     * @return \Illuminate\Http\Response
     */
    public function runManualMonitoring(Project $project)
    {
        try {
            // Jalankan command monitoring untuk project tertentu
            \Artisan::call('monitor:servers', [
                '--project' => [$project->id]
            ]);

            $output = \Artisan::output();
            
            return redirect()->back()
                ->with('success', 'Manual monitoring berhasil dijalankan untuk project: ' . $project->name)
                ->with('monitoring_output', $output);
                
        } catch (\Exception $e) {
            \Log::error('Manual monitoring failed for project ' . $project->id . ': ' . $e->getMessage());
            
            return redirect()->back()
                ->with('error', 'Gagal menjalankan manual monitoring: ' . $e->getMessage());
        }
    } 

}