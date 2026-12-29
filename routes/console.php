<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
Artisan::command('tco:create-admin', function () {
    $name = $this->ask('Nama');
    $email = $this->ask('Email');
    $minLength = app()->environment('local') ? 5 : 12;
    $password = $this->secret('Password (minimal '.$minLength.' karakter)');
    $confirmation = $this->secret('Ulangi password');
    $role = $this->choice('Role', ['super_admin','admin'], 0);
    $validator = Validator::make(['name'=>$name,'email'=>$email,'password'=>$password,'password_confirmation'=>$confirmation], [
        'name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:'.$minLength.'|confirmed'
    ]);
    if ($validator->fails()) { foreach ($validator->errors()->all() as $error) $this->error($error); return 1; }
    User::create(['name'=>$name,'email'=>$email,'password'=>$password,'role'=>$role]);
    $this->info('Akun admin berhasil dibuat.'); return 0;
})->purpose('Create a TCO administrator interactively');

Artisan::command('tco:import-vehicles', function () {
    $result = app(\App\Support\VehicleCatalogImporter::class)->import(fn ($message) => $this->warn($message));
    $this->info($result['created'].' unit diimpor; '.$result['skipped'].' unit dilewati (slug sudah terdaftar).');
})->purpose('Import katalog kendaraan dan gambar lokal tanpa menimpa data admin');

Artisan::command('tco:import-accessories', function () {
    $result = app(\App\Support\AccessoryCatalogImporter::class)->import(fn ($message) => $this->warn($message));
    $this->info($result['created'].' aksesori diimpor; '.$result['skipped'].' sudah terdaftar; '.$result['unmapped'].' belum dapat dipetakan.');
    return $result['unmapped'] > 0 ? 1 : 0;
})->purpose('Import TCO dan aksesori tanpa menimpa data admin');

Artisan::command('tco:import-merchandise', function () {
    $result = app(\App\Support\MerchandiseCatalogImporter::class)->import(fn ($message) => $this->warn($message));
    $this->info($result['groups'].' grup baru; '.$result['created'].' produk diimpor; '.$result['skipped'].' produk sudah terdaftar.');
})->purpose('Import katalog GR Merchandise tanpa menimpa data admin');

Artisan::command('tco:optimize-media', function () {
    if (!function_exists('imagewebp') || !(gd_info()['WebP Support'] ?? false)) {
        $this->error('PHP GD dengan dukungan WebP diperlukan.');
        return 1;
    }
    $service = app(\App\Support\MediaVariants::class);
    $count = 0; $variants = 0;
    $bar = $this->output->createProgressBar(\Illuminate\Support\Facades\DB::table('media')->count());
    \Illuminate\Support\Facades\DB::table('media')->orderBy('id')->chunkById(20, function ($items) use ($service, &$count, &$variants, $bar) {
        foreach ($items as $item) {
            $variants += $service->warm($item);
            $count++;
            $bar->advance();
        }
    });
    $bar->finish();
    $this->newLine();
    $this->info("$count media diperiksa; $variants varian WebP tersedia (termasuk cache lama).");
    return 0;
})->purpose('Generate optimized WebP variants for existing media without modifying originals');
