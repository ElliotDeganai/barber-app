<?php

namespace Database\Seeders;

use App\Models\ContentBlock;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Contenu éditable depuis /admin (pattern CMS repris de FreshFeed).
 * Chaque bloc est identifié par le trio page + section + key.
 * Les blocs de type "image" sont créés vides : le barbier téléverse depuis le back office.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = [
            // --- Accueil ---
            ['home', 'hero', 'greeting',  'text',     'Bonsoir',                                   null],
            ['home', 'hero', 'title',     'text',     'La coupe ne s\'improvise pas.',             null],
            ['home', 'hero', 'subtitle',  'textarea', 'Un seul fauteuil, un seul barbier. Chaque créneau est ouvert à la main.', null],
            ['home', 'hero', 'cta',       'text',     'Réserver un créneau',                       null],
            ['home', 'hero', 'image',     'image',    null,                                        null],

            ['home', 'arguments', 'arg1_title', 'text', 'Sur rendez-vous',        'calendar'],
            ['home', 'arguments', 'arg1_text',  'text', 'Validation sous 24 h.',  null],
            ['home', 'arguments', 'arg2_title', 'text', 'Fidélité',               'award'],
            ['home', 'arguments', 'arg2_text',  'text', 'Tarif réduit dès la deuxième visite dans le mois.', null],
            ['home', 'arguments', 'arg3_title', 'text', 'Produits au salon',      'shopping-bag'],
            ['home', 'arguments', 'arg3_text',  'text', 'Sélection testée en cabine.', null],

            // --- Galerie ---
            ['gallery', 'header', 'title',    'text',     'Réalisations',  null],
            ['gallery', 'header', 'subtitle', 'textarea', 'Un aperçu du travail du salon, mis à jour régulièrement.', null],

            // --- Produits ---
            ['products', 'header', 'title',    'text',     'Produits',      null],
            ['products', 'header', 'subtitle', 'textarea', 'Disponibles uniquement au salon — aucune vente en ligne.', null],

            // --- Réservation ---
            ['booking', 'intro', 'title',  'text',     'Réserver',  null],
            ['booking', 'intro', 'notice', 'textarea', 'Votre demande est envoyée au barbier, qui la confirme ou vous propose un autre créneau.', null],
        ];

        foreach ($blocks as $i => [$page, $section, $key, $type, $value, $icon]) {
            ContentBlock::updateOrCreate(
                ['page' => $page, 'section' => $section, 'key' => $key],
                [
                    'type'         => $type,
                    'value'        => $value,
                    'icon'         => $icon,
                    'position'     => $i,
                    'is_published' => true,
                ],
            );
        }

        $this->seedLegalPages();
    }

    /**
     * §13 — pages légales obligatoires.
     * ⚠ Ce sont des SQUELETTES à compléter, pas des textes juridiquement valables.
     * Les mentions légales et la politique RGPD doivent citer l'identité réelle de
     * l'exploitant, l'hébergeur et les traitements effectivement mis en œuvre.
     */
    private function seedLegalPages(): void
    {
        $pages = [
            [
                'slug'  => 'mentions-legales',
                'title' => 'Mentions légales',
                'body'  => "## Éditeur du site\n\n[Raison sociale] — [forme juridique]\n[Adresse]\n[Numéro d'identification / IDE]\n[Email de contact]\n\n## Hébergeur\n\n[Nom de l'hébergeur]\n[Adresse]\n\n## Propriété intellectuelle\n\nL'ensemble des contenus (textes, photographies) est la propriété de l'éditeur, sauf mention contraire.",
            ],
            [
                'slug'  => 'confidentialite',
                'title' => 'Politique de confidentialité',
                'body'  => "## Données collectées\n\nNom, adresse email, numéro de téléphone, historique des rendez-vous, montant des dettes éventuelles.\n\n## Finalité\n\nGestion des réservations, contact en cas de modification d'un rendez-vous, suivi de la fidélité.\n\n## Durée de conservation\n\n[À définir — par exemple 3 ans après le dernier rendez-vous.]\n\n## Vos droits\n\nAccès, rectification, effacement, portabilité et opposition. Écrire à [email de contact].\n\n## Connexion via réseaux sociaux\n\nEn cas de connexion via Instagram, Facebook ou TikTok, seules les données de profil de base sont récupérées (identifiant, nom, email lorsqu'il est communiqué).",
            ],
            [
                'slug'  => 'cookies',
                'title' => 'Gestion des cookies',
                'body'  => "Le site utilise uniquement des cookies techniques nécessaires au fonctionnement de la session et de l'authentification. Aucun cookie publicitaire ni de mesure d'audience tierce n'est déposé.",
            ],
            [
                'slug'  => 'annulation',
                'title' => "Conditions d'annulation",
                'body'  => "## Validation\n\nToute demande de rendez-vous est soumise à validation par le barbier. Une réponse est apportée sous 24 heures.\n\n## Annulation\n\nL'annulation est possible jusqu'à 12 heures avant l'heure du rendez-vous, directement depuis votre espace client. Passé ce délai, contactez le salon.\n\n## Annulations répétées\n\nDes annulations tardives répétées peuvent entraîner la suspension de l'accès à la réservation en ligne.\n\n## Paiement\n\nLe règlement s'effectue exclusivement au salon. Aucun paiement n'est encaissé en ligne.",
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page + ['is_published' => true]);
        }
    }
}
