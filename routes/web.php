<?php

use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Admin\CustomFields\Index as AdminCustomFieldsIndex;
use App\Livewire\Crm\Accounts\Index as AccountsIndex;
use App\Livewire\Crm\Accounts\Show as AccountsShow;
use App\Livewire\Crm\Activities\Index as ActivitiesIndex;
use App\Livewire\Crm\Contacts\Index as ContactsIndex;
use App\Livewire\Crm\Leads\Index as LeadsIndex;
use App\Livewire\Crm\Leads\Kanban as LeadsKanban;
use App\Livewire\Crm\Opportunities\Index as OpportunitiesIndex;
use App\Livewire\Crm\Search as CrmSearch;
use App\Livewire\Crm\Tasks\Index as TasksIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'permission:crm.access'])
    ->name('dashboard');

Route::get('crm/search', CrmSearch::class)
    ->middleware(['auth', 'verified', 'permission:crm.access'])
    ->name('crm.search');

Route::prefix('crm')
    ->middleware(['auth', 'verified', 'permission:crm.access'])
    ->name('crm.')
    ->group(function () {
        Route::get('leads/kanban', LeadsKanban::class)->name('leads.kanban');
        Route::get('accounts', AccountsIndex::class)->name('accounts.index');
        Route::get('accounts/{account}', AccountsShow::class)->name('accounts.show');
        Route::get('contacts', ContactsIndex::class)->name('contacts.index');
        Route::get('leads', LeadsIndex::class)->name('leads.index');
        Route::get('opportunities', OpportunitiesIndex::class)->name('opportunities.index');
        Route::get('activities', ActivitiesIndex::class)->name('activities.index');
        Route::get('tasks', TasksIndex::class)->name('tasks.index');
    });

Route::prefix('admin')
    ->middleware(['auth', 'verified', 'permission:users.manage'])
    ->name('admin.')
    ->group(function () {
        Route::get('users', AdminUsersIndex::class)->name('users.index');
    });

Route::prefix('admin')
    ->middleware(['auth', 'verified', 'permission:custom_fields.manage'])
    ->name('admin.')
    ->group(function () {
        Route::get('custom-fields', AdminCustomFieldsIndex::class)->name('custom-fields.index');
    });

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
