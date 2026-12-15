<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\ClientAuth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Services\ImageLibrary;

/**
 * Catalogue photographs: what we sell, and the pictures on social posts.
 *
 * /files is behind the staff guard, which is right for receipts and wrong
 * for these: it meant a client browsing the catalogue saw nothing at all,
 * while the pictures sat in the database.
 *
 * Signed in as staff or as a client, because the picture should be no
 * more public than the page that shows it.
 *
 * This cannot name a file. It takes an image row's own id, looks it up in
 * one of the catalogue image tables, and refuses unless the thing it
 * belongs to is still active. There is no path from here to the rest of
 * storage.
 */
class CatalogueImageController extends Controller
{
    /** Signed in as staff, or as a client in the portal. */
    public function catalogue(Request $request): void
    {
        if (!Auth::check() && !ClientAuth::check()) {
            throw new HttpException(404, 'Not found.');
        }

        $this->send($request);
    }

    private function send(Request $request): void
    {
        $image = ImageLibrary::catalogueImage(
            (string) $request->param('kind'),
            $request->paramInt('id')
        );

        if (!$image) {
            throw new HttpException(404, 'Not found.');
        }

        // A card wants the thumbnail; a lightbox wants the picture.
        $wantThumb = $request->query('size') === 'thumb' && !empty($image['thumb_path']);
        $relative  = (string) ($wantThumb ? $image['thumb_path'] : $image['file_path']);

        $full = realpath(STORAGE_PATH . '/' . $relative);
        $root = realpath(STORAGE_PATH . '/uploads');

        if (!$full || !$root || !str_starts_with($full, $root) || !is_file($full)) {
            throw new HttpException(404, 'Not found.');
        }

        $mime = 'image/jpeg';

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $full) ?: $mime;
            finfo_close($finfo);
        }

        // Only ever a picture, whatever ended up on disk under that row.
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            throw new HttpException(404, 'Not found.');
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($full));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        readfile($full);
        exit;
    }
}
