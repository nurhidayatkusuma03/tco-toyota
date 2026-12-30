<nav class="website-tabs" aria-label="Kelola Website">
<a href="{{ route('admin.cms.home') }}" @if(request()->routeIs('admin.cms.home')) aria-current="page" @endif>Susunan Home</a>
<a href="{{ route('admin.cms.index','pages') }}" @if(request()->route('kind')==='pages') aria-current="page" @endif>Semua Halaman</a>
<a href="{{ route('admin.cms.index','menus') }}" @if(request()->route('kind')==='menus') aria-current="page" @endif>Navbar</a>
</nav>
