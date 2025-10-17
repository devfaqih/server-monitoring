<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Server Monitoring Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
wkwkwkwkkkwkwkwk
<body class="bg-gray-100">
    <nav class="bg-blue-600 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">
                <i class="fas fa-server mr-2"></i>
                Server Monitoring
            </h1>
            <div class="space-x-4">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-200">
                    <i class="fas fa-tachometer-alt mr-1"></i> Dashboard
                </a>
                <a href="{{ route('projects.index') }}" class="hover:text-blue-200">
                    <i class="fas fa-project-diagram mr-1"></i> Projects
                </a>
                <a href="{{ route('alerts.index') }}" class="hover:text-blue-200">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Alerts
                </a>
            </div>
        </div>
    </nav>

    <main class="container mx-auto py-6 px-4">
        @yield('content')
    </main>

    <script>
        // Auto refresh every 5 minutes
        setTimeout(() => {
            window.location.reload();
        }, 300000);
    </script>
</body>
</html>