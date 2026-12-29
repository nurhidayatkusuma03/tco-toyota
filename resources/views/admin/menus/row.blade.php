@php
    $page = $menu->page_id ? ($pages[$menu->page_id]??null) : null;
    $published = $page && $page->published_at && !\Illuminate\Support\Carbon::parse($page->published_at)->isFuture();
    $destination = $page ? $page->title : ($sections[$menu->url]??$menu->url??'Tujuan belum tersedia');
    $pinned = !$child && $pinHome && $position===0;
    $destinationType = $menu->page_id?match($page->placement??''){'home'=>'Bagian Home','both'=>'Home + mandiri',default=>'Halaman mandiri'}:(isset($sections[$menu->url])?'Bagian website':'URL lainnya');
@endphp
<tr data-menu-id="{{ $menu->id }}" data-parent="{{ $menu->parent_id??0 }}" data-pinned="{{ (int)$pinned }}" class="{{ $child?'menu-child-row':'' }}">
    <td><div class="menu-order-controls">
        @if(!$pinned)
        <span class="menu-grip" draggable="true" title="Geser menu"><svg width="16" height="20" viewBox="0 0 16 20" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="1.4"/><circle cx="11" cy="5" r="1.4"/><circle cx="5" cy="10" r="1.4"/><circle cx="11" cy="10" r="1.4"/><circle cx="5" cy="15" r="1.4"/><circle cx="11" cy="15" r="1.4"/></svg></span>
        @endif
        @foreach(['up','down'] as $direction)
            <form method="post" action="{{ route('admin.cms.menu.move',$menu->id) }}">@csrf<input type="hidden" name="direction" value="{{ $direction }}"><button type="submit" class="menu-order-button" data-order="{{ $direction }}" aria-label="{{ $direction==='up'?'Naikkan':'Turunkan' }} {{ $menu->label }}" title="{{ $direction==='up'?'Naikkan':'Turunkan' }}" @disabled($pinned||($direction==='up'&&$position===(!$child && $pinHome?1:0))||($direction==='down'&&$position===$count-1))></button></form>
        @endforeach
    </div></td>
    <td><span class="menu-name">@if($child)<span class="menu-indent" aria-label="Submenu">↳</span>@endif{{ $menu->label }}</span></td>
    <td><span class="menu-destination-text">{{ $destination }}</span><small>{{ $destinationType }}</small></td>
    <td>
        <form method="post" action="{{ route('admin.cms.menu.status',$menu->id) }}">@csrf<input type="hidden" name="is_active" value="{{ $menu->is_active?0:1 }}">
            <button type="submit" class="menu-status-button {{ $menu->is_active?'is-active':'' }}" title="{{ $menu->is_active?'Nonaktifkan':'Aktifkan' }} menu" aria-label="{{ $menu->is_active?'Nonaktifkan':'Aktifkan' }} {{ $menu->label }}"><span class="menu-switch-dot" aria-hidden="true"></span>{{ $menu->is_active?'Aktif':'Nonaktif' }}</button>
        </form>
        @if($menu->is_active && $menu->page_id && !$published)<small class="menu-warn">Halaman belum terbit</small>@endif
        @if($menu->is_active && !$parentVisible)<small class="menu-warn">Menu induk tidak tampil</small>@endif
    </td>
    <td><div class="menu-row-actions"><a href="{{ route('admin.cms.edit',['menus',$menu->id]) }}" class="menu-edit-link">Edit</a>
        <form method="post" action="{{ route('admin.cms.destroy',['menus',$menu->id]) }}" inert data-confirm="Hapus menu?" data-subject="{{ $menu->label }}" data-detail="Halaman tujuan tetap tersimpan.">@csrf @method('DELETE')<button class="menu-delete-button">Hapus</button></form>
    </div></td>
</tr>
