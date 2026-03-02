<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\MatchStatController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\GalleryController;
use App\Models\Blog;
use App\Models\TeamSettings;
use App\Models\TeamMatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    $defaultCaptions = [
        ['title' => 'HubFC - LearningHub Academy', 'subtitle' => 'Developing confident young footballers through skill and teamwork.'],
        ['title' => 'Train Hard, Play Smart', 'subtitle' => 'Weekly sessions focused on technique, discipline, and game IQ.'],
        ['title' => 'Matchday Moments', 'subtitle' => 'Celebrating effort, fair play, and growth in every fixture.'],
        ['title' => 'Future Stars in Action', 'subtitle' => 'A safe and fun environment for players aged 7-15 to shine.'],
    ];

    $sliderDir = public_path('img/slider');
    if (!File::isDirectory($sliderDir)) {
        File::makeDirectory($sliderDir, 0755, true);
    }

    $fallbackSlides = collect(File::files($sliderDir))
        ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], true))
        ->sortBy(fn ($file) => $file->getFilename())
        ->values()
        ->map(function ($file, $index) use ($defaultCaptions) {
            $caption = $defaultCaptions[$index % count($defaultCaptions)];

            return [
                'id' => (string) $index,
                'src' => '/img/slider/'.$file->getFilename(),
                'title' => $caption['title'],
                'subtitle' => $caption['subtitle'],
                'primaryCtaLabel' => 'Join Team',
                'primaryCtaUrl' => '#join-team',
                'secondaryCtaLabel' => 'Recent Matches',
                'secondaryCtaUrl' => '#upcoming-events',
            ];
        })
        ->all();

    $storedSlides = json_decode(TeamSettings::getValue('homepage_slides', '[]') ?: '[]', true);
    $carouselImages = collect(is_array($storedSlides) ? $storedSlides : [])
        ->filter(fn ($slide) => is_array($slide) && !empty($slide['src']))
        ->map(fn ($slide, $index) => [
            'id' => $slide['id'] ?? (string) $index,
            'src' => $slide['src'],
            'title' => $slide['title'] ?? ($defaultCaptions[$index % count($defaultCaptions)]['title'] ?? 'HubFC'),
            'subtitle' => $slide['subtitle'] ?? ($defaultCaptions[$index % count($defaultCaptions)]['subtitle'] ?? ''),
            'primaryCtaLabel' => $slide['primaryCtaLabel'] ?? 'Join Team',
            'primaryCtaUrl' => $slide['primaryCtaUrl'] ?? '#join-team',
            'secondaryCtaLabel' => $slide['secondaryCtaLabel'] ?? 'Recent Matches',
            'secondaryCtaUrl' => $slide['secondaryCtaUrl'] ?? '#upcoming-events',
        ])
        ->values()
        ->all();

    if (empty($carouselImages)) {
        $carouselImages = $fallbackSlides;
    }

    $currentEvents = [
        [
            'name' => 'HubFC Saturday Skills Clinic',
            'date' => now()->format('M d, Y'),
            'time' => '10:00 AM - 12:30 PM',
            'location' => 'LearningHub Academy Main Pitch',
            'description' => 'HubFC players train with dribbling games, passing challenges, and mini-matches for ages 7-15.',
        ],
        [
            'name' => 'HubFC Goalkeeper Fun Zone',
            'date' => now()->addDay()->format('M d, Y'),
            'time' => '2:00 PM - 3:30 PM',
            'location' => 'LearningHub Academy Training Ground B',
            'description' => 'Safe dives, reflex games, and clean-sheet challenges for HubFC keepers.',
        ],
    ];

    $storedEvents = json_decode(TeamSettings::getValue('homepage_events', '[]') ?: '[]', true);
    $normalizedEvents = collect(is_array($storedEvents) ? $storedEvents : [])
        ->filter(fn ($event) => is_array($event) && !empty($event['name']) && !empty($event['date']))
        ->sortBy('date')
        ->map(fn ($event) => [
            'name' => $event['name'],
            'date' => \Illuminate\Support\Carbon::parse($event['date'])->format('M d, Y'),
            'time' => $event['time'] ?? 'TBD',
            'location' => $event['location'] ?? 'TBD',
            'description' => $event['description'] ?? '',
        ])
        ->values()
        ->all();

    if (!empty($normalizedEvents)) {
        $currentEvents = $normalizedEvents;
    }

    $upcomingMatchSlides = TeamMatch::query()
        ->where('match_date', '>=', now())
        ->orderBy('match_date')
        ->limit(10)
        ->get(['id', 'opponent', 'match_date', 'location', 'category'])
        ->map(fn (TeamMatch $match) => [
            'id' => $match->id,
            'opponent' => $match->opponent,
            'category' => $match->category,
            'location' => $match->location,
            'date' => $match->match_date?->format('M d, Y'),
            'time' => $match->match_date?->format('g:i A'),
            'days_to' => max(0, now()->startOfDay()->diffInDays(optional($match->match_date)->startOfDay(), false)),
        ])
        ->values()
        ->all();

    $recentMatchSlides = TeamMatch::query()
        ->where('match_date', '<', now())
        ->orderByDesc('match_date')
        ->limit(10)
        ->get(['id', 'opponent', 'match_date', 'location', 'category'])
        ->map(function (TeamMatch $match) {
            $ourGoals = (int) $match->players()->sum('match_player.goals');
            $opponentGoals = (int) $match->events()
                ->where('team_side', 'opponent')
                ->whereIn('event_type', ['goal', 'penalty'])
                ->count();

            return [
                'id' => $match->id,
                'opponent' => $match->opponent,
                'category' => $match->category,
                'location' => $match->location,
                'date' => $match->match_date?->format('M d, Y'),
                'time' => $match->match_date?->format('g:i A'),
                'our_score' => $ourGoals,
                'opponent_score' => $opponentGoals,
            ];
        })
        ->values()
        ->all();

    $landingStats = [
        [
            'label' => 'Registered Players',
            'value' => User::query()->where('role', User::ROLE_PLAYER)->count(),
            'accent' => 'from-emerald-500 to-green-500',
        ],
        [
            'label' => 'Matches Played',
            'value' => TeamMatch::query()->where('match_date', '<', now())->count(),
            'accent' => 'from-blue-500 to-cyan-500',
        ],
        [
            'label' => 'Goals Scored',
            'value' => (int) DB::table('match_player')->sum('goals'),
            'accent' => 'from-amber-500 to-orange-500',
        ],
        [
            'label' => 'Upcoming Matches',
            'value' => TeamMatch::query()->where('match_date', '>=', now())->count(),
            'accent' => 'from-violet-500 to-fuchsia-500',
        ],
    ];

    $blogSlides = Blog::query()
        ->approved()
        ->with('author:id,name')
        ->latest('approved_at')
        ->limit(8)
        ->get()
        ->map(fn (Blog $blog) => [
            'id' => $blog->id,
            'title' => $blog->title,
            'excerpt' => $blog->excerpt,
            'cover_image' => $blog->cover_image,
            'read_time' => $blog->read_time,
            'author' => $blog->author?->name,
            'created_at' => $blog->created_at?->format('M d, Y'),
        ])
        ->all();

    if (empty($blogSlides)) {
        $blogSlides = [];
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'carouselImages' => $carouselImages,
        'currentEvents' => $currentEvents,
        'upcomingMatchSlides' => $upcomingMatchSlides,
        'recentMatchSlides' => $recentMatchSlides,
        'landingStats' => $landingStats,
        'blogSlides' => $blogSlides,
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

Route::get('/blog', [BlogController::class, 'publicIndex'])->name('blog.public.index');
Route::get('/blog/{blog}', [BlogController::class, 'publicShow'])->name('blog.public.show');
Route::get('/events-feed', [EventController::class, 'publicIndex'])->name('events.public.index');
Route::get('/team-view', [TeamController::class, 'publicIndex'])->name('team.public.index');
Route::get('/matches-view', [MatchController::class, 'publicIndex'])->name('matches.public.index');
Route::get('/matches-view/{teamMatch}', [MatchController::class, 'publicShow'])->name('matches.public.show');
Route::get('/gallery', [GalleryController::class, 'publicIndex'])->name('gallery.public.index');
Route::get('/gallery/feed', [GalleryController::class, 'publicFeed'])->name('gallery.public.feed');
Route::post('/join-team-request', [TeamJoinRequestController::class, 'store'])->name('join-team-request.store');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::put('/team/squad', [TeamController::class, 'updateSquad'])->name('team.squad.update');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/predictions', [PredictionController::class, 'index'])->name('predictions.index');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::put('/events/{eventId}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{eventId}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/settings/homepage/slides', [SettingsController::class, 'storeHomepageSlide'])->name('settings.homepage.slides.store');
    Route::post('/settings/homepage/slides/{slideId}', [SettingsController::class, 'updateHomepageSlide'])->name('settings.homepage.slides.update');
    Route::put('/settings/homepage/slides/reorder', [SettingsController::class, 'reorderHomepageSlides'])->name('settings.homepage.slides.reorder');
    Route::delete('/settings/homepage/slides/{slideId}', [SettingsController::class, 'destroyHomepageSlide'])->name('settings.homepage.slides.destroy');
    Route::put('/settings/join-requests/{teamJoinRequest}', [SettingsController::class, 'updateJoinRequest'])->name('settings.join-requests.update');
    Route::delete('/settings/join-requests/{teamJoinRequest}', [SettingsController::class, 'destroyJoinRequest'])->name('settings.join-requests.destroy');

    Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
    Route::post('/blogs', [BlogController::class, 'store'])->name('blogs.store');
    Route::put('/blogs/{blog}', [BlogController::class, 'update'])->name('blogs.update');
    Route::delete('/blogs/{blog}', [BlogController::class, 'destroy'])->name('blogs.destroy');
    Route::put('/blogs/{blog}/approve', [BlogController::class, 'approve'])->name('blogs.approve');
    Route::put('/blogs/{blog}/reject', [BlogController::class, 'reject'])->name('blogs.reject');
    Route::post('/blog/{blog}/vote', [BlogController::class, 'toggleVote'])->name('blog.vote.toggle');
    Route::post('/blog/{blog}/comments', [BlogController::class, 'addComment'])->name('blog.comments.store');

    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::put('/users/{user}/deactivate', [UserManagementController::class, 'deactivate'])->name('users.deactivate');
    Route::put('/users/{user}/activate', [UserManagementController::class, 'activate'])->name('users.activate');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

    Route::get('/gallery-studio', [GalleryController::class, 'index'])->name('gallery.index');
    Route::post('/gallery/categories', [GalleryController::class, 'storeCategory'])->name('gallery.categories.store');
    Route::post('/gallery/images', [GalleryController::class, 'storeImage'])->name('gallery.images.store');
    Route::delete('/gallery/images/{galleryImage}', [GalleryController::class, 'destroyImage'])->name('gallery.images.destroy');

    Route::get('/players', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/players/{player}', [PlayerController::class, 'show'])->name('players.show');
    Route::put('/players/{player}', [PlayerController::class, 'update'])->name('players.update');
    Route::post('/players/{player}/clear-suspension', [PlayerController::class, 'clearSuspension'])->name('players.suspension.clear');

    Route::resource('matches', MatchController::class)
        ->parameters(['matches' => 'teamMatch']);

    Route::put('/matches/{teamMatch}/stats', [MatchStatController::class, 'update'])
        ->name('matches.stats.update');

    Route::put('/matches/{teamMatch}/events', [MatchController::class, 'updateEvents'])
        ->name('matches.events.update');

    Route::get('/training', [TrainingController::class, 'index'])->name('training.index');
    Route::post('/training', [TrainingController::class, 'store'])->name('training.store');
    Route::get('/training/{training}', [TrainingController::class, 'show'])->name('training.show');
    Route::put('/training/{training}/attendance', [TrainingController::class, 'updateAttendance'])->name('training.attendance.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
