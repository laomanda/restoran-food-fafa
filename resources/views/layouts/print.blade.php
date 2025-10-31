<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>@yield('title','Cetak') - Food Fafa</title>
  @vite(['resources/css/app.css'])
  <style>
    html,body{background:#fff;}
    @page { size: A4; margin: 12mm; }
    @media print {
      .no-print { display:none !important; }
      a[href]:after { content: '' !important; }
    }
  </style>
</head>
<body class="bg-white text-slate-800">
  <main class="mx-auto max-w-[720px] p-0">
    @yield('content')
  </main>
  <script>
    // auto-print saat halaman siap
    window.addEventListener('load', () => window.print());
  </script>
</body>
</html>
