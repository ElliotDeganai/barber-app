<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\SettingGroup;
use App\Models\SiteSetting;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * Contenu du site : un simple formulaire.
 *
 * Toutes les valeurs sont en base (table site_settings), regroupées en sections.
 * Le barbier modifie ce qu'il veut et enregistre une fois. Rien d'autre :
 * la création de champs et de sections passe par un seeder, côté développeur.
 */
class ContentController extends Controller
{
    public function index()
    {
        $groups = SettingGroup::orderBy('scope')->orderBy('position')->with('settings')->get()
            ->map(fn ($group) => [
                'key'    => $group->key,
                'label'  => $group->label,
                'help'   => $group->help,
                'fields' => $group->settings->map(fn ($s) => $this->field($s))->values(),
            ]);

        // Filet de sécurité : un réglage dont la section n'existe pas resterait
        // invisible. On le remonte dans une section reconstituée à partir de sa
        // clé de groupe, plutôt que de le laisser disparaître sans trace.
        $known    = SettingGroup::pluck('key');
        $ungrouped = SiteSetting::whereNotIn('group', $known)->orderBy('group')->orderBy('position')->get()
            ->groupBy('group')
            ->map(fn ($settings, $key) => [
                'key'    => $key,
                'label'  => ucfirst(str_replace('_', ' ', $key)),
                'help'   => 'Section non déclarée : ces champs restent modifiables, mais leur regroupement est provisoire.',
                'fields' => $settings->map(fn ($s) => $this->field($s))->values(),
            ])->values();

        return Inertia::render('Admin/Content', [
            'groups'     => $groups->concat($ungrouped)->values(),
            'legalPages' => Page::orderBy('slug')->get(['id', 'slug', 'title', 'is_published']),
        ]);
    }

    private function field(SiteSetting $setting): array
    {
        return [
            'key'       => $setting->key,
            'label'     => $setting->label ?: $setting->key,
            'help'      => $setting->help,
            'type'      => $setting->type,
            'value'     => $setting->type === 'image' ? null : $setting->value,
            'image_url' => $setting->url,
        ];
    }

    /**
     * Enregistrement de tout le formulaire en une fois.
     * Les clés sont plates (home_hero_image), donc la notation Laravel standard
     * fonctionne : validation par jokers, $request->file(), tout est direct.
     */
    public function update(Request $request, ImageUploadService $images)
    {
        $request->validate([
            'values'   => ['nullable', 'array'],
            'values.*' => ['nullable', 'string', 'max:5000'],
            'images'   => ['nullable', 'array'],
            'images.*' => ImageUploadService::rules(),
            'remove'   => ['nullable', 'array'],
        ]);

        $values  = $request->input('values', []);
        $removes = $request->input('remove', []);

        foreach (SiteSetting::all() as $setting) {
            $key = $setting->key;

            if ($setting->type !== 'image') {
                if (array_key_exists($key, $values)) {
                    $setting->update(['value' => $values[$key]]);
                }

                continue;
            }

            $file   = $request->file("images.{$key}");
            $remove = filter_var($removes[$key] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($remove && $setting->value) {
                $images->delete($setting->value);
                $setting->update(['value' => null]);
            }

            if ($file) {
                // replace() écrit la nouvelle image avant d'effacer l'ancienne :
                // en cas d'échec, on garde l'existant plutôt que de tout perdre.
                $preset = str_starts_with($key, 'home_hero') ? 'hero' : 'content';
                $setting->update(['value' => $images->replace($file, $setting->value, 'content', $preset)]);
            }
        }

        SiteSetting::flush();

        return back()->with('success', 'Contenu enregistré.');
    }
}
