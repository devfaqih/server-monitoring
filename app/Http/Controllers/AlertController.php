<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Alert;
use App\Models\Project;

class AlertController extends Controller
{

    public function index(Request $request)
    {
        $query = Alert::query();
        $search = $request->input('search');
        $severity = $request->input('severity');
        $status = $request->input('status');
        $project = $request->input('project');
        
        // Filter berdasarkan pencarian
        if ($search) {
            $query->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
        }
        
        // Filter berdasarkan severity
        if ($severity) {
            $query->where('severity', $severity);
        }
        
        // Filter berdasarkan status
        if ($status !== null) {
            $query->where('is_resolved', $status === 'resolved');
        }
        
        // Filter berdasarkan project
        if ($project) {
            $query->where('project_id', $project);
        }
        
        $alerts = $query->get();
        $projects = Project::all();
        
        return view('alerts.index', compact('alerts', 'projects', 'search', 'severity', 'status', 'project'));
    }
    
    public function show(Alert $alert)
    {
        return view('alerts.show', compact('alert'));
    }
    
    public function resolve(Alert $alert)
    {
        $alert->resolve();
        return redirect()->route('alerts.show', $alert)->with('success', 'Alert has been resolved.');
    }
}