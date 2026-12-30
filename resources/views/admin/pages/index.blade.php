@extends('admin.layout')
@section('title','Kelola Website')
@section('content')
@include('admin.cms.tabs')
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach
@php
    $rows=[];
    foreach (\App\Support\BuiltinPages::PAGES as $key=>$definition) {
        if ($key==='home') {
            foreach ($definition['sections'] as $section=>$spec) {
                $rows[]=['name'=>$section==='home'?'Home':$spec['label'],'url'=>'/#'.$section,
                    'type'=>$section==='home'?'Bawaan':'Bagian Home','published'=>true,
                    'edit'=>route('admin.builtin.edit',$key).'#native-'.$section,
                    'view'=>route('public.home').'#'.$section,'delete'=>null];
            }
        } else {
            $rows[]=['name'=>$definition['title'],'url'=>$definition['path'],'type'=>'Dinamis','published'=>true,
                'edit'=>route('admin.builtin.edit',$key),'view'=>null,'delete'=>null];
        }
    }
    foreach ($items as $item) {
        $published=$item->published_at && !\Illuminate\Support\Carbon::parse($item->published_at)->isFuture();
        $rows[]=['name'=>$item->title,'url'=>($item->placement??'')==='home'?'/#page-'.$item->id:'/pages/'.$item->slug,
            'type'=>match($item->placement??''){ 'home'=>'Bagian Home','both'=>'Home + mandiri',default=>'Mandiri' },'published'=>$published,
            'edit'=>route('admin.cms.edit',['pages',$item->id]),
            'attach'=>($item->placement??'standalone')==='standalone'
                ?route('admin.cms.edit',['pages',$item->id,'placement'=>'both','show_menu'=>1]):null,
            'view'=>$published?route('public.page',$item->slug):null,
            'delete'=>route('admin.cms.destroy',['pages',$item->id])];
    }
@endphp
<section class="panel page-list-panel" aria-label="Daftar Halaman">
    <div class="table-scroll page-table-scroll" tabindex="0" role="region" aria-label="Tabel daftar halaman">
        <table class="page-list-table">
            <colgroup><col class="page-col-name"><col class="page-col-url"><col class="page-col-type"><col class="page-col-status"><col class="page-col-actions"></colgroup>
            <thead><tr><th scope="col">Nama Halaman</th><th scope="col">URL</th><th scope="col">Tipe</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            @foreach($rows as $row)
                <tr>
                    <td class="page-name-cell"><strong>{{ $row['name'] }}</strong>
                        @if(!empty($row['attach']))
                            <small style="display:block"><a href="{{ $row['attach'] }}">Tambahkan ke Home</a></small>
                        @endif
                    </td>
                    <td class="page-url-cell">{{ $row['url'] }}</td>
                    <td class="page-type-cell">{{ $row['type'] }}</td>
                    <td><span class="page-state {{ $row['published']?'is-published':'is-draft' }}"><span aria-hidden="true" class="page-state-dot"></span>{{ $row['published']?'Terbit':'Draft' }}</span></td>
                    <td>
                        <div class="page-row-actions">
                            <a class="page-action-icon" href="{{ $row['edit'] }}" title="Edit layout" aria-label="Edit layout {{ $row['name'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 11-11a2.8 2.8 0 0 0-4-4l-11 11L4 20Z"/></svg></a>
                            @if($row['view'])
                                <a class="page-action-icon" href="{{ $row['view'] }}" target="_blank" rel="noopener" title="Lihat halaman" aria-label="Lihat halaman {{ $row['name'] }} (tab baru)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4"/></svg></a>
                            @endif
                            @if($row['delete'])
                                <form action="{{ $row['delete'] }}" method="post" inert data-confirm="Hapus halaman?" data-subject="{{ $row['name'] }}" data-detail="Konten halaman ini akan dihapus permanen. Gambar di Media Library tetap tersimpan.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="page-action-icon page-action-delete" title="Hapus halaman" aria-label="Hapus halaman {{ $row['name'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v6M14 10v6"/></svg></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination')
</section>
@endsection
