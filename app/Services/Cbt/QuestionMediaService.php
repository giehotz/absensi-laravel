<?php

namespace App\Services\Cbt;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class QuestionMediaService
{
    public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    public const MAX_AUDIO_BYTES = 10 * 1024 * 1024;

    private const WEBP_QUALITY = 82;

    private const MAX_IMAGE_WIDTH = 1600;

    /**
     * @var array<int, string>
     */
    private const FORBIDDEN_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'form',
        'input',
        'textarea',
        'select',
        'option',
        'button',
        'meta',
        'link',
        'base',
        'svg',
        'math',
    ];

    /**
     * @var array<int, string>
     */
    private const URL_ATTRIBUTES = ['href', 'src', 'action', 'poster', 'background', 'cite', 'longdesc'];

    /**
     * @var array<string, int>
     */
    private const IMAGE_TYPES = [
        'png' => IMAGETYPE_PNG,
        'jpg' => IMAGETYPE_JPEG,
        'gif' => IMAGETYPE_GIF,
        'webp' => IMAGETYPE_WEBP,
    ];

    public function processHtml(?string $html, int $bankId, int $questionType, int $questionNumber): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        [$dom, $root] = $this->loadHtml($html);

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->extractBase64Images($root, $dom, $bankId, $questionType, $questionNumber);
        $this->extractBase64Audio($root, $bankId, $questionType, $questionNumber);
        $this->sanitizeNode($root);

        return trim($this->innerHtml($dom, $root));
    }

    /**
     * @return array{name: string, path: string, mime: string|null, size: int}
     */
    public function storeAttachment(UploadedFile $file, int $bankId): array
    {
        $extension = preg_replace('/[^a-z0-9]/', '', Str::lower($file->getClientOriginalExtension() ?: $file->extension())) ?: 'bin';

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
            $binary = (string) @file_get_contents($file->getRealPath());
            if ($binary !== '') {
                $fallbackExt = $extension === 'jpeg' ? 'jpg' : $extension;
                [$finalBinary, $finalExt] = $this->convertBinaryToWebp($binary, $fallbackExt);
                $filename = 'att_'.Str::lower(Str::random(10)).'.'.$finalExt;
                $path = "cbt/bank_soal/{$bankId}/attachments/{$filename}";

                if (Storage::disk('public')->put($path, $finalBinary)) {
                    return [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime' => $finalExt === 'webp' ? 'image/webp' : $file->getMimeType(),
                        'size' => strlen($finalBinary),
                    ];
                }
            }
        }

        $filename = 'att_'.Str::lower(Str::random(10)).'.'.$extension;

        $path = $file->storeAs("cbt/bank_soal/{$bankId}/attachments", $filename, 'public');

        return [
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    public function deleteFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'cbt/bank_soal/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * @param  array<int, array{path?: string}>|null  $attachments
     */
    public function deleteAttachments(?array $attachments): void
    {
        foreach ($attachments ?? [] as $attachment) {
            $this->deleteFile($attachment['path'] ?? null);
        }
    }

    public function deleteHtmlMedia(?string $html, int $bankId): void
    {
        $html = trim((string) $html);

        if ($html === '') {
            return;
        }

        [$dom, $root] = $this->loadHtml($html);

        if (! $root instanceof DOMElement) {
            return;
        }

        foreach ($root->getElementsByTagName('img') as $image) {
            $src = $image->getAttribute('src');
            $prefix = "/storage/cbt/bank_soal/{$bankId}/";

            $position = strpos($src, $prefix);

            if ($position === false) {
                continue;
            }

            $relativePath = substr($src, $position + strlen('/storage/'));

            if (str_contains($relativePath, '..')) {
                continue;
            }

            $this->deleteFile($relativePath);
        }
    }

    public function deleteBankMedia(int $bankId): void
    {
        Storage::disk('public')->deleteDirectory("cbt/bank_soal/{$bankId}");
    }

    public function storeBinaryImage(string $binary, string $extension, int $bankId, string $subdirectory, string $filenamePrefix): ?string
    {
        $extension = match (Str::lower($extension)) {
            'jpeg', 'jpg' => 'jpg',
            'png' => 'png',
            'gif' => 'gif',
            'webp' => 'webp',
            default => null,
        };

        if ($extension === null || $binary === '' || strlen($binary) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $imageInfo = @getimagesizefromstring($binary);

        if (! is_array($imageInfo) || ($imageInfo[2] ?? null) !== self::IMAGE_TYPES[$extension]) {
            return null;
        }

        [$finalBinary, $finalExtension] = $this->convertBinaryToWebp($binary, $extension);

        $subdirectory = trim(preg_replace('/[^a-z0-9_\/-]/i', '', $subdirectory) ?? '', '/');
        $filename = $filenamePrefix.'_'.Str::lower(Str::random(10)).'.'.$finalExtension;
        $path = "cbt/bank_soal/{$bankId}".($subdirectory !== '' ? "/{$subdirectory}" : '')."/{$filename}";

        if (! Storage::disk('public')->put($path, $finalBinary)) {
            return null;
        }

        return $path;
    }

    /**
     * @return array<int, string>
     */
    public function collectStoragePaths(?string $html, int $bankId): array
    {
        $html = trim((string) $html);

        if ($html === '') {
            return [];
        }

        [$dom, $root] = $this->loadHtml($html);

        if (! $root instanceof DOMElement) {
            return [];
        }

        $paths = [];
        $prefix = "/storage/cbt/bank_soal/{$bankId}/";

        foreach ($root->getElementsByTagName('img') as $image) {
            $src = $image->getAttribute('src');
            $position = strpos($src, $prefix);

            if ($position === false) {
                continue;
            }

            $path = substr($src, $position + strlen('/storage/'));

            if (! str_contains($path, '..')) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @return array{0: DOMDocument, 1: DOMNode|null}
     */
    private function loadHtml(string $html): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="UTF-8"><cbt-root>'.$html.'</cbt-root>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return [$dom, $dom->getElementsByTagName('cbt-root')->item(0)];
    }

    private function innerHtml(DOMDocument $dom, DOMNode $root): string
    {
        $html = '';

        foreach ($root->childNodes as $child) {
            $html .= $dom->saveHTML($child);
        }

        return $html;
    }

    private function extractBase64Images(DOMElement $root, DOMDocument $dom, int $bankId, int $questionType, int $questionNumber): void
    {
        foreach ($root->getElementsByTagName('img') as $image) {
            $src = trim($image->getAttribute('src'));

            if (! preg_match('#^data:image/([a-z0-9.+-]+);base64,(.+)$#is', $src, $matches)) {
                continue;
            }

            $extension = match (Str::lower($matches[1])) {
                'jpeg', 'jpg' => 'jpg',
                'png' => 'png',
                'gif' => 'gif',
                'webp' => 'webp',
                default => null,
            };

            $image->removeAttribute('srcset');

            if ($extension === null) {
                $image->removeAttribute('src');

                continue;
            }

            $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);

            if ($binary === false || $binary === '' || strlen($binary) > self::MAX_IMAGE_BYTES) {
                $image->removeAttribute('src');

                continue;
            }

            $imageInfo = @getimagesizefromstring($binary);

            if (! is_array($imageInfo) || ($imageInfo[2] ?? null) !== self::IMAGE_TYPES[$extension]) {
                $image->removeAttribute('src');

                continue;
            }

            [$finalBinary, $finalExtension] = $this->convertBinaryToWebp($binary, $extension);

            $filename = "img_{$questionType}_{$questionNumber}_".Str::lower(Str::random(10)).".{$finalExtension}";
            $path = "cbt/bank_soal/{$bankId}/{$filename}";

            try {
                $stored = Storage::disk('public')->put($path, $finalBinary);
            } catch (Throwable) {
                $stored = false;
            }

            if (! $stored) {
                $image->removeAttribute('src');

                continue;
            }

            $image->setAttribute('src', Storage::disk('public')->url($path));
        }
    }

    private function extractBase64Audio(DOMElement $root, int $bankId, int $questionType, int $questionNumber): void
    {
        foreach ($root->getElementsByTagName('audio') as $audio) {
            $src = trim($audio->getAttribute('src'));

            if (! preg_match('#^data:audio/([a-z0-9.+-]+);base64,(.+)$#is', $src, $matches)) {
                continue;
            }

            $extension = match (Str::lower($matches[1])) {
                'mpeg', 'mp3' => 'mp3',
                'ogg', 'oga' => 'ogg',
                'wav', 'wave', 'x-wav' => 'wav',
                'webm' => 'webm',
                'mp4', 'm4a', 'x-m4a' => 'm4a',
                default => null,
            };

            if ($extension === null) {
                $audio->removeAttribute('src');

                continue;
            }

            $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);

            if ($binary === false || $binary === '' || strlen($binary) > self::MAX_AUDIO_BYTES) {
                $audio->removeAttribute('src');

                continue;
            }

            $filename = "aud_{$questionType}_{$questionNumber}_".Str::lower(Str::random(10)).".{$extension}";
            $path = "cbt/bank_soal/{$bankId}/{$filename}";

            try {
                $stored = Storage::disk('public')->put($path, $binary);
            } catch (Throwable) {
                $stored = false;
            }

            if (! $stored) {
                $audio->removeAttribute('src');

                continue;
            }

            $audio->setAttribute('src', Storage::disk('public')->url($path));
        }
    }

    private function sanitizeNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = Str::lower($child->tagName);

            if (in_array($tag, self::FORBIDDEN_TAGS, true)) {
                $node->removeChild($child);

                continue;
            }

            if ($child->hasAttributes()) {
                foreach (iterator_to_array($child->attributes) as $attribute) {
                    $name = Str::lower($attribute->name);

                    if ($this->isUnsafeAttribute($name, $attribute->value, $tag)) {
                        $child->removeAttributeNode($attribute);
                    }
                }
            }

            $this->sanitizeNode($child);
        }
    }

    private function isUnsafeAttribute(string $name, string $value, string $tag): bool
    {
        if (str_starts_with($name, 'on') || in_array($name, ['srcdoc', 'srcset', 'formaction'], true)) {
            return true;
        }

        if ($name === 'style') {
            return (bool) preg_match('/(expression|javascript\s*:|@import|behavior\s*:|url\s*\()/i', $value);
        }

        if (! in_array($name, self::URL_ATTRIBUTES, true)) {
            return false;
        }

        $url = trim($value);

        if ($url === '' || str_starts_with($url, '#')) {
            return false;
        }

        if (! preg_match('#^([a-z][a-z0-9+.-]*):#i', $url, $matches)) {
            return false;
        }

        $scheme = Str::lower($matches[1]);

        if ($scheme === 'mailto' || $scheme === 'tel') {
            return $name !== 'href';
        }

        return ! in_array($scheme, ['http', 'https'], true);
    }

    /**
     * Kompres dan konversi biner gambar ke format WebP menggunakan GD.
     *
     * @return array{0: string, 1: string}
     */
    private function convertBinaryToWebp(string $binary, string $fallbackExtension): array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return [$binary, $fallbackExtension];
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            return [$binary, $fallbackExtension];
        }

        try {
            if (function_exists('imagepalettetotruecolor')) {
                @imagepalettetotruecolor($image);
            }
            @imagealphablending($image, false);
            @imagesavealpha($image, true);

            $width = imagesx($image);
            if ($width > self::MAX_IMAGE_WIDTH && function_exists('imagescale')) {
                $scaled = @imagescale($image, self::MAX_IMAGE_WIDTH, -1, IMG_BICUBIC);
                if ($scaled !== false) {
                    imagedestroy($image);
                    $image = $scaled;
                    @imagealphablending($image, false);
                    @imagesavealpha($image, true);
                }
            }

            ob_start();
            $encoded = @imagewebp($image, null, self::WEBP_QUALITY);
            $webpBinary = ob_get_clean();

            if ($encoded && is_string($webpBinary) && $webpBinary !== '') {
                return [$webpBinary, 'webp'];
            }
        } catch (Throwable) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
        } finally {
            imagedestroy($image);
        }

        return [$binary, $fallbackExtension];
    }
}
