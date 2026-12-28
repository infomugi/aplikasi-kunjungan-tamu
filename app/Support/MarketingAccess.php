<?php
namespace App\Support;

final class MarketingAccess
{
    public static function authorize(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->isEditorBerita() || $user->punyaHakAkses('editor-berita')), 403);
    }
}
