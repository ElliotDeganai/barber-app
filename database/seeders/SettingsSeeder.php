<?php

namespace Database\Seeders;

use App\Models\SettingGroup;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Amorce du contenu et des réglages.
 *
 * Ce seeder ne fait que POSER les valeurs de départ : une fois en base, tout
 * — y compris les libellés et les aides — se modifie depuis /admin/contenu.
 * Relançable sans risque : updateOrCreate ne touche pas aux valeurs déjà
 * saisies par le barbier, seulement à la documentation des champs.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $this->cleanupLegacyKeys();
        $this->groups();
        $this->contentFields();
        $this->parameterFields();
    }

    /**
     * L'ancienne table content_blocks utilisait la section « arguments », le
     * schéma actuel utilise « args ». Les clés migrées feraient doublon et
     * apparaîtraient dans une section fantôme : on les supprime.
     */
    private function cleanupLegacyKeys(): void
    {
        SiteSetting::where('key', 'like', 'home.%')->delete();          // anciennes clés à points
        SiteSetting::where('key', 'like', 'home_args_%')->delete();
        SiteSetting::where('key', 'like', 'home_arguments_%')->delete();
        SettingGroup::whereIn('key', ['home_args', 'home_arguments'])->delete();  // ancienne section « arguments »
        SettingGroup::whereIn('key', ['home_arguments'])->delete();
    }

    private function groups(): void
    {
        $groups = [
            ['home_hero',    'Accueil — Bandeau',        'Le grand bloc en haut de la page, visible sans faire défiler.', 'content', 1],
            ['home_steps',   'Accueil — Comment ça marche', 'Les trois étapes expliquant le fonctionnement de la réservation.', 'content', 2],
            ['home_services','Accueil — Prestations',    'Titre et texte au-dessus de la liste des prestations.', 'content', 3],
            ['home_loyalty', 'Accueil — Fidélité',       'Le bloc qui présente les paliers de fidélité.', 'content', 4],
            ['home_reviews', 'Accueil — Avis clients',   'Titre du bloc. Les avis eux-mêmes se gèrent dans l\'onglet Avis.', 'content', 5],
            ['home_gallery', 'Accueil — Galerie',        'Titre du bandeau de photos. Les photos se gèrent dans l\'onglet Galerie.', 'content', 6],
            ['home_cta',     'Accueil — Appel final',    'La bande verte en bas de page qui invite à réserver.', 'content', 7],
            ['gallery_head', 'Page galerie',             'Titre et introduction au-dessus des photos.', 'content', 8],
            ['products_head','Page produits',            'Titre et introduction de la vitrine.', 'content', 9],
            ['booking_head', 'Parcours de réservation',  'Textes affichés pendant la prise de rendez-vous.', 'content', 10],
            ['identity',     'Identité du salon',        'Nom, adresse et téléphone, affichés dans l\'en-tête et le pied de page.', 'settings', 1],
            ['booking',      'Règles de réservation',    'Ces valeurs pilotent le calendrier et les messages vus par les clients.', 'settings', 2],
            ['pricing',      'Tarifs',                   'Le tarif est recalculé à chaque affichage et à la validation.', 'settings', 3],
            ['footer',       'Pied de page',             'Phrase de présentation affichée en bas de chaque page.', 'settings', 4],
            ['social',       'Réseaux sociaux',          'Liens du pied de page. Laisser vide pour masquer l\'icône.', 'settings', 4],
        ];

        foreach ($groups as [$key, $label, $help, $scope, $position]) {
            SettingGroup::updateOrCreate(['key' => $key], compact('label', 'help', 'scope', 'position'));
        }
    }

    private function contentFields(): void
    {
        $fields = [
            // ---- Bandeau ----
            ['home_hero_eyebrow',     'home_hero', 'Sur-titre',            'Petite ligne verte au-dessus du titre. Ex : « SUR RENDEZ-VOUS · NYON ».', 'text',     'SUR RENDEZ-VOUS · NYON'],
            ['home_hero_title',       'home_hero', 'Titre principal',      'La grande accroche. Un retour à la ligne dans le champ en crée un sur le site.', 'textarea', "La coupe\nne s'improvise pas."],
            ['home_hero_subtitle',    'home_hero', 'Texte d\'introduction','Deux lignes sous le titre : le salon en une phrase.', 'textarea', 'Un seul fauteuil, un seul barbier. Chaque créneau est ouvert à la main.'],
            ['home_hero_cta',         'home_hero', 'Bouton principal',     'Mène au parcours de réservation. Ex : « Prendre rendez-vous ».', 'text', 'Prendre rendez-vous'],
            ['home_hero_cta2',        'home_hero', 'Bouton secondaire',    'Mène à la liste des prestations. Ex : « Voir les prestations ».', 'text', 'Voir les prestations'],
            ['home_hero_image',       'home_hero', 'Photo du bandeau',     'Occupe tout le fond du bandeau. Format paysage, au moins 1600 px de large. Une photo sombre ou peu contrastée fonctionne mieux : le texte se pose dessus.', 'image', null],
            ['home_hero_image_focus', 'home_hero', 'Cadrage de la photo',  'Quelle partie garder si la photo dépasse : center, top, bottom, left, right. Le texte occupant la gauche, « right » met souvent le sujet en valeur.', 'text', 'center'],

            // ---- Comment ça marche ----
            ['home_steps_title',    'home_steps', 'Titre de la section', 'Ex : « Comment ça marche ».', 'text', 'Comment ça marche'],
            ['home_steps_subtitle', 'home_steps', 'Sous-titre',          'Une phrase qui résume le principe.', 'textarea', 'Trois étapes, aucune surprise. Le règlement se fait au salon.'],
            ['home_steps_1_icon',   'home_steps', 'Étape 1 — icône',     'Nom d\'icône Tabler, ex : scissors.', 'icon', 'scissors'],
            ['home_steps_1_title',  'home_steps', 'Étape 1 — titre',     'Deux ou trois mots.', 'text', 'Choisissez'],
            ['home_steps_1_text',   'home_steps', 'Étape 1 — texte',     'Une phrase courte.', 'textarea', 'Sélectionnez la prestation et le créneau qui vous arrange.'],
            ['home_steps_2_icon',   'home_steps', 'Étape 2 — icône',     'Nom d\'icône Tabler, ex : send.', 'icon', 'send'],
            ['home_steps_2_title',  'home_steps', 'Étape 2 — titre',     'Deux ou trois mots.', 'text', 'Envoyez'],
            ['home_steps_2_text',   'home_steps', 'Étape 2 — texte',     'Une phrase courte.', 'textarea', 'Votre demande part au barbier, qui la valide sous 24 h.'],
            ['home_steps_3_icon',   'home_steps', 'Étape 3 — icône',     'Nom d\'icône Tabler, ex : check.', 'icon', 'circle-check'],
            ['home_steps_3_title',  'home_steps', 'Étape 3 — titre',     'Deux ou trois mots.', 'text', 'Venez'],
            ['home_steps_3_text',   'home_steps', 'Étape 3 — texte',     'Une phrase courte.', 'textarea', 'Vous recevez la confirmation par email. Réglement au salon.'],

            // ---- Prestations ----
            ['home_services_title',    'home_services', 'Titre de la section', 'Ex : « Prestations ».', 'text', 'Prestations'],
            ['home_services_subtitle', 'home_services', 'Sous-titre',          'Une phrase au-dessus de la liste.', 'textarea', 'Durées réelles, tarifs affichés. Pas de supplément caché.'],

            // ---- Fidélité ----
            ['home_loyalty_title',    'home_loyalty', 'Titre de la section', 'Ex : « Programme de fidélité ».', 'text', 'Montez en puissance'],
            ['home_loyalty_subtitle', 'home_loyalty', 'Sous-titre',          'Explique le principe des paliers.', 'textarea', 'Chaque passage compte. Cinq niveaux, du Bronze au Diamant.'],

            // ---- Avis ----
            ['home_reviews_title',    'home_reviews', 'Titre de la section', 'Ex : « Ils sont passés au salon ».', 'text', 'Ils sont passés au salon'],
            ['home_reviews_subtitle', 'home_reviews', 'Sous-titre',          'Une phrase d\'introduction.', 'textarea', 'Les retours de ceux qui reviennent.'],

            // ---- Galerie ----
            ['home_gallery_title',    'home_gallery', 'Titre de la section', 'Ex : « Réalisations ».', 'text', 'Réalisations'],
            ['home_gallery_subtitle', 'home_gallery', 'Sous-titre',          'Une phrase d\'introduction.', 'textarea', 'Un aperçu du travail, mis à jour régulièrement.'],

            // ---- Appel final ----
            ['home_cta_title',    'home_cta', 'Titre',        'La phrase d\'accroche de la bande finale.', 'textarea', 'Prêt à passer au niveau supérieur ?'],
            ['home_cta_subtitle', 'home_cta', 'Sous-titre',   'Une ligne sous le titre.', 'text', 'Réponse sous 24 h · règlement au salon'],
            ['home_cta_button',   'home_cta', 'Texte du bouton', 'Ex : « Réserver maintenant ».', 'text', 'Réserver maintenant'],

            // ---- Autres pages ----
            ['gallery_header_title',    'gallery_head',  'Titre de la page', 'Ex : « Réalisations ».', 'text', 'Réalisations'],
            ['gallery_header_subtitle', 'gallery_head',  'Introduction',     'Une ou deux phrases sous le titre.', 'textarea', 'Un aperçu du travail du salon, mis à jour régulièrement.'],
            ['products_header_title',   'products_head', 'Titre de la page', 'Ex : « Produits ».', 'text', 'Produits'],
            ['products_header_subtitle','products_head', 'Introduction',     'Rappelez que la vente se fait uniquement au salon.', 'textarea', 'Disponibles uniquement au salon — aucune vente en ligne.'],
            ['booking_intro_title',     'booking_head',  'Titre',            'Ex : « Réserver ».', 'text', 'Réserver'],
            ['booking_intro_notice',    'booking_head',  'Message d\'information', 'Explique que la demande est validée par le barbier.', 'textarea', 'Votre demande est envoyée au barbier, qui la confirme ou vous propose un autre créneau.'],
        ];

        foreach ($fields as $i => [$key, $group, $label, $help, $type, $value]) {
            $setting = SiteSetting::firstOrNew(['key' => $key]);

            // La documentation est toujours rafraîchie ; la valeur seulement à la création
            $setting->fill(compact('group', 'label', 'help', 'type') + ['position' => $i]);

            if (! $setting->exists) {
                $setting->value = $value;
            }

            $setting->save();
        }
    }

    private function parameterFields(): void
    {
        $fields = [
            ['salon_name',    'identity', 'Nom du salon', 'Affiché en haut à gauche de chaque page.',                'text',     'MAISON C.', false],
            ['salon_address', 'identity', 'Adresse',      'Affichée en pied de page et dans les mentions légales.',   'textarea', '',          false],
            ['salon_phone',   'identity', 'Téléphone',    'Numéro à appeler pour les annulations hors délai.',        'text',     '',          false],

            ['response_hours',       'booking', 'Délai de réponse annoncé',        'En heures. Affiché dans la fenêtre de confirmation. C\'est un engagement, pas un automatisme.', 'number', 24, true],
            ['cancellation_hours',   'booking', 'Délai d\'annulation',             'En heures avant le rendez-vous. Passé ce délai, le bouton Annuler disparaît côté client.',     'number', 12, true],
            ['booking_lead_hours',   'booking', 'Délai minimum avant un créneau',  'En heures. Empêche une réservation pour dans dix minutes.',                                    'number', 2,  true],
            ['booking_horizon_days', 'booking', 'Profondeur du calendrier',        'En jours. Combien de temps à l\'avance les clients peuvent réserver.',                          'number', 30, true],
            ['auto_block_threshold', 'booking', 'Blocage automatique',             'Annulations sur six mois avant blocage automatique. 0 pour désactiver.',                        'number', 3,  true],

            ['price_full',          'pricing', 'Tarif plein',              'En euros. Nouveaux clients et passages anciens.',            'number', 35, true],
            ['price_loyal',         'pricing', 'Tarif fidèle',             'En euros. Si le dernier rendez-vous réalisé est récent.',    'number', 25, true],
            ['loyalty_window_days', 'pricing', 'Fenêtre du tarif fidèle',  'En jours. Au-delà, retour au tarif plein.',                  'number', 30, true],

            ['footer_tagline', 'footer', 'Phrase du pied de page', 'Une ou deux lignes sous le nom du salon, en bas de chaque page.', 'textarea', 'Barbier solo, sur rendez-vous. Chaque créneau est ouvert à la main.', false],
            ['instagram_url', 'social', 'Instagram', 'Adresse complète du profil. Laisser vide pour masquer l\'icône.', 'url', '', false],
            ['facebook_url',  'social', 'Facebook',  'Adresse complète de la page. Laisser vide pour masquer l\'icône.', 'url', '', false],
            ['tiktok_url',    'social', 'TikTok',    'Adresse complète du profil. Laisser vide pour masquer l\'icône.', 'url', '', false],
        ];

        foreach ($fields as $i => [$key, $group, $label, $help, $type, $value, $isSystem]) {
            $setting = SiteSetting::firstOrNew(['key' => $key]);
            $setting->fill(compact('group', 'label', 'help', 'type') + ['position' => $i, 'is_system' => $isSystem]);

            if (! $setting->exists) {
                $setting->value = $value;
            }

            $setting->save();
        }
    }
}
