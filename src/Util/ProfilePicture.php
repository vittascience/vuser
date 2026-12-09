<?php

namespace User\Util;

use Utils\ImageManager;
use Utils\Traits\UploadTrait;

/** Photo de profil envoyée par l'utilisateur : redimensionnée, vignette, stockée en local et sur S3. */
class ProfilePicture
{
    use UploadTrait {
        UploadTrait::__construct as private initS3Upload;
    }

    private const S3_PREFIX = 'user_data/user_img';

    public function __construct()
    {
        $this->initS3Upload(null, $_SESSION ?? []);
    }

    /**
     * Enregistre le fichier envoyé (entrée de $_FILES) et rend le nom de la photo, ou false en cas d'échec.
     */
    public function store(array $file): string|false
    {
        $extension = explode('/', $file['type'])[1];
        $fileId = md5(uniqid());
        $fileName = $fileId . '.' . $extension;
        $thumbnailName = $fileId . '_thumbnail.' . $extension;

        $s3Only = $this->isS3OnlyMode();
        $dir = $s3Only ? rtrim(sys_get_temp_dir(), '/') . '/' : self::localDirectory();
        $path = $dir . $fileName;
        $thumbnailPath = $dir . $thumbnailName;

        $images = ImageManager::getSharedInstance();
        if (!$images->resizeToDimension(100, $file['tmp_name'], $extension, $path)) {
            return false;
        }
        if (!$images->makeThumbnail($path, $thumbnailPath, 400)) {
            return false;
        }
        if (!unlink($file['tmp_name'])) {
            return false;
        }

        $pictureUploaded = $this->uploadToS3($path, $fileName);
        $thumbnailUploaded = $this->uploadToS3($thumbnailPath, $thumbnailName);
        $uploaded = $pictureUploaded && $thumbnailUploaded;
        if (!$uploaded) {
            error_log("Upload S3 partiel/échoué pour {$fileName} (non bloquant)");
        }
        if ($s3Only) {
            @unlink($path);
            @unlink($thumbnailPath);
            if (!$uploaded) {
                return false;
            }
        }
        return $fileName;
    }

    /**
     * Supprime une ancienne photo envoyée et sa vignette ; les avatars fournis (alphabet, icônes) sont gardés.
     */
    public function discard(?string $picture): void
    {
        if (empty($picture) || str_starts_with($picture, 'alphabet') || str_starts_with($picture, 'users-icons')) {
            return;
        }
        [$name, $extension] = explode('.', $picture);
        $files = [$picture, "{$name}_thumbnail.{$extension}"];
        if (!$this->isS3OnlyMode()) {
            foreach ($files as $file) {
                if (file_exists(self::localDirectory() . $file)) {
                    unlink(self::localDirectory() . $file);
                }
            }
        }
        foreach ($files as $file) {
            $this->deleteFromS3(self::S3_PREFIX . '/' . $file);
        }
    }

    private function uploadToS3(string $path, string $fileName): bool
    {
        try {
            $mimeType = @mime_content_type($path) ?: 'application/octet-stream';
            return $this->uploadFileToS3($path, self::S3_PREFIX . '/' . $fileName, $mimeType);
        } catch (\Throwable $e) {
            error_log('Exception upload S3 photo de profil : ' . $e->getMessage());
            return false;
        }
    }

    private static function localDirectory(): string
    {
        return __DIR__ . '/../../../../../public/content/user_data/user_img/';
    }
}
