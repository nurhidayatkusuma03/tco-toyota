<?php
namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CardComponents
{
    public static function defaults(): array
    {
        return ['enabled'=>false,'radius'=>12,'gap'=>16,'padding'=>16,'font'=>18,
            'background'=>'#ffffff','color'=>'#202923','ratio'=>'4:3','fit'=>'contain',
            'align'=>'left','shadow'=>false,'columns'=>3,'tablet'=>'default','mobile'=>'default','placement'=>'after','items'=>[]];
    }

    public static function catalog(array $config): array
    {
        // Older layouts used one design for both types. Preserve their published appearance.
        $keys=array_flip(['enabled','radius','gap','padding','font','background','color','ratio','fit','align','shadow','tablet','mobile']);
        $legacy=array_intersect_key(array_replace(self::defaults(),$config),$keys);
        return array_replace($legacy,$config['catalog']??[]);
    }

    public static function validate(mixed $input): array
    {
        if (!is_array($input)) throw ValidationException::withMessages(['cards'=>'Konfigurasi card tidak valid.']);
        $rules=[
            'enabled'=>'sometimes|boolean','radius'=>'sometimes|integer|between:0,40',
            'gap'=>'sometimes|integer|between:0,40','padding'=>'sometimes|integer|between:0,40',
            'font'=>'sometimes|integer|between:12,32','background'=>'sometimes|regex:/^#[0-9a-fA-F]{6}$/D',
            'color'=>'sometimes|regex:/^#[0-9a-fA-F]{6}$/D','ratio'=>'sometimes|in:16:9,4:3,1:1,3:4',
            'fit'=>'sometimes|in:contain,cover','align'=>'sometimes|in:left,center,right',
            'shadow'=>'sometimes|boolean','columns'=>'sometimes|integer|between:1,4',
            'tablet'=>'sometimes|in:default,1,2,3,4','mobile'=>'sometimes|in:default,1,2',
            'placement'=>'sometimes|in:before,after','items'=>'sometimes|array|max:20',
            'items.*'=>'array:title,category,body,media_id,alt,link,label,image_position',
            'items.*.category'=>'nullable|string|max:255','items.*.title'=>'required|string|max:255','items.*.body'=>'nullable|string|max:2000',
            'items.*.media_id'=>'nullable|integer|exists:media,id','items.*.alt'=>'nullable|string|max:255',
            'items.*.link'=>['nullable','string','max:2048','regex:~^(?:https://[^\s\\\\]+|/(?!/)[^\s\\\\]*|#[a-zA-Z0-9_-]+)$~D'],
            'items.*.label'=>'nullable|string|max:80','items.*.image_position'=>'nullable|in:top,left,right',
        ];
        $rules['catalog']='sometimes|array:enabled,radius,gap,padding,font,background,color,ratio,fit,align,shadow,tablet,mobile';
        foreach (['enabled','radius','gap','padding','font','background','color','ratio','fit','align','shadow','tablet','mobile'] as $key) $rules['catalog.'.$key]=$rules[$key];
        $data=Validator::make($input,$rules)->validate();
        $data=array_replace(self::defaults(),$data);
        if (!array_is_list($data['items'])) throw ValidationException::withMessages(['cards'=>'Urutan card tidak valid.']);
        foreach (['radius','gap','padding','font','columns'] as $key) $data[$key]=(int)$data[$key];
        foreach (['enabled','shadow'] as $key) $data[$key]=(bool)$data[$key];
        if (isset($data['catalog'])) {
            $data['catalog']=self::catalog($data);
            foreach (['radius','gap','padding','font'] as $key) $data['catalog'][$key]=(int)$data['catalog'][$key];
            foreach (['enabled','shadow'] as $key) $data['catalog'][$key]=(bool)$data['catalog'][$key];
        }
        return $data;
    }

    public static function decode(mixed $json): array
    {
        if (!is_string($json) || strlen($json)>180000) throw ValidationException::withMessages(['cards'=>'Konfigurasi card tidak valid.']);
        try { $data=json_decode($json,true,32,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw ValidationException::withMessages(['cards'=>'Konfigurasi card tidak valid.']); }
        return self::validate($data);
    }

    public static function mediaIds(array $config): array
    {
        return array_values(array_unique(array_map('intval',array_filter(array_column($config['items']??[],'media_id')))));
    }

    // All style values are constrained; no user-supplied CSS or HTML is accepted.
    public static function css(array $config): string
    {
        $c=array_replace(self::defaults(),$config);
        $ratio=in_array($c['ratio'],['16:9','4:3','1:1','3:4'],true)?str_replace(':','/',$c['ratio']):'4/3';
        $hex=fn($v,$fallback)=>is_string($v)&&preg_match('/^#[0-9a-fA-F]{6}$/D',$v)?$v:$fallback;
        return '--card-radius:'.max(0,min(40,(int)$c['radius'])).'px;--card-gap:'.max(0,min(40,(int)$c['gap'])).'px;--card-padding:'.max(0,min(40,(int)$c['padding'])).'px;--card-font:'.max(12,min(32,(int)$c['font'])).'px;--card-bg:'.$hex($c['background'],'#ffffff').';--card-color:'.$hex($c['color'],'#202923').';--card-ratio:'.$ratio.';--card-fit:'.($c['fit']==='cover'?'cover':'contain').';--card-align:'.(in_array($c['align'],['left','center','right'],true)?$c['align']:'left').';--card-shadow:'.($c['shadow']?'0 8px 24px #17201d20':'none').';--custom-columns:'.max(1,min(4,(int)$c['columns']));
    }
}
