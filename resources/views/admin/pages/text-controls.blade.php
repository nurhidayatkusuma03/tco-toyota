<div class="text-controls">
    @foreach(\App\Support\TextFormat::OPTIONS as $property=>[$caption,$choices])
        @if($property==='align')
            <div class="text-align-tools" role="group" aria-label="Posisi teks">
                @foreach($choices as $choice=>$label)
                    <label title="{{ $label }}">
                        <input type="radio" data-format="align" value="{{ $choice }}" aria-label="{{ $label }}"
                            @if(isset($fieldKey)) name="formats[{{ $fieldKey }}][align]" @endif
                            @checked(isset($fieldKey) && old("formats.$fieldKey.align",$layout['formats'][$fieldKey]['align']??'default')===$choice)>
                        @if($choice==='default')Auto
                        @else
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 4h16M2 12h16M{{ ['left'=>2,'right'=>8,'center'=>5,'justify'=>2][$choice] }} 8h{{ $choice==='justify'?16:10 }}m-{{ $choice==='justify'?16:10 }} 8h{{ $choice==='justify'?16:10 }}"/></svg>
                        @endif
                    </label>
                @endforeach
            </div>
        @else
        <label>{{ $caption }}
            <select data-format="{{ $property }}" @if(isset($fieldKey)) name="formats[{{ $fieldKey }}][{{ $property }}]" @endif>
                @foreach($choices as $choice=>$label)
                    <option value="{{ $choice }}" @selected(isset($fieldKey) && old("formats.$fieldKey.$property",$layout['formats'][$fieldKey][$property]??'default')===(string)$choice)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @endif
    @endforeach
    <small>Satu baris per butir daftar. Pisahkan paragraf dengan baris kosong.</small>
</div>
