<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Kontak;
use App\Services\WhatsappMarketingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ContactService
{
    /** Pesan dan label Bahasa Indonesia: laporan impor serta formulir memakai
     *  validator yang sama, jadi alasannya tidak boleh muncul dalam bahasa Inggris. */
    public const PESAN = [
        'nama.required' => 'Nama wajib diisi.',
        'jabatan.required' => 'Jabatan wajib diisi.',
        'instansi.required' => 'Instansi wajib diisi.',
        'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        'nomor_whatsapp.unique' => 'Nomor WhatsApp sudah dipakai kontak lain.',
        'sumber.required' => 'Sumber wajib diisi.',
        'status.required' => 'Status wajib diisi.',
        'status.in' => 'Status harus aktif, arsip, atau jangan hubungi.',
        'kelayakan.required' => 'Kelayakan wajib diisi.',
        'kelayakan.in' => 'Kelayakan harus layak atau belum_ditinjau.',
        'sapaan.in' => 'Sapaan harus Bapak, Ibu, atau Saudara.',
        'tag.array' => 'Tag harus berupa daftar.',
        'tag.max' => 'Maksimal 20 tag per kontak.',
        'tag.*.max' => 'Setiap tag maksimal 50 karakter.',
        '*.max' => 'Isian :attribute melebihi panjang maksimal.',
    ];

    public const ATRIBUT = [
        'nama' => 'nama', 'jabatan' => 'jabatan', 'instansi' => 'instansi',
        'nomor_whatsapp' => 'nomor WhatsApp', 'sumber' => 'sumber', 'catatan' => 'catatan',
        'wilayah' => 'wilayah', 'sapaan' => 'sapaan', 'tag' => 'tag',
        'status' => 'status', 'kelayakan' => 'kelayakan',
    ];

    public function save(array $data, ?string $id = null, bool $import = false): Kontak
    {
        $data['nomor_whatsapp'] = WhatsappMarketingService::nomor($data['nomor_whatsapp'] ?? '');
        $data['tag'] = is_array($data['tag'] ?? null) ? $data['tag'] : array_values(array_filter(array_map('trim', explode(',', $data['tag'] ?? ''))));
        $validated = Validator::make($data, [
            'nama' => 'required|string|max:150', 'jabatan' => 'required|string|max:150', 'instansi' => 'required|string|max:200',
            'nomor_whatsapp' => ['required', Rule::unique('portal_marketing_kontak')->ignore($id)],
            'sapaan' => ['nullable', Rule::in(['Bapak', 'Ibu', 'Saudara'])], 'wilayah' => 'nullable|string|max:150',
            'tag' => 'array|max:20', 'tag.*' => 'string|max:50', 'sumber' => 'required|string|max:200', 'catatan' => 'nullable|string|max:10000',
            'status' => ['required', Rule::in(['aktif', 'arsip', 'jangan_hubungi'])],
            'kelayakan' => ['required', Rule::in(['belum_ditinjau', 'layak'])],
        ], self::PESAN, self::ATRIBUT)->validate();

        return DB::transaction(function () use ($id, $validated, $import) {
            $old = $id ? Kontak::lockForUpdate()->findOrFail($id) : null;
            if ($old?->status === 'jangan_hubungi') {
                $validated['status'] = 'jangan_hubungi';
            }
            if ($old && $old->nomor_whatsapp !== $validated['nomor_whatsapp'] && $old->penerima()->exists()) {
                WhatsappMarketingService::fail('Kontak memiliki histori. Arsipkan dan buat kontak baru untuk perubahan nomor.');
            }
            $before = $old?->only(['nama', 'jabatan', 'instansi', 'status', 'kelayakan']);
            $contact = $old ?: new Kontak;
            $contact->fill($validated)->save();
            $service = app(WhatsappMarketingService::class);
            // Penghentian hanya dijalankan bila status benar-benar berubah ke
            // jangan_hubungi: impor/penyuntingan ulang tidak boleh menimpa alasan
            // serta waktu STOP asli (D6).
            if ($contact->status === 'jangan_hubungi') {
                if ($old?->status !== 'jangan_hubungi') {
                    $service->stop($contact, 'Ditandai admin');
                }
            } elseif ($contact->status === 'arsip') {
                foreach ($contact->penerima()->where('status', 'aktif')->get() as $p) {
                    $service->end($p, 'dibatalkan');
                }
            }
            $service->audit($import ? 'kontak_diimpor' : 'kontak_disimpan', ['sebelum' => $before, 'sesudah' => $contact->only(['nama', 'jabatan', 'instansi', 'status', 'kelayakan'])], kontak: $contact);

            return $contact;
        });
    }
}
