<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ConversationAssigneeController;
use App\Http\Controllers\ConversationNoteController;
use App\Http\Controllers\ConversationReplyController;
use App\Http\Controllers\ConversationStatusController;
use App\Http\Controllers\ConversationTagController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PublicSupportController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\Settings\CannedReplyController;
use App\Http\Controllers\Settings\SlaPolicyController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inbox');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::get('/support', [PublicSupportController::class, 'create'])->name('support.create');
Route::post('/support', [PublicSupportController::class, 'store'])->name('support.store');
Route::get('/support/received', [PublicSupportController::class, 'received'])->name('support.received');

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('/inbox/{conversation}', [InboxController::class, 'index'])->name('inbox.show');
    Route::get('/inbox/{conversation}/thread', [InboxController::class, 'thread'])->name('inbox.thread');
    Route::get('/inbox/{conversation}/row', [InboxController::class, 'row'])->name('inbox.row');

    Route::post('/inbox/{conversation}/replies', [ConversationReplyController::class, 'store'])->name('inbox.replies.store');
    Route::post('/inbox/{conversation}/notes', [ConversationNoteController::class, 'store'])->name('inbox.notes.store');
    Route::post('/inbox/{conversation}/status', [ConversationStatusController::class, 'store'])->name('inbox.status.store');
    Route::post('/inbox/{conversation}/assignee', [ConversationAssigneeController::class, 'store'])->name('inbox.assignee.store');
    Route::post('/inbox/{conversation}/tags', [ConversationTagController::class, 'store'])->name('inbox.tags.store');
    Route::delete('/inbox/{conversation}/tags/{tag}', [ConversationTagController::class, 'destroy'])->name('inbox.tags.destroy');

    Route::post('/inbox/{conversation}/drafts', [DraftController::class, 'store'])->name('inbox.drafts.store');
    Route::get('/inbox/{conversation}/drafts/latest', [DraftController::class, 'latest'])->name('inbox.drafts.latest');
    Route::get('/inbox/{conversation}/drafts/{draft}', [DraftController::class, 'show'])->name('inbox.drafts.show');
    Route::post('/inbox/{conversation}/drafts/{draft}/feedback', [DraftController::class, 'feedback'])->name('inbox.drafts.feedback');

    Route::get('/knowledge', [KnowledgeBaseController::class, 'index'])->name('kb.index');
    Route::get('/knowledge/{article}', [KnowledgeBaseController::class, 'show'])->name('kb.show');
    Route::get('/knowledge/{article}/edit', [KnowledgeBaseController::class, 'edit'])->name('kb.edit');
    Route::put('/knowledge/{article}', [KnowledgeBaseController::class, 'update'])->name('kb.update');
    Route::post('/knowledge/{article}/reindex', [KnowledgeBaseController::class, 'reindex'])->name('kb.reindex');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');

    Route::get('/settings/sla', [SlaPolicyController::class, 'index'])->name('settings.sla');
    Route::put('/settings/sla/{policy}', [SlaPolicyController::class, 'update'])->name('settings.sla.update');
    Route::get('/settings/canned-replies', [CannedReplyController::class, 'index'])->name('settings.canned');
    Route::post('/settings/canned-replies', [CannedReplyController::class, 'store'])->name('settings.canned.store');
    Route::delete('/settings/canned-replies/{cannedReply}', [CannedReplyController::class, 'destroy'])->name('settings.canned.destroy');
});
