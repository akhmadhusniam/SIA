@props(['daftar', 'kelas'])
<x-select name="kelas_id" label="Kelas" :value="$kelas->id" :options="$daftar->mapWithKeys(fn ($k) => [$k->id => $k->nama.' ('.$k->tahunAjaran->nama.')'])" />
