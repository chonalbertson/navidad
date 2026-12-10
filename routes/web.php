<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\FamilyMemberController;
use App\Http\Controllers\Admin\FamilyTreeController;
use App\Http\Controllers\Admin\RelationshipController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChristmasRouletteController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\ParticipantAccessController;
use App\Http\Controllers\ParticipantPortalController;
use App\Http\Controllers\PublicMemberDirectoryUpdateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [AuthController::class, 'welcome'])->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::get('/participate', [ParticipantAccessController::class, 'show'])->name('participate');
Route::post('/participate', [ParticipantAccessController::class, 'authenticate'])->name('participate.submit');

Route::get('/portal/ingresar', [ParticipantAccessController::class, 'show'])->name('portal.login');
Route::post('/portal/ingresar', [ParticipantAccessController::class, 'authenticate'])->name('portal.login.submit');

Route::post('/participant/logout', [ParticipantAccessController::class, 'logout'])->name('participant.logout');

Route::get('/actualizar-integrantes', [PublicMemberDirectoryUpdateController::class, 'index'])->name('public.members-update.index');
Route::get('/actualizar-integrantes/{member}', [PublicMemberDirectoryUpdateController::class, 'show'])->name('public.members-update.show');
Route::get('/actualizar-integrantes/{member}/photo', [PublicMemberDirectoryUpdateController::class, 'photo'])->name('public.members-update.photo');
Route::post('/actualizar-integrantes/{member}', [PublicMemberDirectoryUpdateController::class, 'update'])->name('public.members-update.update');

/*
|--------------------------------------------------------------------------
| Private Media Streaming Routes
|--------------------------------------------------------------------------
*/
Route::get('/media/{media}', [MediaController::class, 'serve'])->name('media.serve');
Route::get('/families/{family}/members/{member}/photo', [MediaController::class, 'memberPhoto'])->name('media.member-photo');

