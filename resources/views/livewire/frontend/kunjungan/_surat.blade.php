<x-kunjungan.isian :label="$label ?? 'Surat permohonan'" name="surat" hint="PDF, JPG, atau PNG, maksimal 10 MB.">
    <input id="surat" type="file" wire:model="surat" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-[13.5px] text-slate-700 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-800 file:font-semibold">
    <p wire:loading wire:target="surat" class="text-[12px] text-slate-600 mt-1">Mengunggah...</p>
</x-kunjungan.isian>
