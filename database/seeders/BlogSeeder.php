<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $coach = User::where('role', 'coach')->first();
        
        if (!$coach) {
            return;
        }

        $blogs = [
            [
                'title' => 'HubFC Wins Regional Youth Championship',
                'excerpt' => 'An incredible performance by our under-15 squad secures the regional title in a thrilling final match.',
                'content' => 'HubFC U-15 team wins regional championship with a 3-1 victory.',
                'cover_image' => 'https://images.unsplash.com/photo-1579952363873-27f3bade9f55?w=800',
                'read_time' => 5,
                'components' => [
                    ['type' => 'heading', 'level' => 2, 'content' => 'Historic Victory'],
                    ['type' => 'paragraph', 'content' => 'In an unforgettable match that will be remembered for years to come, HubFC\'s under-15 team delivered a masterclass performance to clinch the Regional Youth Championship. The final score of 3-1 against our long-time rivals Highland Rovers showcased the dedication and skill our players have developed throughout the season.'],
                    ['type' => 'image', 'url' => 'https://images.unsplash.com/photo-1522778119026-d647f0596c20?w=800', 'caption' => 'Team celebration after the final whistle'],
                    ['type' => 'heading', 'level' => 3, 'content' => 'Match Highlights'],
                    ['type' => 'paragraph', 'content' => 'The match started with high intensity, with both teams creating early chances. Our captain scored a stunning opener in the 24th minute with a powerful strike from outside the box. The second half saw even more drama, with two additional goals sealed by brilliant teamwork and tactical discipline.'],
                    ['type' => 'paragraph', 'content' => 'Coach Martinez praised the team\'s resilience: "These young players have shown incredible growth this season. Their commitment to training and team spirit has paid off in the most rewarding way possible."'],
                ],
            ],
            [
                'title' => 'New Training Facility Opens at LearningHub Academy',
                'excerpt' => 'State-of-the-art sports complex now available for all HubFC teams, featuring modern equipment and dedicated coaching zones.',
                'content' => 'LearningHub Academy opens new training facility with world-class features.',
                'cover_image' => 'https://images.unsplash.com/photo-1556816723-1ce827b9cfbb?w=800',
                'read_time' => 4,
                'components' => [
                    ['type' => 'paragraph', 'content' => 'LearningHub Academy is proud to announce the official opening of our brand new training facility, designed specifically to elevate the development of HubFC players across all age groups.'],
                    ['type' => 'heading', 'level' => 3, 'content' => 'World-Class Features'],
                    ['type' => 'paragraph', 'content' => 'The facility includes three full-size pitches with professional-grade turf, a dedicated goalkeeper training zone, and modern changing rooms with recovery areas. Indoor training halls equipped with video analysis technology allow coaches to provide detailed feedback.'],
                    ['type' => 'image', 'url' => 'https://images.unsplash.com/photo-1551958219-acbc608c6377?w=800', 'caption' => 'The new training pitch under lights'],
                    ['type' => 'paragraph', 'content' => 'Director of Football, Sarah Chen, stated: "This investment reflects our commitment to providing the best possible environment for player development. We want every child at HubFC to have access to facilities that match their ambitions."'],
                ],
            ],
            [
                'title' => 'Player Spotlight: Rising Star in Our Ranks',
                'excerpt' => 'Meet Alex Thompson, the 14-year-old midfielder who\'s been turning heads with exceptional performances this season.',
                'content' => 'Profile of Alex Thompson, HubFC\'s rising star midfielder.',
                'cover_image' => 'https://images.unsplash.com/photo-1543326727-cf6c39e8f84c?w=800',
                'read_time' => 6,
                'components' => [
                    ['type' => 'heading', 'level' => 2, 'content' => 'The Journey Begins'],
                    ['type' => 'paragraph', 'content' => 'Alex Thompson joined HubFC two years ago with raw talent and an insatiable hunger to improve. Fast forward to today, and he\'s become one of the most promising young midfielders in our academy system.'],
                    ['type' => 'paragraph', 'content' => '"From day one, Alex showed incredible work ethic," recalls Coach Martinez. "But what really sets him apart is his vision on the field and ability to read the game like players twice his age."'],
                    ['type' => 'image', 'url' => 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?w=800', 'caption' => 'Alex in action during training'],
                    ['type' => 'heading', 'level' => 3, 'content' => 'Stats That Speak'],
                    ['type' => 'paragraph', 'content' => 'This season alone, Alex has contributed 12 goals and 15 assists in 22 appearances. His passing accuracy of 87% and ability to control the tempo of matches has made him indispensable to our tactical approach.'],
                    ['type' => 'paragraph', 'content' => 'When asked about his success, Alex remains humble: "It\'s all about the team. My teammates make me look good, and our coaches have taught me so much. I just want to keep improving and help HubFC win more trophies."'],
                ],
            ],
            [
                'title' => 'Community Outreach: Football for Everyone',
                'excerpt' => 'HubFC launches free weekend coaching clinics for local youth, part of our commitment to making football accessible to all.',
                'content' => 'HubFC launches free weekend coaching clinics for local community.',
                'cover_image' => 'https://images.unsplash.com/photo-1526232761682-d26e03ac148e?w=800',
                'read_time' => 3,
                'components' => [
                    ['type' => 'paragraph', 'content' => 'In partnership with LearningHub Academy, HubFC is launching a new community initiative that brings free football coaching to children from all backgrounds across our local area.'],
                    ['type' => 'heading', 'level' => 3, 'content' => 'More Than Just Football'],
                    ['type' => 'paragraph', 'content' => 'These Saturday morning sessions, running from 9 AM to 12 PM, focus not only on developing football skills but also on building confidence, teamwork, and healthy lifestyle habits. Qualified HubFC coaches lead the sessions with support from senior players who volunteer as mentors.'],
                    ['type' => 'image', 'url' => 'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800', 'caption' => 'Young players learning new skills'],
                    ['type' => 'paragraph', 'content' => '"We believe every child deserves the opportunity to enjoy football and develop their potential," says Community Director Lisa Wong. "Football teaches valuable life lessons about dedication, respect, and working together toward common goals."'],
                    ['type' => 'link', 'url' => '#', 'text' => 'Register for free weekend clinics →'],
                ],
            ],
        ];

        foreach ($blogs as $blogData) {
            Blog::create([
                ...$blogData,
                'user_id' => $coach->id,
                'status' => Blog::STATUS_APPROVED,
                'approved_by' => $coach->id,
                'approved_at' => now()->subDays(rand(1, 30)),
                'created_at' => now()->subDays(rand(1, 30)),
            ]);
        }
    }
}