/*
|--------------------------------------------------------------------------
| Administrative Multi-Family SaaS Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth', 'family.tenant'])->group(function (): void {
    Route::post('/switch-family', [DashboardController::class, 'switchFamily'])->name('admin.switch-family');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Families
    Route::get('/families', [FamilyController::class, 'index'])->name('admin.families');
    Route::post('/families', [FamilyController::class, 'store'])->name('admin.families.store');
    Route::put('/families/{family}', [FamilyController::class, 'update'])->name('admin.families.update');

    // Family Members
    Route::get('/members', [FamilyMemberController::class, 'index'])->name('admin.members');
    Route::get('/members/export', [FamilyMemberController::class, 'export'])->name('admin.members.export');
    Route::post('/members/import', [FamilyMemberController::class, 'import'])->name('admin.members.import');
    Route::post('/members', [FamilyMemberController::class, 'store'])->name('admin.members.store');
    Route::put('/members/{member}', [FamilyMemberController::class, 'update'])->name('admin.members.update');
    Route::delete('/members/{member}', [FamilyMemberController::class, 'destroy'])->name('admin.members.destroy');

    // Interactive Visual & Form Family Tree Builder
    Route::get('/family-tree', [FamilyTreeController::class, 'index'])->name('admin.family-tree');
    Route::post('/family-tree/node-position', [FamilyTreeController::class, 'updateNodePosition'])->name('admin.family-tree.node-position');
    Route::post('/family-tree/auto-layout', [FamilyTreeController::class, 'autoLayout'])->name('admin.family-tree.auto-layout');
    Route::post('/family-tree/member', [FamilyTreeController::class, 'addMemberWithRelationship'])->name('admin.family-tree.add-member');

    // Family Relationships & Kinship Inference Engine
    Route::get('/relationships', [RelationshipController::class, 'index'])->name('admin.relationships');
    Route::post('/relationships', [RelationshipController::class, 'store'])->name('admin.relationships.store');
    Route::delete('/relationships/{id}', [RelationshipController::class, 'destroy'])->name('admin.relationships.destroy');
    Route::post('/relationships/infer', [RelationshipController::class, 'infer'])->name('admin.relationships.infer');

    // Events & Secret Santa Celebrations
    Route::get('/ruleta-navidad', [ChristmasRouletteController::class, 'index'])->name('roulette');
    Route::get('/events', [EventController::class, 'index'])->name('admin.events');
    Route::get('/events/history', [EventController::class, 'history'])->name('admin.events.history');
    Route::post('/events', [EventController::class, 'store'])->name('admin.events.store');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('admin.events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('admin.events.destroy');

    // Event Participants & Secret Personal Access Codes
    Route::get('/events/{event}/participants', [EventController::class, 'participants'])->name('admin.events.participants');
    Route::post('/events/{event}/participants', [EventController::class, 'storeParticipant'])->name('admin.events.participants.store');
    Route::delete('/events/{event}/participants/{participant}', [EventController::class, 'removeParticipant'])->name('admin.events.participants.destroy');
    Route::post('/events/{event}/participants/{participant}/remove', [EventController::class, 'removeParticipant'])->name('admin.events.participants.remove');
    Route::post('/events/{event}/participants/{participant}/confirm', [EventController::class, 'confirmParticipant'])->name('admin.events.participants.confirm');
    Route::post('/events/{event}/participants/{participant}/generate-code', [EventController::class, 'generateCode'])->name('admin.events.participants.generate-code');
    Route::post('/events/{event}/participants/{participant}/revoke-code', [EventController::class, 'revokeCode'])->name('admin.events.participants.revoke-code');
    Route::post('/events/{event}/participants/{participant}/notify-whatsapp', [EventController::class, 'notifyWhatsApp'])->name('admin.events.participants.notify-whatsapp');

    // Event Restrictions & Real-Time Feasibility Simulator
    Route::get('/events/{event}/restrictions', [EventController::class, 'restrictions'])->name('admin.events.restrictions');
    Route::post('/events/{event}/restrictions', [EventController::class, 'syncRestrictions'])->name('admin.events.restrictions.sync');

    // Intelligent Secret Santa Draw Execution & Annulment
    Route::get('/events/{event}/draw', [EventController::class, 'draw'])->name('admin.events.draw');
    Route::post('/events/{event}/draw/execute', [EventController::class, 'executeDraw'])->name('admin.events.draw.execute');
    Route::post('/events/{event}/draw/annul', [EventController::class, 'annulDraw'])->name('admin.events.draw.annul');
    Route::post('/events/{event}/draw/reset', [EventController::class, 'resetDraw'])->name('admin.events.draw.reset');

    // Authorized Admin Results & Cryptographic Verification
    Route::get('/events/{event}/results', [EventController::class, 'results'])->name('admin.events.results');
    Route::get('/events/{event}/results/excel', [EventController::class, 'exportResultsExcel'])->name('admin.events.results.excel');
    Route::get('/events/{event}/results/pdf', [EventController::class, 'exportResultsPdf'])->name('admin.events.results.pdf');

    // Family & Platform Configuration, Audit, Moderation & Media
    Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings');
    Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
});

/*
|--------------------------------------------------------------------------
| Participant Private Portal Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['participant.auth'])->group(function (): void {
    Route::get('/my-gift', [ParticipantPortalController::class, 'myGift'])->name('participant.my-gift');
    Route::post('/my-gift/reveal', [ParticipantPortalController::class, 'revealGift'])->name('participant.my-gift.reveal');

    Route::get('/my-wishlist', [ParticipantPortalController::class, 'myWishlist'])->name('participant.my-wishlist');
    Route::post('/my-wishlist/items', [ParticipantPortalController::class, 'storeWishlistItem'])->name('participant.my-wishlist.store');
    Route::put('/my-wishlist/items/{item}', [ParticipantPortalController::class, 'updateWishlistItem'])->name('participant.my-wishlist.update');
    Route::delete('/my-wishlist/items/{item}', [ParticipantPortalController::class, 'destroyWishlistItem'])->name('participant.my-wishlist.destroy');

    Route::get('/my-messages', [ParticipantPortalController::class, 'myMessages'])->name('participant.my-messages');
    Route::post('/my-messages', [ParticipantPortalController::class, 'sendMessage'])->name('participant.my-messages.store');

    Route::get('/my-profile', [ParticipantPortalController::class, 'myProfile'])->name('participant.my-profile');
    Route::put('/my-profile', [ParticipantPortalController::class, 'updateProfile'])->name('participant.my-profile.update');
});
