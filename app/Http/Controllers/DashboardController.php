<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ServerMetric;
use App\Models\DatabaseHealth;
use App\Models\Alert;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Ambil semua proyek aktif untuk tampilan.
        //    Eager loading ini akan memuat metrik server dan kesehatan database terbaru
        //    untuk setiap proyek yang aktif, tanpa memfilter berdasarkan status online.
        // $projects = Project::where('status', 'active')
        //     ->with(['serverMetrics', 'databaseHealth'])
        //     ->limit(10)
        //     ->get();
        // dd($projects);

        $projects = Project::with('latestServerMetric','latestDatabaseHealth')->where('status', 'active')->get();

        // dd($projects);
        // 2. Hitung total proyek yang aktif.
        $totalProjects = Project::where('status', 'active')->count();
        
        // 3. Hitung jumlah proyek yang "Online" menggunakan query yang terpisah dan terfokus.
        //    Ini memastikan perhitungan akurat, terlepas dari data eager-loaded.
        //    Langkah pertama: Temukan metrik terbaru untuk setiap proyek.
        $latestMetricsIds = ServerMetric::select(DB::raw('MAX(id) as id'))
            ->groupBy('project_id')
            ->pluck('id');
        //    Langkah kedua: Hitung jumlah metrik terbaru yang is_online bernilai true.
        $onlineProjects = ServerMetric::whereIn('id', $latestMetricsIds)
            ->where('is_online', true)
            ->count();

        // 4. Hitung jumlah critical alerts yang belum diselesaikan.
        $criticalAlerts = Alert::where('severity', 'critical')
            ->where('is_resolved', false)
            ->count();
            
        // 5. Ambil 10 alerts terbaru yang belum diselesaikan, dengan memuat relasi proyek.
        $recentAlerts = Alert::with('project')
            ->where('is_resolved', false)
            ->latest()
            ->limit(10)
            ->get();

        // 6. Siapkan array statistik untuk ditampilkan di dashboard.
        $stats = [
            'total_projects' => $totalProjects,
            'online_projects' => $onlineProjects,
            'offline_projects' => $totalProjects - $onlineProjects,
            'uptime_percentage' => $totalProjects > 0 ? round(($onlineProjects / $totalProjects) * 100, 2) : 0,
            'critical_alerts' => $criticalAlerts
        ];
        // dd($projects);
        // 7. Kembalikan view dashboard dengan data yang sudah disiapkan.
        return view('dashboard', compact('projects', 'stats', 'recentAlerts'));
    }

    public function projectDetail(Project $project)
    {
        $metrics = $project->serverMetrics()
            ->orderBy('checked_at', 'desc')
            ->limit(5) // Last 48 data points (4 hours if monitoring every 5 minutes)
            ->get();

        $dbHealth = $project->databaseHealth()
            ->orderBy('checked_at', 'desc')
            ->limit(1)
            ->get();
            
        $alerts = $project->alerts()
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
            
        $uptimeStats = [
            '24h' => $project->getUptimePercentage(1),
            '7d' => $project->getUptimePercentage(7),
            '30d' => $project->getUptimePercentage(30)
        ];
// dd($dbHealth);
        return view('projects.project-detail', compact('project', 'metrics', 'dbHealth', 'alerts', 'uptimeStats'));
    }
    
    public function metricsChart(Project $project, Request $request)
    {
        $hours = $request->get('hours', 24);
        $startTime = Carbon::now()->subHours($hours);
        
        $metrics = $project->serverMetrics()
            ->where('checked_at', '>=', $startTime)
            ->orderBy('checked_at')
            ->get();
            
        $chartData = [
            'labels' => $metrics->pluck('checked_at')->map(fn($date) => $date->format('H:i')),
            'datasets' => [
                [
                    'label' => 'CPU Usage (%)',
                    'data' => $metrics->pluck('cpu_usage'),
                    'borderColor' => 'rgb(255, 99, 132)',
                    'backgroundColor' => 'rgba(255, 99, 132, 0.2)',
                ],
                [
                    'label' => 'Memory Usage (%)',
                    'data' => $metrics->map(fn($m) => $m->memory_usage_percentage),
                    'borderColor' => 'rgb(54, 162, 235)',
                    'backgroundColor' => 'rgba(54, 162, 235, 0.2)',
                ],
                [
                    'label' => 'Disk Usage (%)',
                    'data' => $metrics->map(fn($m) => $m->disk_usage_percentage),
                    'borderColor' => 'rgb(255, 205, 86)',
                    'backgroundColor' => 'rgba(255, 205, 86, 0.2)',
                ]
            ]
        ];
        
        return response()->json($chartData);
    }
}