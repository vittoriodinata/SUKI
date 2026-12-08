<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\OrganizerApplicationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WinnerController;
use App\Http\Controllers\CompetitionTeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/competitions', [PageController::class, 'competitions'])->name('competitions');
Route::get('/competitions/{competition:slug}', [PageController::class, 'show'])->name('competitions.show');
Route::get('/winners', [PageController::class, 'winners'])->name('winners');
Route::get('/organizations', [PageController::class, 'organizations'])->name('organizations');
Route::get('/organizations/{organization:slug}', [PageController::class,'organization'])->name('organizations.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/faqs', [PageController::class, 'faqs'])->name('faqs');
Route::get('/organizer/apply', [OrganizerApplicationController::class, 'create'])->middleware('auth')->name('organizer-applications.create');
Route::post('/organizer/apply', [OrganizerApplicationController::class, 'store'])->middleware(['auth', 'throttle:5,1'])->name('organizer-applications.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/auth/google/redirect', [AuthController::class, 'googleRedirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->middleware('role:student,organizer,admin')->name('profile.edit');
    Route::get('/profile/achievements', [StudentController::class,'achievements'])->middleware('role:user')->name('profile.achievements');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('role:student,organizer,admin')->name('profile.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->middleware('role:student,organizer,admin')->name('profile.avatar.destroy');
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar'])->middleware('role:student,organizer,admin')->name('profile.avatar.store');
    Route::post('/competitions/{competition:slug}/register', [RegistrationController::class, 'store'])->middleware(['auth', 'role:user'])->name('competitions.register');
    Route::get('/competitions/{competition:slug}/register', [RegistrationController::class, 'create'])->middleware('role:user')->name('competitions.register.create');
    Route::post('/competitions/{competition:slug}/teams', [CompetitionTeamController::class,'create'])->middleware('role:user')->name('competition-teams.create');
    Route::get('/teams/{team}', [CompetitionTeamController::class,'show'])->middleware('role:user')->name('teams.show');
    Route::post('/teams/{team}/invites', [CompetitionTeamController::class,'invite'])->middleware('role:user')->name('teams.invite');
    Route::get('/team-invites/{code}', [CompetitionTeamController::class,'inviteShow'])->middleware('role:user')->name('team-invites.show');
    Route::post('/team-invites/{member}/response', [CompetitionTeamController::class,'respond'])->middleware('role:user')->name('team-invites.respond');
    Route::post('/teams/{team}/submit', [CompetitionTeamController::class,'submit'])->middleware('role:user')->name('teams.submit');
    Route::post('/teams/{team}/members/{member}/remove', [CompetitionTeamController::class,'remove'])->middleware('role:user')->name('teams.members.remove');
    Route::post('/teams/{team}/leave', [CompetitionTeamController::class,'leave'])->middleware('role:user')->name('teams.leave');
    Route::post('/teams/{team}/disband', [CompetitionTeamController::class,'disband'])->middleware('role:user')->name('teams.disband');
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->middleware('role:user')->name('registrations.destroy');
    Route::get('/student', [StudentController::class, 'dashboard'])->middleware('role:user')->name('student.dashboard');
    Route::get('/my-competitions', [StudentController::class, 'myCompetitions'])->middleware('role:user')->name('my-competitions');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::prefix('organizer')->name('organizer.')->middleware('role:organizer')->group(function (): void {
        Route::get('/', [OrganizerController::class, 'dashboard'])->name('dashboard');
        Route::get('/competitions/create', [OrganizerController::class, 'createCompetition'])->name('competitions.create');
        Route::post('/competitions', [OrganizerController::class, 'storeCompetition'])->name('competitions.store');
        Route::get('/competitions/{competition}/edit', [OrganizerController::class, 'editCompetition'])->name('competitions.edit');
        Route::put('/competitions/{competition}', [OrganizerController::class, 'updateCompetition'])->name('competitions.update');
        Route::delete('/competitions/{competition}', [OrganizerController::class, 'destroyCompetition'])->name('competitions.destroy');
        Route::get('/competitions/{competition}/registrations', [OrganizerController::class, 'registrations'])->name('competitions.registrations');
        Route::get('/competitions/{competition}/winners', [WinnerController::class, 'create'])->name('competitions.winners.create');
        Route::post('/competitions/{competition}/winners', [WinnerController::class, 'store'])->name('competitions.winners.store');
        Route::patch('/registrations/{registration}/status', [OrganizerController::class, 'updateRegistration'])->name('registrations.status');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/applications', [AdminController::class, 'applications'])->name('applications.index');
        Route::get('/organizations', [AdminController::class, 'organizations'])->name('organizations.index');
        Route::get('/organizations/{organization}/edit', [AdminController::class, 'editOrganization'])->name('organizations.edit');
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/role', [AdminController::class, 'updateRole'])->name('users.role');
        Route::delete('/users/{user}/organizations/{organization}', [AdminController::class, 'revokeOrganizerMembership'])->name('users.organizations.revoke');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::post('/organizations', [AdminController::class, 'storeOrganization'])->name('organizations.store');
        Route::patch('/organizations/{organization}', [AdminController::class, 'updateOrganization'])->name('organizations.update');
        Route::patch('/users/{user}/active', [AdminController::class, 'updateActive'])->name('users.active');
        Route::patch('/competitions/{competition}/status', [AdminController::class, 'updateCompetitionStatus'])->name('competitions.status');
        Route::post('/applications/{application}/approve', [AdminController::class, 'approveApplication'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [AdminController::class, 'rejectApplication'])->name('applications.reject');
        Route::get('/applications/{application}/documents/{kind}', [OrganizerApplicationController::class, 'document'])->name('applications.document');
        Route::patch('/winners/{winner}/visibility', [AdminController::class, 'updateWinnerVisibility'])->name('winners.visibility');
        Route::delete('/winners/{winner}', [AdminController::class, 'destroyWinner'])->name('winners.destroy');
    });
});
