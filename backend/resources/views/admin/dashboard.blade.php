@extends('admin.layout')
@section('title','Dashboard')
@section('content')
<h1>Dashboard</h1><p class="muted">Selamat datang, {{ auth()->user()->name }}.</p><div class="tiles">@foreach(['Unit Kendaraan','TCO & Aksesori','Merchandise','Ban'] as $label)<article><h3>{{ $label }}</h3><strong>—</strong></article>@endforeach</div>
@endsection
