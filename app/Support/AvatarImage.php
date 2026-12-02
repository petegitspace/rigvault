<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AvatarImage
{
    public function encode(UploadedFile $upload): string
    {
        $source = match ($upload->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($upload->getPathname()),
            'image/png' => @imagecreatefrompng($upload->getPathname()),
            default => false,
        };

        if ($source === false) {
            throw ValidationException::withMessages(['avatar' => 'Choose a JPEG or PNG that can be opened as an image.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 512 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if ($target === false) {
            throw new RuntimeException('Unable to create an avatar image.');
        }

        // Flatten transparent pixels before encoding a new image from the decoded pixels.
        imagefill($target, 0, 0, 0xffffff);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new RuntimeException('Unable to prepare the avatar encoder.');
        }

        try {
            if (! imagejpeg($target, $stream, 85) || ! rewind($stream)) {
                throw new RuntimeException('Unable to encode the avatar image.');
            }

            $jpeg = stream_get_contents($stream);
            if ($jpeg === false || $jpeg === '') {
                throw new RuntimeException('The avatar encoder produced no image.');
            }

            return $jpeg;
        } finally {
            fclose($stream);
        }
    }
}
