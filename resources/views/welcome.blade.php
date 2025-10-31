{{-- resources/views/welcome.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="grid md:grid-cols-2 gap-6">
  <div class="card p-6">
    <h2 class="text-lg font-semibold mb-3">Contoh Chart</h2>
    <canvas id="demoChart" height="120"></canvas>
  </div>
  <div class="card p-6">
    <h2 class="text-lg font-semibold mb-3">Contoh Alert</h2>
    <button class="btn btn-primary" onclick="Swal.fire('Mantap!','Tailwind + Chart.js + FA + SA ready','success')">
      <i class="fa-solid fa-bolt"></i> Tes Alert
    </button>
  </div>
</div>

<script>
  const ctx = document.getElementById('demoChart');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['Sen','Sel','Rab','Kam','Jum','Sab','Min'],
      datasets: [{label:'Omzet', data:[12,19,7,13,22,18,26]}]
    }
  });
</script>
@endsection
