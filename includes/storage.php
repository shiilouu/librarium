<?php
// includes/storage.php
// Uploads a book cover to Supabase Storage (bucket: book-covers) and returns its public link.
// Vercel does not keep uploaded files, so covers cannot be saved in the project folder.
//
// Keys, in this order:
//   1. Environment Variables (Vercel):  SUPABASE_URL, SUPABASE_SECRET_KEY
//   2. config/config.local.php (laptop): 'supabase_url', 'supabase_secret_key'
// Never commit the secret key.

const COVER_BUCKET = 'book-covers';
const COVER_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

/**
 * Checks the uploaded file, sends it to Supabase and returns the public link
 * to save in books.cover_image.
 *
 * Throws RuntimeException with a message that is safe to show on the page.
 * Only call it when the admin actually chose a file (error is not UPLOAD_ERR_NO_FILE).
 */
function uploadCover(array $file): string
{
    // 1. Did the upload itself work?
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('The cover is too big. Please use an image of 2 MB or less.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The cover could not be uploaded. Please try again.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('The cover could not be uploaded. Please try again.');
    }

    // 2. Size and real type (look inside the file, do not trust the name)
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > COVER_MAX_BYTES) {
        throw new RuntimeException('The cover is too big. Please use an image of 2 MB or less.');
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('The cover must be a JPG, PNG or WEBP image.');
    }

    // 3. Keys
    global $config;
    $baseUrl = rtrim((string) (getenv('SUPABASE_URL') ?: ($config['supabase_url'] ?? '')), '/');
    $secret  = (string) (getenv('SUPABASE_SECRET_KEY') ?: ($config['supabase_secret_key'] ?? ''));
    if ($baseUrl === '' || $secret === '') {
        error_log('uploadCover: SUPABASE_URL or SUPABASE_SECRET_KEY is not set.');
        throw new RuntimeException('Cover upload is not set up yet. Ask Shelo for the Supabase keys.');
    }

    // 4. New unique name, so two books never overwrite each other's cover
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $body = file_get_contents($tmp);
    if ($body === false) {
        throw new RuntimeException('The cover could not be uploaded. Please try again.');
    }

    // 5. Upload with cURL
    $ch = curl_init($baseUrl . '/storage/v1/object/' . COVER_BUCKET . '/' . $name);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $secret,
            'apikey: ' . $secret,
            'Content-Type: ' . $mime,
        ],
    ]);
    $response = curl_exec($ch);
    $status   = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($response === false || $status < 200 || $status >= 300) {
        // Details go to the log (never show keys or server text on the page)
        error_log('uploadCover failed. HTTP ' . $status . ' ' . $curlErr . ' ' . (string) $response);
        throw new RuntimeException('The cover could not be uploaded. Please try again.');
    }

    // 6. Public link to save in books.cover_image
    return $baseUrl . '/storage/v1/object/public/' . COVER_BUCKET . '/' . $name;
}
