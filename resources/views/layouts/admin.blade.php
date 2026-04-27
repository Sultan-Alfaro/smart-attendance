<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1024"> <title>@yield('title', 'Admin Dashboard') - Smart Attendance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    </head>
<body class="bg-gray-100 font-sans min-w-[1024px] overflow-x-auto"> <div class="flex h-screen overflow-hidden">
        
        <aside class="w-64 bg-gray-900 text-white flex flex-col">
            <div class="flex items-center justify-center h-20 border-b border-gray-800">
                <h1 class="text-2xl font-bold text-green-400">Smart<span class="text-white">Admin</span></h1>
            </div>
            <nav class="flex-1 px-4 py-6 space-y-2">
                <a href="#" class="block px-4 py-3 rounded hover:bg-gray-800 transition">📊 Dashboard</a>
                <a href="#" class="block px-4 py-3 rounded hover:bg-gray-800 transition">👥 Manajemen User</a>
                <a href="#" class="block px-4 py-3 rounded hover:bg-gray-800 transition">📅 Jadwal Absen</a>
                <a href="#" class="block px-4 py-3 rounded hover:bg-gray-800 transition">📜 Log Aktivitas</a>
            </nav>
            <div class="p-4 border-t border-gray-800">
                <a href="#" class="block px-4 py-2 text-center bg-red-600 hover:bg-red-700 rounded transition">🚪 Logout</a>
            </div>
        </aside>

        <main class="flex-1 flex flex-col relative overflow-y-auto">
            
            <header class="h-20 bg-white shadow flex items-center px-8 justify-between">
                <h2 class="text-xl font-semibold text-gray-800">@yield('header_title', 'Dashboard')</h2>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-600 font-medium">Halo, Administrator</span>
                    <div class="w-10 h-10 rounded-full bg-green-500 flex items-center justify-center text-white font-bold">A</div>
                </div>
            </header>

            <div class="p-8">
                @yield('content')
            </div>

        </main>
    </div>

</body>
</html>