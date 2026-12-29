<?php
namespace App\Support;

use Illuminate\Validation\ValidationException;

final class CanvasPositions
{
    public static function parse(mixed $data): array
    {
        if (is_string($data) && strlen($data) <= 64000) $data = json_decode($data,true,6);
        $invalid = fn()=>ValidationException::withMessages(['positions'=>'Posisi elemen tidak valid.']);
        if (!is_array($data) || count($data)>600) throw $invalid();
        foreach ($data as $key=>$item) {
            if (!preg_match('/^(desktop|tablet|mobile):[a-z0-9_-]{1,64}$/D',(string)$key) ||
                !is_array($item) || count($item)!==4) throw $invalid();
            foreach (['x'=>[-150,150],'y'=>[-300,300],'z'=>[0,99],'scale'=>[25,200]] as $field=>[$min,$max]) {
                if (!is_int($item[$field]??null) || $item[$field]<$min || $item[$field]>$max) throw $invalid();
            }
        }
        return $data;
    }
}
