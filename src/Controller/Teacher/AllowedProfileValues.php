<?php
namespace App\Controller\Teacher;

final class AllowedProfileValues
{
    /** @return string[] */
    public function languages(): array
    {
        return ['fr', 'en', 'ar', 'es']; // ou chargé depuis la DB/config
    }

    /** @return string[] */
    public function subjects(): array
    {
        // ex : tajwid, mémorisation, lecture, tadriss kids, etc.
        return ['tajwid', 'memorization', 'reading', 'beginner', 'kids'];
    }
}
