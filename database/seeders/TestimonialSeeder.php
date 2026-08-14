<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Avis de démarrage — à remplacer par de vrais retours depuis /admin/avis.
 */
class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            ['author' => 'Karim B.',   'role' => 'Client depuis 3 ans', 'quote' => 'Le seul endroit où je n\'ai jamais eu à réexpliquer ce que je voulais. Il retient.', 'avatar_seed' => 1],
            ['author' => 'Sofiane M.', 'role' => 'Habitué',             'quote' => 'Prise de rendez-vous en trente secondes, et le créneau est toujours tenu.',            'avatar_seed' => 2],
            ['author' => 'Thomas L.',  'role' => 'Client',              'quote' => 'Dégradé net, barbe impeccable. Le rasage à la serviette chaude vaut le détour.',      'avatar_seed' => 3],
        ];

        foreach ($testimonials as $i => $testimonial) {
            Testimonial::updateOrCreate(
                ['author' => $testimonial['author']],
                $testimonial + ['rating' => 5, 'is_published' => true, 'position' => $i],
            );
        }
    }
}
