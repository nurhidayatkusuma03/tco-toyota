@extends('admin.layout')
@section('title','Dashboard')
@section('content')
<div class="menu-page-heading"><h1>Dashboard</h1></div>
<div class="overview">
    <section class="overview-totals" aria-label="Ringkasan katalog">
        @foreach([['Unit Kendaraan','vehicles','admin.vehicles.index'],['TCO & Aksesori','accessories','admin.accessories.index'],['Merchandise','merchandise_products','admin.merchandise.index'],['Media Library','media','admin.media.index']] as [$label,$table,$destination])
            <a href="{{ route($destination) }}"><span>{{ $label }}</span><strong>{{ number_format(\Illuminate\Support\Facades\DB::table($table)->count(),0,',','.') }}</strong></a>
        @endforeach
    </section>
    <div class="overview-columns">
        <section>
            <h2>Unit terakhir diperbarui</h2>
            @forelse(\Illuminate\Support\Facades\DB::table('vehicles')->orderByDesc('updated_at')->orderBy('id')->limit(6)->get() as $model)
                <a class="recent-unit" href="{{ route('admin.vehicles.edit',$model->id) }}">
                    @if($model->hero_media_id || $model->poster_media_id)<img src="{{ route('public.media',$model->hero_media_id ?: $model->poster_media_id) }}" alt="">@endif
                    <span><strong>{{ $model->name }}</strong><small>{{ $model->category }}</small></span>
                    <span class="vehicle-status {{ $model->is_active?'is-active':'' }}">{{ $model->is_active?'Aktif':'Nonaktif' }}</span>
                </a>
            @empty
                <a href="{{ route('admin.vehicles.create') }}">Tambah unit pertama</a>
            @endforelse
        </section>
        <section>
            <h2>Editor halaman</h2>
            @foreach(\App\Support\BuiltinPages::PAGES as $key=>$definition)
                <a class="overview-link" href="{{ route('admin.builtin.edit',$key) }}">{{ $definition['title'] }}</a>
            @endforeach
            <a class="overview-link" href="{{ route('admin.cms.index','pages') }}">Semua halaman</a>
            <a class="vehicle-button" href="{{ route('admin.cms.page.create') }}">+ Tambah halaman</a>
        </section>
    </div>
</div>
@endsection
