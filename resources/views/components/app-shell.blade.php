@php
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ config('app.name', 'Result Management System') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100 text-gray-900">
<div x-data="{ open: false }" class="min-h-screen lg:flex">

    {{-- Sidebar --}}
    <aside class="lg:w-64 lg:shrink-0 bg-slate-900 text-slate-100"
           :class="open ? 'block' : 'hidden lg:block'">
        <div class="flex h-16 items-center gap-2 px-5 text-lg font-semibold tracking-tight">
            <span class="flex h-8 w-8 items-center justify-center rounded-md bg-indigo-500 text-sm font-bold">R</span>
            <span>RMS</span>
        </div>

        @php
            $nav = [['Dashboard', route('dashboard'), 'dashboard']];

            if ($user?->isAdmin()) {
                $nav = array_merge($nav, [
                    ['Students', route('admin.students.index'), 'admin.students.*'],
                    ['Classes', route('admin.classes.index'), 'admin.classes.*'],
                    ['Subjects', route('admin.subjects.index'), 'admin.subjects.*'],
                    ['Assignments', route('admin.class-subjects.index'), 'admin.class-subjects.*'],
                    ['Sessions', route('admin.sessions.index'), 'admin.sessions.*'],
                    ['Terms', route('admin.terms.index'), 'admin.terms.*'],
                    ['Grading Scales', route('admin.grading-scales.index'), 'admin.grading-scales.*'],
                    ['Components', route('admin.assessment-components.index'), 'admin.assessment-components.*'],
                    ['Users', route('admin.users.index'), 'admin.users.*'],
                    ['Publication', route('admin.publication.index'), 'admin.publication.*'],
                    ['Settings', route('admin.settings.edit'), 'admin.settings.*'],
                ]);
            } elseif ($user?->isTeacher()) {
                $nav = array_merge($nav, [
                    ['Score Entry', route('teacher.sheets.index'), 'teacher.sheets.*'],
                    ['Results', route('results.index'), 'results.*'],
                ]);
            } else {
                $nav = array_merge($nav, [
                    ['My Results', route('results.index'), 'results.*'],
                ]);
            }

            $nav[] = ['Notifications', route('notifications.index'), 'notifications.*'];
        @endphp

        <nav class="space-y-1 px-3 pb-6">
            @foreach ($nav as [$label, $href, $pattern])
                <a href="{{ $href }}"
                   class="block rounded-md px-3 py-2 text-sm font-medium transition
                          {{ request()->routeIs($pattern) ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    </aside>

    {{-- Main --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6">
            <button @click="open = ! open" class="rounded-md p-2 text-gray-500 hover:bg-gray-100 lg:hidden">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div class="hidden text-sm text-gray-500 lg:block">{{ $title ?? '' }}</div>

            <div class="flex items-center gap-4">
                <a href="{{ route('notifications.index') }}" class="relative text-gray-500 hover:text-gray-700">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    @if (($unread = $user?->unreadNotifications?->count() ?? 0) > 0)
                        <span class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-semibold text-white">{{ $unread }}</span>
                    @endif
                </a>

                <div x-data="{ menu: false }" class="relative">
                    <button @click="menu = ! menu" class="flex items-center gap-2 text-sm font-medium text-gray-700">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">
                            {{ strtoupper(\Illuminate\Support\Str::substr($user?->name ?? '?', 0, 1)) }}
                        </span>
                        <span class="hidden sm:block">{{ $user?->name }}</span>
                    </button>
                    <div x-show="menu" @click.outside="menu = false" x-cloak
                         class="absolute right-0 z-10 mt-2 w-48 rounded-md border border-gray-100 bg-white py-1 shadow-lg">
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Profile</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-50">Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            <x-alert />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
