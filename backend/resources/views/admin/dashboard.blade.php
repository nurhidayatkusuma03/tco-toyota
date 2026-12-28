@extends('admin.layout')
@section('title','Dashboard')
@section('content')
<h1>Dashboard</h1><p class="muted">Selamat datang, {{ auth()->user()->name }}.</p><div class="tiles"><article><h3>Unit Kendaraan</h3><strong>{{ \Illuminate\Support\Facades\DB::table('vehicles')->count() }}</strong><div><a class="cancel" href="{{ route('admin.vehicles.index') }}">Kelola unit</a></div></article><article><h3>TCO & Aksesori</h3><strong>{{ \Illuminate\Support\Facades\DB::table('accessories')->count() }}</strong><div><a class="cancel" href="{{ route('admin.accessories.index') }}">Kelola aksesori</a></div></article>@foreach(['Merchandise','Ban'] as $label)<article><h3>{{ $label }}</h3><strong>—</strong></article>@endforeach</div>
@endsection