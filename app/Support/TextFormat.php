<?php

namespace App\Support;

final class TextFormat
{
    public const OPTIONS = [
        'align' => ['Posisi teks', ['default'=>'Otomatis','left'=>'Kiri','center'=>'Tengah','right'=>'Kanan','justify'=>'Rata penuh']],
        'kind' => ['Jenis paragraf', ['default'=>'Paragraf','quote'=>'Kutipan','bullets'=>'Daftar poin','ordered'=>'Daftar nomor']],
        'size' => ['Ukuran teks', ['default'=>'Bawaan','14px'=>'14 px','16px'=>'16 px','18px'=>'18 px','22px'=>'22 px']],
        'leading' => ['Jarak baris', ['default'=>'Bawaan','1.3'=>'1,3','1.5'=>'1,5','1.8'=>'1,8','2'=>'2']],
        'weight' => ['Ketebalan', ['default'=>'Bawaan','400'=>'Normal','500'=>'Sedang','700'=>'Tebal']],
    ];

    public static function rules(string $key): array
    {
        $rules = [$key => 'sometimes|array:'.implode(',',array_keys(self::OPTIONS))];
        foreach (self::OPTIONS as $name => [, $options]) {
            $rules[$key.'.'.$name] = ['sometimes','string',\Illuminate\Validation\Rule::in(array_keys($options))];
        }
        return $rules;
    }

    public static function customized(array $format, string $text): bool
    {
        return self::style($format) !== '' || ($format['kind'] ?? 'default') !== 'default' || str_contains($text, "\n");
    }

    public static function style(array $format): string
    {
        $css = [];
        foreach (['align'=>'text-align','size'=>'font-size','leading'=>'line-height','weight'=>'font-weight'] as $key=>$property) {
            $value = $format[$key] ?? 'default';
            if ($value !== 'default' && isset(self::OPTIONS[$key][1][$value])) $css[] = $property.':'.$value;
        }
        return implode(';',$css);
    }
}
