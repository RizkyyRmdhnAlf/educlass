@props(['maxMb', 'types', 'label' => 'Lampiran'])
@php $bad = $errors->first('files') ?: collect($errors->get('files.*'))->flatten()->first(); @endphp
<x-field name="files[]" id="f-files" :label="$label" type="file" multiple :error="$bad" data-max-mb="{{ $maxMb }}"
    accept="{{ collect(explode(',', $types))->map(fn ($t) => '.'.$t)->implode(',') }}"
    :hint="'Maksimal 5 berkas, masing-masing '.$maxMb.' MB. Jenis: '.str_replace(',', ', ', $types).'.'" />
