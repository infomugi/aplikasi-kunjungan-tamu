<?php

namespace App\Services\Berita;

use App\Exceptions\SumberBeritaException;
use App\Models\Content\BeritaSumber;
use SimpleXMLElement;
use Throwable;

/**
 * Mengambil item dari feed RSS 2.0 / Atom memakai SimpleXML (tanpa dependensi baru).
 *
 * Setiap item dinormalisasi ke kunci internal: title, link, guid,
 * description, content, pubDate, image, author.
 */
class FetcherSumberRss
{
    public const NS_CONTENT = 'http://purl.org/rss/1.0/modules/content/';
    public const NS_MEDIA = 'http://search.yahoo.com/mrss/';
    public const NS_ATOM = 'http://www.w3.org/2005/Atom';

    /** Mapping bawaan RSS agar admin tidak perlu mengisi mapping manual. */
    public const MAPPING_BAWAAN = [
        'judul' => 'title',
        'isi' => 'content',
        'isi_alternatif' => 'description',
        'ringkasan' => 'description',
        'tanggal' => 'pubDate',
        'gambar' => 'image',
        'url' => 'link',
        'sumber_id' => 'guid',
    ];

    public function __construct(private readonly SumberBeritaHttp $http)
    {
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function ambil(BeritaSumber $sumber, string $apiKey): array
    {
        $headers = [];
        foreach ((array) ($sumber->headers ?? []) as $nama => $nilai) {
            if (is_string($nama) && is_scalar($nilai)) {
                $headers[$nama] = (string) $nilai;
            }
        }

        $query = [];
        $authTipe = (string) $sumber->auth_tipe;
        $authNama = trim((string) $sumber->auth_nama);

        if ($authTipe !== BeritaSumber::AUTH_NONE && $apiKey === '') {
            throw new SumberBeritaException('API key sumber belum disimpan. Isi API key pada form sumber.');
        }

        if (in_array($authTipe, [BeritaSumber::AUTH_HEADER, BeritaSumber::AUTH_QUERY], true) && $authNama === '') {
            throw new SumberBeritaException('Nama parameter/header autentikasi belum diisi.');
        }

        if ($authTipe === BeritaSumber::AUTH_HEADER && $authNama !== '') {
            $headers[$authNama] = $apiKey;
        } elseif ($authTipe === BeritaSumber::AUTH_BEARER) {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
        } elseif ($authTipe === BeritaSumber::AUTH_QUERY && $authNama !== '') {
            $query[$authNama] = $apiKey;
        }

        $respons = $this->http->ambil($sumber->resolusiUrl($sumber->endpoint), $sumber->metode ?: 'GET', $headers, $query);

        $statusInternal = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $xml = simplexml_load_string($respons['body'], SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } catch (Throwable $e) {
            libxml_clear_errors();
            libxml_use_internal_errors($statusInternal);

            throw new SumberBeritaException('Respons bukan RSS/XML yang valid.', 0, $e);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($statusInternal);

        if (!$xml instanceof SimpleXMLElement) {
            throw new SumberBeritaException('Respons bukan RSS/XML yang valid.');
        }

        $node = isset($xml->channel) ? $xml->channel->item : $xml->entry;

        if ($node === null) {
            return [];
        }

        $daftar = [];

        foreach ($node as $item) {
            $daftar[] = $this->normalisasiItem($item);
        }

        return $daftar;
    }

    /**
     * @return array<string,string>
     */
    private function normalisasiItem(SimpleXMLElement $item): array
    {
        $title = $this->teks($item->title);
        $description = $this->teks($item->description);
        $content = '';

        $konten = $item->children(self::NS_CONTENT);
        if (isset($konten->encoded)) {
            $content = $this->teks($konten->encoded);
        }

        if ($content === '') {
            $atom = $item->children(self::NS_ATOM);
            if (isset($atom->content)) {
                $content = $this->teks($atom->content);
            }
        }

        if ($content === '') {
            $content = $this->teks($item->content);
        }

        if ($description === '') {
            $atom = $item->children(self::NS_ATOM);
            if (isset($atom->summary)) {
                $description = $this->teks($atom->summary);
            }
        }

        if ($content === '') {
            // Isi HTML diutamakan; deskripsi menjadi fallback di pemeta.
            $content = $description;
        }

        $link = $this->teks($item->link);
        if ($link === '') {
            $atribut = $item->link?->attributes();
            $link = $atribut !== null ? $this->teks($atribut['href']) : '';
        }
        if ($link === '') {
            $atom = $item->children(self::NS_ATOM);
            $link = isset($atom->link) ? $this->teks($atom->link['href']) : '';
        }

        $guid = $this->teks($item->guid);
        if ($guid === '') {
            $guid = $link;
        }

        $tanggal = $this->teks($item->pubDate);
        if ($tanggal === '') {
            $atom = $item->children(self::NS_ATOM);
            $tanggal = isset($atom->published) ? $this->teks($atom->published) : $this->teks($item->updated);
        }

        $author = $this->teks($item->author);
        if ($author === '') {
            $atom = $item->children(self::NS_ATOM);
            $author = isset($atom->author->name) ? $this->teks($atom->author->name) : '';
        }

        $gambar = '';
        if (isset($item->enclosure)) {
            $gambar = $this->teks($item->enclosure['url']);
        }

        if ($gambar === '') {
            $media = $item->children(self::NS_MEDIA);
            if (isset($media->content)) {
                $gambar = $this->teks($media->content->attributes()['url']);
            }
        }

        if ($gambar === '') {
            // Fallback: ambil src dari <img> pertama di konten.
            if (preg_match('~<img[^>]+src=["\']([^"\']+)["\']~i', $content, $cocok)) {
                $gambar = $cocok[1];
            }
        }

        return [
            'title' => $title,
            'link' => $link,
            'guid' => $guid,
            'description' => $description,
            'content' => $content,
            'pubDate' => $tanggal,
            'image' => $gambar,
            'author' => $author,
        ];
    }

    private function teks(mixed $nilai): string
    {
        if ($nilai instanceof SimpleXMLElement) {
            return trim((string) $nilai);
        }

        return is_scalar($nilai) ? trim((string) $nilai) : '';
    }
}