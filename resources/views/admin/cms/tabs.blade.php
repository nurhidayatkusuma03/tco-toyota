<div class="menu-page-heading ws-header">
    <h1>Kelola Website</h1>
    <div>
        @if(request()->route('kind')==='menus')
            <a class="menu-secondary-link" href="{{ route('admin.cms.menu.create') }}">Tambah tautan</a>
        @endif
        <a class="vehicle-button page-add-button" href="{{ route('admin.cms.page.create',['placement'=>'home','show_menu'=>1]) }}" data-new-page aria-haspopup="dialog">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah Halaman
        </a>
    </div>
</div>
<nav class="website-tabs" aria-label="Kelola Website">
<a href="{{ route('admin.cms.home') }}" @if(request()->routeIs('admin.cms.home')) aria-current="page" @endif>Susunan Home</a>
<a href="{{ route('admin.cms.index','pages') }}" @if(request()->route('kind')==='pages') aria-current="page" @endif>Semua Halaman</a>
<a href="{{ route('admin.cms.index','menus') }}" @if(request()->route('kind')==='menus') aria-current="page" @endif>Navbar</a>
</nav>

<dialog id="ws-create" aria-labelledby="ws-title">
    <form method="get" action="{{ route('admin.cms.page.create') }}">
        <h2 id="ws-title">Tambah halaman</h2>
        <label for="ws-name">Nama halaman</label>
        <input id="ws-name" name="title" required pattern=".*\S.*" autofocus maxlength="255" placeholder="Contoh: Ban">
        <label for="ws-template">Template halaman</label>
        <select name="preset" id="ws-template">
            <option value="blank">Halaman kosong</option>
            <option value="custom">Koleksi produk sendiri (misalnya Ban Luar)</option>
            <option value="vehicles">Aksesori Toyota · katalog unit</option>
            <option value="merchandise">GR Merchandise · katalog merchandise</option>
        </select>
        <fieldset>
            <legend>Lokasi konten</legend>
            @foreach([
                'home'=>['Bagian Home','Konten muncul di halaman utama dan bisa diurutkan.'],
                'standalone'=>['Halaman terpisah','Buka konten di alamat sendiri lewat tautan.'],
                'both'=>['Home dan halaman terpisah','Kelola satu konten untuk kedua lokasi.']
            ] as $value=>$option)
                <label>
                    <input type="radio" name="placement" value="{{ $value }}" @checked($value==='home')>
                    <span>{{ $option[0] }}<small>{{ $option[1] }}</small></span>
                </label>
            @endforeach
        </fieldset>
        <label class="ws-toggle"><input type="checkbox" name="show_menu" value="1" checked>Tambahkan ke navbar saat terbit</label>
        <div class="ws-footer">
            <button type="button" class="menu-secondary-link" data-cancel>Batal</button>
            <button class="vehicle-button page-add-button" type="submit">Lanjut ke Page Builder</button>
        </div>
    </form>
</dialog>
<script src="{{ asset('assets/js/admin-home-structure.js') }}?v={{ filemtime(public_path('assets/js/admin-home-structure.js')) }}" defer></script>
