<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Point de passage unique pour toutes les images de l'application.
 *
 * Stocke une image en la redimensionnant et la compressant automatiquement si
 * elle dépasse les limites voulues, plutôt que de rejeter l'upload. La
 * validation Laravel en amont ne garde qu'un plafond absolu généreux — c'est
 * ce service qui ramène l'image à une taille raisonnable pour le web.
 *
 * Même schéma que sur freshfeed et inafrikawetrust.
 */
class ImageUploadService
{
    /** Largeur max, hauteur max, poids visé en kilo-octets, par contexte. */
    public const PRESETS = [
        'hero'    => ['width' => 2000, 'height' => 1400, 'target_kb' => 400],
        'gallery' => ['width' => 1600, 'height' => 1600, 'target_kb' => 300],
        'service' => ['width' => 1400, 'height' => 1400, 'target_kb' => 250],
        'product' => ['width' => 1200, 'height' => 1200, 'target_kb' => 200],
        'content' => ['width' => 1800, 'height' => 1400, 'target_kb' => 350],
        'avatar'  => ['width' => 400,  'height' => 400,  'target_kb' => 80],
    ];

    /** Qualité de départ, puis paliers de repli si le poids visé n'est pas atteint. */
    private const QUALITY_STEPS = [85, 78, 70, 62, 55];

    /**
     * @param  string  $directory  sous-dossier du disque public (ex. « gallery »)
     * @param  string  $preset     clé de PRESETS
     * @return string  chemin relatif à enregistrer en base
     */
    public function store(UploadedFile $file, string $directory, string $preset = 'content'): string
    {
        $config = self::PRESETS[$preset] ?? self::PRESETS['content'];

        $image = Image::read($file->getRealPath());

        // scaleDown n'agrandit jamais : une petite image déjà correcte reste nette
        $image->scaleDown(width: $config['width'], height: $config['height']);

        $targetBytes = $config['target_kb'] * 1024;
        $encoded     = null;

        foreach (self::QUALITY_STEPS as $quality) {
            $encoded = $image->toJpeg(quality: $quality);

            if (strlen((string) $encoded) <= $targetBytes) {
                break;
            }
        }

        $path = trim($directory, '/') . '/' . Str::uuid() . '.jpg';

        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }

    /**
     * Remplace une image : stocke la nouvelle AVANT de supprimer l'ancienne.
     * En cas d'échec d'écriture, l'existant reste en place.
     */
    public function replace(UploadedFile $file, ?string $previousPath, string $directory, string $preset = 'content'): string
    {
        $path = $this->store($file, $directory, $preset);

        $this->delete($previousPath);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Plafond de validation commun à tous les formulaires, en kilo-octets. */
    public static function maxUploadKb(): int
    {
        return 12288;   // 12 Mo : au-delà, c'est le serveur qu'on protège
    }

    /** Règle de validation réutilisable dans les contrôleurs. */
    public static function rules(bool $required = false): array
    {
        return array_filter([
            $required ? 'required' : 'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:' . self::maxUploadKb(),
        ]);
    }
}
