<div @error('setuju') data-galat @enderror>
    <x-kunjungan.centang model="setuju">{{ $teks }}</x-kunjungan.centang>
    @error('setuju')<p role="alert" class="text-[12px] text-rose-700 mt-1">{{ $message }}</p>@enderror
</div>
