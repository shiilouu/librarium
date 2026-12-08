<?php
// Book cover helpers, shared by the shop and the admin pages.
//
// Where a cover comes from, in this order:
//   1. books.cover_image  (uploaded by the admin on the Books page)
//   2. assets/images/covers/{ISBN}.jpg  (cover files kept in the repo)
//   3. nothing: bookCover() then draws a colored cover with the title

if (!function_exists('coverUrl')) {
    function coverUrl(array $book): string
    {
        $uploaded = trim((string) ($book['cover_image'] ?? ''));
        if ($uploaded !== '') {
            return $uploaded;
        }
        $isbn = preg_replace('/\D/', '', (string) ($book['isbn'] ?? ''));
        if ($isbn !== '' && is_file(__DIR__ . '/../assets/images/covers/' . $isbn . '.jpg')) {
            return BASE_URL . '/assets/images/covers/' . $isbn . '.jpg';
        }
        return '';
    }
}
