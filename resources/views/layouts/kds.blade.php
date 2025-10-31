<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title','KDS') - Food Fafa</title>
  @vite(['resources/css/app.css','resources/js/app.js'])
  <link rel="icon" type="image/png" href="{{ asset('assets/FoodFafa.png') }}"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>[x-cloak]{display:none!important}</style>
</head>
<body class="bg-slate-100 text-slate-800">
  <main class="min-h-screen p-4 sm:p-6">@yield('content')</main>
  @stack('scripts')
</body>
</html>
