<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Kontak;
use App\Services\WhatsappMarketingService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ContactImportService
{
    public const FIELDS = ['nama', 'jabatan', 'instansi', 'nomor_whatsapp', 'sapaan', 'wilayah', 'tag', 'sumber', 'catatan'];

    public function read(string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $info = $reader->listWorksheetInfo($path);
        if (count($info) !== 1 || ($info[0]['totalRows'] ?? 0) > 5001 || ($info[0]['totalColumns'] ?? 0) > 50) {
            WhatsappMarketingService::fail('Gunakan satu sheet, maksimal 5.000 baris data dan 50 kolom.');
        }
        $reader->setReadDataOnly(false);
        $book = $reader->load($path);
        $sheet = $book->getActiveSheet();
        $rows = [];
        foreach ($sheet->getRowIterator() as $row) {
            $values = [];
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                $values[] = $cell->getDataType() === DataType::TYPE_FORMULA ? ['formula' => true] : trim((string) $value);
            }
            $rows[] = $values;
        }
        $book->disconnectWorksheets();
        if (! $rows) {
            WhatsappMarketingService::fail('Berkas kosong.');
        }
        $headers = array_shift($rows);
        if (array_filter($headers, 'is_array')) {
            WhatsappMarketingService::fail('Header tidak boleh berupa formula.');
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    public function prepare(array $raw, array $mapping, string $source, string $mode): array
    {
        $valid = [];
        $errors = [];
        $seen = [];
        $duplicates = 0;
        foreach ($raw['rows'] as $index => $cells) {
            if (! array_filter($cells, fn ($v) => $v !== '')) {
                continue;
            }
            $data = [];
            try {
                foreach (self::FIELDS as $field) {
                    $column = $mapping[$field] ?? '';
                    $value = $column !== '' ? ($cells[(int) $column] ?? '') : '';
                    if (is_array($value)) {
                        WhatsappMarketingService::fail('Sel formula tidak diizinkan.');
                    }
                    $data[$field] = $value;
                }
                $data['sumber'] = $data['sumber'] ?: $source;
                $data['nomor_whatsapp'] = WhatsappMarketingService::nomor($data['nomor_whatsapp']);
                $number = $data['nomor_whatsapp'];
                if (isset($seen[$number])) {
                    $duplicates++;
                    throw new \RuntimeException('Duplikat nomor dalam berkas.');
                }
                $existing = Kontak::where('nomor_whatsapp', $number)->first();
                if ($existing && $mode !== 'perbarui') {
                    $duplicates++;
                    throw new \RuntimeException('Nomor sudah tersedia; dilewati.');
                }
                if ($existing) {
                    $data = array_replace($existing->only(self::FIELDS), array_filter($data, fn ($v) => $v !== ''));
                }
                $data['tag'] = is_array($data['tag'] ?? null) ? $data['tag'] : array_values(array_filter(array_map('trim', explode(',', $data['tag'] ?? ''))));
                Validator::make($data, [
                    'nama' => 'required|string|max:150', 'jabatan' => 'required|string|max:150', 'instansi' => 'required|string|max:200',
                    'sumber' => 'required|string|max:200', 'sapaan' => 'nullable|in:Bapak,Ibu,Saudara',
                    'wilayah' => 'nullable|string|max:150', 'catatan' => 'nullable|string|max:10000',
                    'tag' => 'array|max:20', 'tag.*' => 'string|max:50',
                ], ContactService::PESAN, ContactService::ATRIBUT)->validate();
                $seen[$number] = true;
                $valid[] = ['line' => $index + 2, 'id' => $existing?->id, 'data' => $data];
            } catch (\Throwable $e) {
                $errors[] = ['baris' => $index + 2, 'alasan' => $e instanceof ValidationException ? implode(' ', $e->validator->errors()->all()) : $e->getMessage()];
            }
        }

        return ['valid' => $valid, 'errors' => $errors, 'duplicates' => $duplicates, 'mode' => $mode];
    }

    public function persist(array $preview): array
    {
        $saved = 0;
        $errors = $preview['errors'];
        foreach ($preview['valid'] as $row) {
            try {
                // Re-read at commit: never restore archived / opted-out state from an old preview.
                $existing = Kontak::where('nomor_whatsapp', $row['data']['nomor_whatsapp'])->first();
                if ($existing && $preview['mode'] !== 'perbarui') {
                    throw new \RuntimeException('Nomor sudah tersedia saat konfirmasi.');
                }
                $data = $row['data'];
                $data['status'] = $existing?->status ?? 'aktif';
                $data['kelayakan'] = $existing?->kelayakan ?? 'belum_ditinjau';
                app(ContactService::class)->save($data, $existing?->id, true);
                $saved++;
            } catch (\Throwable $e) {
                $errors[] = ['baris' => $row['line'], 'alasan' => $e instanceof ValidationException ? implode(' ', $e->validator->errors()->all()) : 'Baris tidak dapat disimpan; periksa nomor dan data kontak.'];
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    /** Token pratinjau disimpan di DB (tahan restart), bukan berkas disk lokal. */
    public function put(array $data): string
    {
        $token = (string) Str::uuid();
        MarketingState::simpanToken($token, $data);

        return $token;
    }

    public function get(string $token): array
    {
        abort_unless(Str::isUuid($token), 404);
        $data = MarketingState::bacaToken($token);
        abort_unless($data !== null, 404);

        return $data;
    }

    public function hapus(string $token): void
    {
        MarketingState::hapusToken($token);
    }
}
