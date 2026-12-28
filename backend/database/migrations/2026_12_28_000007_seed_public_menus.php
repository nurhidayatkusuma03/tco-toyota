<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Preserve all existing navigation choices (including disabled menus).
        foreach (['#home'=>'Home', '#katalog'=>'Aksesori Toyota', '#merchandise'=>'Merchandise', '#contact'=>'Hubungi Kami'] as $url => $label) {
            if (DB::table('menus')->where('url', $url)->orWhere('label', $label)->exists()) continue;
            DB::table('menus')->insert(['label'=>$label,'url'=>$url,'is_active'=>true,
                'sort_order'=>array_search($url, ['#home','#katalog','#merchandise','#contact'], true)*10+10,
                'created_at'=>now(),'updated_at'=>now()]);
        }
    }

    public function down(): void
    {
        // Menus may have been edited by administrators; do not destroy their data.
    }
};
