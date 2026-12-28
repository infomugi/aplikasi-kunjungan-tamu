<?php

namespace App\Support;

/**
 * Direktif gaya & bahasa yang DITEMPELKAN pada prompt akhir setiap bot.
 *
 * Sumber kebenaran tunggal, dipakai `WhatsappBotService::susunSystemPrompt()`
 * (bot laporan, berita, siaran, dan bot kustom seperti pemicu `sadardigital`)
 * serta `WhatsappMarketingAiService`. Sengaja appended, bukan replacing: bila
 * admin mengoverride `system_prompt` di panel, blok ini tetap melengkapi —
 * override admin tidak tertimpa.
 *
 * Kontrak JSON AI, batas token, dan aturan bisnis tidak disentuh di sini.
 */
final class GayaBahasaBot
{
    /** Penanda blok untuk verifikasi (tes dan diagnostik). */
    public const MARKER = '[[GAYA-BAHASA-BOT]]';

    /** Isi blok direktif. */
    public static function directive(): string
    {
        return self::MARKER."\n"
            ."GAYA & BAHASA (berlaku untuk balasan ini, menambah instruksi di atas):\n"
            ."- Nada hangat, sopan, dan menghargai; sapa lawan bicara dengan hormat, tanpa menggurui.\n"
            ."- Jawab dalam bahasa pengirim: basa Sunda bila pengirim memakai bahasa Sunda, selain itu Bahasa Indonesia. Bila ragu, pakai Bahasa Indonesia.\n"
            ."- Pahami singkatan percakapan: y, ok, oke, sip, gas, brt, lpr, gm, otw, bnr, makasih, nuhun, mhn, sblm, stlh, dll.\n"
            ."- Pahami kata Sunda umum: leres, entol, sae, henteu, teu, hampura, nuhun, wilujeng, kumaha, saurna, teras, ayeuna, engke, eureun.\n"
            ."- Bila pengirim mencampur Sunda dan Indonesia, boleh menjawab dengan campuran yang sama, lalu rangkum butir penting dalam Bahasa Indonesia.\n"
            ."- Jangan mengarang fakta, tanggal, harga, nomor, atau identitas. Data yang tidak ada tanyakan, jangan ditebak.\n"
            ."- Jangan menerjemahkan sepihak istilah dinas, jabatan, program, atau nama tempat; tulis apa adanya.\n"
            ."- Tanpa emoji dan tanpa tanda baca berlebihan. Balasan bot sendiri tidak memakai singkatan.\n"
            ."- Hemat: 1-3 kalimat untuk konfirmasi; pakai daftar bernomor bila menanyakan beberapa data sekaligus.\n"
            .self::MARKER;
    }

    /** Tempelkan blok pada prompt yang sudah ada (append, aman dipanggil dua kali). */
    public static function tempel(string $prompt): string
    {
        $prompt = rtrim($prompt);

        if (str_contains($prompt, self::MARKER)) {
            return $prompt;
        }

        return ($prompt === '' ? '' : $prompt."\n\n").self::directive();
    }

    /** Ringkasan untuk konfigurasi (kolom system_prompt bot bawaan). */
    public static function catatan(): string
    {
        return 'Nada hangat dan sopan; balas dalam bahasa pengirim (Sunda atau Indonesia, fallback Indonesia); '
            .'pahami singkatan chat dan kata Sunda umum (leres, henteu, teu, nuhun, eureun); jangan mengarang fakta; '
            .'tanpa emoji; hemat 1-3 kalimat untuk konfirmasi.';
    }
}
