<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\NewcomerController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorshipServiceController;
use App\Http\Controllers\Members\MembersController;
use App\Http\Controllers\ProfileController;
use App\Models\Gallery;
use App\Support\Access;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Newcomers' names and photos are members-only, so the public home page no longer receives them.
Route::get('/', function () {
    return Inertia::render('LandingPage', [
        'canLogin' => Route::has('login'),
    ]);
})->name('home');

Route::get('/events', function () {
    return Inertia::render('Event',[
        'canLogin' => Route::has('login'),
    ]);
})->name('event');


Route::prefix('about')->group(function () {
    Route::get('/', function () {
        return Inertia::render('About/About', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('about');

    Route::get('/mission-vision', function () {
        return Inertia::render('About/MissionVision', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('about.mission-vision');

    Route::get('/history', function () {
        return Inertia::render('About/History', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('about.history');

    // Route::get('/{page}', function ($page) {
    //     return Inertia::render('About2', [
    //         'canLogin' => Route::has('login'),
    //         'page' => $page,
    //     ]);
    // })->where('page', '[1-2]')->name('about.subpage');
});

Route::prefix('group')->group(function () {
    Route::get('/', function () {
        return Inertia::render('Church-Groups/All', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group');

    Route::get('/elementary', function () {
        return Inertia::render('Church-Groups/Elementary', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.elementary');

    Route::get('/highschool-1styear', function () {
        return Inertia::render('Church-Groups/HighschoolTo1st', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.highschool.1styear');

    Route::get('/2ndyear-3rdyear', function () {
        return Inertia::render('Church-Groups/2ndTo3rd', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.2ndyear.3rdyear');

    Route::get('/4thyear', function () {
        return Inertia::render('Church-Groups/4th', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.4thyear');

    Route::get('/youth', function () {
        return Inertia::render('Church-Groups/Youth', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.youth');

    Route::get('/parents', function () {
        return Inertia::render('Church-Groups/Parent', [
            'canLogin' => Route::has('login'),
        ]);
    })->name('group.parents');

});

// Members area: every approved account (all roles have "access members area").
Route::prefix('members')->name('members.')->middleware(['auth', 'permission:' . Access::ACCESS_MEMBERS])->group(function () {
    Route::get('/', [MembersController::class, 'home'])->name('home');
    Route::get('/announcements', [MembersController::class, 'announcements'])->name('announcements');
    Route::get('/worship', [MembersController::class, 'worship'])->name('worship');
    Route::get('/worship/{service}', [MembersController::class, 'worshipShow'])->name('worship.show');
    Route::get('/events', [MembersController::class, 'events'])->name('events');
    Route::get('/newcomers', [MembersController::class, 'newcomers'])->name('newcomers');
});

// Admin dashboard (members without admin access are sent to the members area).
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

// Admin area. Every route needs a signed-in, approved account (see the
// EnsureAccountIsApproved middleware) plus the permission named below.
// Permissions per church office are defined in App\Support\Access.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission:' . Access::ACCESS_ADMIN])->group(function () {
    Route::middleware('permission:' . Access::APPROVE_MEMBERS . '|' . Access::MANAGE_USERS)->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
    });

    Route::middleware('permission:' . Access::MANAGE_USERS)->group(function () {
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('permission:' . Access::MANAGE_GALLERY)->group(function () {
        Route::resource('gallery', GalleryController::class)->except('show');
    });

    Route::middleware('permission:' . Access::MANAGE_NEWCOMERS)->group(function () {
        Route::resource('newcomers', NewcomerController::class)->except('show');
    });

    Route::middleware('permission:' . Access::MANAGE_ANNOUNCEMENTS)->group(function () {
        Route::resource('announcements', AnnouncementController::class)->except('show');
    });

    Route::middleware('permission:' . Access::MANAGE_WORSHIP)->group(function () {
        Route::resource('worship', WorshipServiceController::class)->except('show');
    });

    Route::middleware('permission:' . Access::MANAGE_EVENTS)->group(function () {
        Route::resource('events', EventController::class)->except('show');
    });
});



Route::get('/gallery', function () {
    $events = Gallery::latest()->get()->map(function ($event) {
        return [
            'id' => $event->id,
            'event_name' => $event->event_name,
            'event_description' => $event->event_description,
            'images' => $event->imageUrls(),
            'event_type' => $event->event_type,
            'created_at' => $event->created_at->format('Y-m-d H:i:s'),
        ];
    });

    return Inertia::render('Gallery', [
        'canLogin' => Route::has('login'),
        'events' => $events,
    ]);
})->name('gallery');

// Members only: newcomers' details (name, photo, grade level, introduction) are not public.
// Old newcomers link: now part of the members area.
Route::redirect('/new-friends-all', '/members/newcomers', 301);

// Old "Settings" placeholder now points to the profile page.
Route::redirect('/settings', '/profile')->name('settings');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



require __DIR__.'/auth.php';
