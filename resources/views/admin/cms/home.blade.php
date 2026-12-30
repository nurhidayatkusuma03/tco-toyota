@extends('admin.layout')
@section('title','Kelola Website')
@section('content')
@include('admin.cms.tabs')
@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="error" role="alert">{{ $error }}</p>@endforeach

<form method="post" action="{{ route('admin.cms.home.save') }}" id="home-structure" class="panel">
    @csrf
    <div class="ws-intro">
        <div>
            <h2>Urutan di Home</h2>
            <p>Seret bagian untuk mengatur urutan konten dan tautan navbar yang terhubung.</p>
        </div>
        <a href="{{ route('admin.builtin.edit','home') }}">Edit layout Home</a>
    </div>
    <div id="home-rows">
    @foreach($layout['order'] as $key)
        @php($fixed = $key === 'home')
        @php($section = $sections[$key])
        <div class="ws-row" data-key="{{ $key }}">
            <input type="hidden" name="order[]" value="{{ $key }}">
            <span class="ws-grip" draggable="{{ $fixed?'false':'true' }}" title="{{ $fixed?'Banner selalu pertama':'Seret untuk memindahkan' }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    @if($fixed)
                        <rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    @else
                        <path stroke-width="3" d="M9 5h.1M15 5h.1M9 12h.1M15 12h.1M9 19h.1M15 19h.1"/>
                    @endif
                </svg>
            </span>
            <strong>{{ $section['label'] }}</strong>
            <div class="ws-controls">
                @if($fixed)
                    <small>Selalu tampil</small>
                @else
                    <label class="ws-toggle">
                        <input type="checkbox" name="visible[]" value="{{ $key }}" @checked(!in_array($key,$layout['hidden'],true)) aria-label="Tampilkan {{ $section['label'] }} di Home">
                        <span>Tampil</span>
                    </label>
                    @foreach([-1=>'Naik',1=>'Turun'] as $step=>$label)
                        <button type="button" data-shift="{{ $step }}" aria-label="{{ $label }} · {{ $section['label'] }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $step===1?'M6 9l6 6 6-6':'M6 15l6-6 6 6' }}"/></svg>
                        </button>
                    @endforeach
                @endif
                <a href="{{ isset($section['pageId'])?route('admin.cms.edit',['pages',$section['pageId']]):route('admin.builtin.edit','home').'#native-'.$key }}">Edit konten</a>
            </div>
        </div>
    @endforeach
    </div>
    <div class="ws-footer">
        <small role="status" id="ws-state"></small>
        <button class="vehicle-button page-add-button" type="submit">Simpan susunan</button>
    </div>
</form>
@endsection
