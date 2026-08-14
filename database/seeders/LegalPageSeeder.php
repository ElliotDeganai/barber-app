<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * §13 — pages légales.
 * ⚠ Squelettes à compléter, PAS des textes juridiquement valables.
 */
class LegalPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            ['slug' => 'mentions-legales', 'title' => 'Mentions légales',
             'body' => "## Éditeur du site\n\n[Raison sociale] — [forme juridique]\n[Adresse]\n[Numéro d'identification]\n[Email de contact]\n\n## Hébergeur\n\n[Nom]\n[Adresse]"],

            ['slug' => 'confidentialite', 'title' => 'Politique de confidentialité',
             'body' => "## Données collectées\n\nNom, email, téléphone, historique des rendez-vous, dettes éventuelles.\n\n## Finalité\n\nGestion des réservations et suivi de la fidélité.\n\n## Durée de conservation\n\n[À définir]\n\n## Vos droits\n\nAccès, rectification, effacement, portabilité, opposition. Écrire à [email]."],

            ['slug' => 'cookies', 'title' => 'Gestion des cookies',
             'body' => "Seuls des cookies techniques nécessaires à la session et à l'authentification sont déposés. Aucun cookie publicitaire ni de mesure d'audience tierce."],

            ['slug' => 'annulation', 'title' => "Conditions d'annulation",
             'body' => "## Validation\n\nToute demande est soumise à validation du barbier.\n\n## Annulation\n\nPossible jusqu'au délai indiqué dans votre espace client. Passé ce délai, contactez le salon.\n\n## Paiement\n\nLe règlement s'effectue exclusivement au salon."],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page + ['is_published' => true]);
        }
    }
}
