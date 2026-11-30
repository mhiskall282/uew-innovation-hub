<?php

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Auth;
use App\Http\Controllers\EmailChangeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Partner;
use App\Http\Controllers\Portal;
use App\Http\Controllers\Site;
use App\Http\Controllers\Workspace;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/

Route::name('site.')->group(function () {
    Route::get('/', Site\HomeController::class)->name('home');

    Route::get('/programmes', [Site\ProgramController::class, 'index'])->name('programs.index');
    Route::get('/programmes/{program}', [Site\ProgramController::class, 'show'])->name('programs.show');

    Route::get('/projects', [Site\ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [Site\ProjectController::class, 'show'])->name('projects.show');

    Route::get('/publications', [Site\PublicationController::class, 'index'])->name('publications.index');

    Route::get('/news', [Site\NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{post}', [Site\NewsController::class, 'show'])->name('news.show');

    Route::get('/partners', [Site\PartnerController::class, 'index'])->name('partners.index');

    Route::get('/community', [Site\CommunityController::class, 'index'])->name('community.index');
    Route::get('/community/{user}', [Site\CommunityController::class, 'show'])->whereNumber('user')->name('community.show');

    Route::get('/gallery', [Site\GalleryController::class, 'index'])->name('gallery.index');
    Route::get('/gallery/{album}', [Site\GalleryController::class, 'show'])->name('gallery.show');

    Route::get('/contact', [Site\ContactController::class, 'create'])->name('contact');
    Route::post('/contact', [Site\ContactController::class, 'store'])->middleware('throttle:contact-messages')->name('contact.store');

    Route::get('/documents/projects/{project}/report', [Site\DocumentController::class, 'projectReport'])->name('documents.project-report');
    Route::get('/documents/publications/{publication}', [Site\DocumentController::class, 'publication'])->name('documents.publication');

    Route::get('/unsubscribe/{user}', [Site\UnsubscribeController::class, 'show'])->middleware('signed')->whereNumber('user')->name('unsubscribe');
    Route::post('/unsubscribe/{user}', [Site\UnsubscribeController::class, 'store'])->middleware(['signed', 'throttle:20,1'])->whereNumber('user')->name('unsubscribe.store');

    Route::get('/robots.txt', [Site\SeoController::class, 'robots'])->name('robots');
    Route::get('/sitemap.xml', [Site\SeoController::class, 'sitemap'])->name('sitemap');
});

// Gallery photo files (checks the album is published; staff can preview drafts).
Route::get('/media/photos/{photo}/{size}', [Site\GalleryController::class, 'photo'])
    ->whereNumber('photo')->whereIn('size', ['large', 'thumb'])->name('media.photo');

// Old URLs.
Route::permanentRedirect('/news-and-blogs', '/news');
Route::redirect('/apply', '/programmes');
Route::redirect('/track', '/portal');

/*
|--------------------------------------------------------------------------
| Accounts: sign-up, e-mail code verification, sign-in, password reset
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/sign-in', [Auth\SessionController::class, 'create'])->name('login');
    Route::post('/sign-in', [Auth\SessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

    Route::get('/sign-up', [Auth\RegisterController::class, 'create'])->name('register');
    Route::post('/sign-up', [Auth\RegisterController::class, 'store'])->middleware('throttle:registrations')->name('register.store');

    Route::get('/forgot-password', [Auth\PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetController::class, 'send'])->middleware('throttle:password-codes')->name('password.email');
    Route::get('/reset-password', [Auth\PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});

// Buttons in verification and reset e-mails: temporary signed links to one code.
// GET shows a confirmation page; POST (same signed URL) makes the change.
Route::middleware(['signed', 'throttle:10,1'])->group(function () {
    Route::get('/email/verify/{user}/{record}', [Auth\EmailLinkController::class, 'showVerify'])->whereNumber(['user', 'record'])->name('verification.link');
    Route::post('/email/verify/{user}/{record}', [Auth\EmailLinkController::class, 'verify'])->whereNumber(['user', 'record'])->name('verification.link.store');
    Route::get('/password/reset/{user}/{record}', [Auth\EmailLinkController::class, 'showReset'])->whereNumber(['user', 'record'])->name('password.link');
    Route::post('/password/reset/{user}/{record}', [Auth\EmailLinkController::class, 'reset'])->whereNumber(['user', 'record'])->name('password.link.store');
});

// Common sign-in / sign-up URLs people type or bookmark.
Route::permanentRedirect('/workspace/sign-in', '/sign-in');
Route::permanentRedirect('/login', '/sign-in');
Route::permanentRedirect('/signin', '/sign-in');
Route::permanentRedirect('/register', '/sign-up');
Route::permanentRedirect('/signup', '/sign-up');
Route::permanentRedirect('/admin', '/workspace');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/sign-out', [Auth\SessionController::class, 'destroy'])->name('logout');

    Route::get('/verify-email', [Auth\EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::post('/verify-email', [Auth\EmailVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
    Route::post('/verify-email/resend', [Auth\EmailVerificationController::class, 'resend'])->middleware('throttle:5,10')->name('verification.resend');

    Route::middleware('verified.email')->group(function () {
        Route::get('/onboarding', [Portal\OnboardingController::class, 'show'])->name('onboarding.show');
        Route::post('/onboarding', [Portal\OnboardingController::class, 'store'])->name('onboarding.store');

        // In-app notifications, for members and staff alike (always the signed-in user's own).
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::get('/notifications/feed', [NotificationController::class, 'feed'])->middleware('throttle:120,1')->name('notifications.feed');

        // Personal access tokens for the authenticated API (any account, own tokens only).
        Route::post('/account/tokens', [ApiTokenController::class, 'store'])->middleware('throttle:10,1')->name('account.tokens.store');
        Route::delete('/account/tokens/{token}', [ApiTokenController::class, 'destroy'])->whereNumber('token')->name('account.tokens.destroy');

        // Change my e-mail address (any account): a code goes to the new address first.
        Route::post('/account/email', [EmailChangeController::class, 'store'])->middleware('throttle:password-codes')->name('account.email');
        Route::post('/account/email/confirm', [EmailChangeController::class, 'confirm'])->middleware('throttle:10,1')->name('account.email.confirm');
        Route::delete('/account/email', [EmailChangeController::class, 'destroy'])->name('account.email.cancel');
        Route::get('/notifications/{id}', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
    });
});

/*
|--------------------------------------------------------------------------
| Member portal
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Partner portal
|--------------------------------------------------------------------------
| Read-only view of the projects a partner organisation is linked to.
*/
Route::prefix('partner')->name('partner.')->middleware(['auth', 'active', 'verified.email', 'partner'])->group(function () {
    Route::get('/', Partner\DashboardController::class)->name('dashboard');
    Route::get('/projects', [Partner\ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/export', [Partner\ProjectController::class, 'export'])->middleware('throttle:10,1')->name('projects.export');
    Route::get('/projects/{project}', [Partner\ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/report', [Partner\ProjectController::class, 'report'])->middleware('throttle:30,1')->name('projects.report');
    Route::get('/account', [Partner\AccountController::class, 'edit'])->name('account');
    Route::put('/account/organisation', [Partner\AccountController::class, 'updateOrganization'])->name('account.organization');
    Route::put('/account/profile', [Partner\AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [Partner\AccountController::class, 'password'])->name('account.password');
});

Route::middleware(['auth', 'active', 'verified.email', 'onboarded', 'not.partner'])->group(function () {
    Route::get('/programmes/{program}/apply', [Portal\ApplicationController::class, 'create'])->name('portal.apply');
    Route::post('/programmes/{program}/apply', [Portal\ApplicationController::class, 'store'])->middleware('throttle:30,1')->name('portal.apply.store');

    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
        Route::get('/applications', [Portal\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [Portal\ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/withdraw', [Portal\ApplicationController::class, 'withdraw'])->name('applications.withdraw');
        Route::get('/applications/{application}/files/{key}', [Portal\ApplicationController::class, 'file'])->name('applications.file');
        Route::post('/applications/{application}/messages', [Portal\MessageController::class, 'store'])->middleware('throttle:20,1')->name('applications.messages.store');

        // Progress and budget reports (accepted applicants only; checked by policy).
        Route::get('/reports', [Portal\ProgressReportController::class, 'index'])->name('reports.index');
        Route::get('/applications/{application}/reports/create', [Portal\ProgressReportController::class, 'create'])->name('reports.create');
        Route::post('/applications/{application}/reports', [Portal\ProgressReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
        Route::get('/reports/{report}', [Portal\ProgressReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/{report}/edit', [Portal\ProgressReportController::class, 'edit'])->name('reports.edit');
        Route::put('/reports/{report}', [Portal\ProgressReportController::class, 'update'])->name('reports.update');

        Route::get('/profile', [Portal\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [Portal\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [Portal\ProfileController::class, 'password'])->name('profile.password');
        // Data rights: a copy of my data and erasing my account (e-mail changes are under /account/email).
        Route::get('/profile/export', [Portal\ProfileController::class, 'export'])->middleware('throttle:5,1')->name('profile.export');
        Route::delete('/profile', [Portal\ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('profile.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Staff workspace
|--------------------------------------------------------------------------
| Every route needs an active, verified staff account with workspace.access,
| plus the permission named on its group. Policies re-check each action.
*/

Route::prefix('workspace')->middleware(['auth', 'active', 'verified.email', 'can:workspace.access'])->name('workspace.')->group(function () {
    Route::get('/', Workspace\DashboardController::class)->name('dashboard');

    // Programmes and applications
    Route::middleware('can:programs.manage')->group(function () {
        Route::get('/programmes', [Workspace\ProgramController::class, 'index'])->name('programs.index');
        Route::get('/programmes/create', [Workspace\ProgramController::class, 'create'])->name('programs.create');
        Route::post('/programmes', [Workspace\ProgramController::class, 'store'])->name('programs.store');
        Route::get('/programmes/{program}/edit', [Workspace\ProgramController::class, 'edit'])->name('programs.edit');
        Route::put('/programmes/{program}', [Workspace\ProgramController::class, 'update'])->name('programs.update');
        Route::delete('/programmes/{program}', [Workspace\ProgramController::class, 'destroy'])->name('programs.destroy');
        Route::post('/programmes/{program}/announce', [Workspace\ProgramController::class, 'announce'])->name('programs.announce');
    });

    Route::middleware('can:applications.review')->group(function () {
        Route::get('/programmes/{program}', [Workspace\ProgramController::class, 'show'])->name('programs.show');
        Route::get('/programmes/{program}/export', [Workspace\ProgramController::class, 'export'])->name('programs.export');
        Route::post('/programmes/{program}/applications/bulk', [Workspace\ApplicationController::class, 'bulk'])->name('applications.bulk');
        Route::get('/applications', [Workspace\ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [Workspace\ApplicationController::class, 'show'])->name('applications.show');
        Route::put('/applications/{application}', [Workspace\ApplicationController::class, 'update'])->name('applications.update');
        Route::get('/applications/{application}/files/{key}', [Workspace\ApplicationController::class, 'file'])->name('applications.file');
        Route::post('/applications/{application}/messages', [Workspace\MessageController::class, 'store'])->middleware('throttle:30,1')->name('applications.messages.store');

        // Incubation board: progress and budget reports from accepted applicants.
        Route::get('/progress-reports', [Workspace\ProgressReportController::class, 'index'])->name('progress-reports.index');
        Route::get('/progress-reports/{report}', [Workspace\ProgressReportController::class, 'show'])->name('progress-reports.show');
        Route::put('/progress-reports/{report}', [Workspace\ProgressReportController::class, 'update'])->name('progress-reports.update');
    });

    // People
    Route::middleware('can:members.manage')->group(function () {
        Route::get('/members', [Workspace\MemberController::class, 'index'])->name('members.index');
        Route::get('/members/export', [Workspace\MemberController::class, 'export'])->name('members.export');
        Route::get('/members/{member}', [Workspace\MemberController::class, 'show'])->name('members.show');
        Route::patch('/members/{member}/toggle', [Workspace\MemberController::class, 'toggle'])->name('members.toggle');
        Route::post('/members/{user}/password-reset', [Workspace\AccountEmailController::class, 'passwordReset'])->middleware('throttle:10,1')->name('members.password-reset');
        Route::post('/members/{user}/verification', [Workspace\AccountEmailController::class, 'verification'])->middleware('throttle:10,1')->name('members.verification');
        Route::post('/members/{member}/achievements', [Workspace\AchievementController::class, 'store'])->name('achievements.store');
        Route::delete('/achievements/{achievement}', [Workspace\AchievementController::class, 'destroy'])->name('achievements.destroy');
    });

    Route::middleware('can:broadcasts.send')->group(function () {
        Route::get('/broadcasts/audience', [Workspace\BroadcastController::class, 'audience'])->name('broadcasts.audience');
        Route::resource('broadcasts', Workspace\BroadcastController::class);
    });

    // Portfolio
    Route::get('/projects/export', [Workspace\ProjectController::class, 'export'])->name('projects.export');
    Route::get('/projects/{project}/report', [Workspace\ProjectController::class, 'report'])->name('projects.report');
    Route::resource('projects', Workspace\ProjectController::class);

    Route::get('/grants', [Workspace\GrantApplicationController::class, 'index'])->name('grants.index');
    Route::get('/grants/{application:reference_no}', [Workspace\GrantApplicationController::class, 'show'])->name('grants.show');
    Route::put('/grants/{application:reference_no}', [Workspace\GrantApplicationController::class, 'update'])->name('grants.update');
    Route::get('/grants/{application:reference_no}/proposal', [Workspace\GrantApplicationController::class, 'proposal'])->name('grants.proposal');

    Route::resource('posts', Workspace\PostController::class)->except('show');

    Route::middleware('can:content.draft')->group(function () {
        Route::resource('albums', Workspace\AlbumController::class)->except('show');
        Route::post('/albums/{album}/photos', [Workspace\AlbumController::class, 'upload'])->middleware('throttle:20,1')->name('albums.photos.store');
        Route::put('/albums/{album}/photos', [Workspace\AlbumController::class, 'arrange'])->name('albums.photos.arrange');
        Route::delete('/albums/{album}/photos/{photo}', [Workspace\AlbumController::class, 'destroyPhoto'])->name('albums.photos.destroy');
    });
    Route::resource('publications', Workspace\PublicationController::class)->except('show');
    Route::resource('organizations', Workspace\OrganizationController::class)->except('show');
    Route::post('/organizations/{organization}/partner-accounts', [Workspace\PartnerAccountController::class, 'store'])->middleware('throttle:20,1')->name('organizations.partners.store');
    Route::post('/organizations/{organization}/partner-accounts/{user}/resend', [Workspace\PartnerAccountController::class, 'resend'])->middleware('throttle:10,1')->name('organizations.partners.resend');
    Route::patch('/organizations/{organization}/partner-accounts/{user}/toggle', [Workspace\PartnerAccountController::class, 'toggle'])->name('organizations.partners.toggle');

    Route::middleware('can:pages.manage')->group(function () {
        Route::resource('pages', Workspace\PageController::class)->except('show');
        Route::get('/content', [Workspace\SiteContentController::class, 'edit'])->name('content.edit');
        Route::put('/content', [Workspace\SiteContentController::class, 'update'])->name('content.update');
    });

    Route::middleware('can:messages.manage')->group(function () {
        Route::get('/messages', [Workspace\ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{message}', [Workspace\ContactMessageController::class, 'show'])->name('messages.show');
        Route::patch('/messages/{message}', [Workspace\ContactMessageController::class, 'update'])->name('messages.update');
        Route::delete('/messages/{message}', [Workspace\ContactMessageController::class, 'destroy'])->name('messages.destroy');
    });

    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', [Workspace\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [Workspace\ReportController::class, 'pdf'])->middleware('throttle:10,1')->name('reports.pdf');
        Route::get('/reports/export', [Workspace\ReportController::class, 'export'])->middleware('throttle:10,1')->name('reports.export');
    });

    // Administration
    Route::patch('/users/{user}/toggle', [Workspace\UserController::class, 'toggle'])->name('users.toggle');
    Route::post('/users/{user}/password-reset', [Workspace\AccountEmailController::class, 'passwordReset'])->middleware('throttle:10,1')->name('users.password-reset');
    Route::get('/roles', Workspace\RoleController::class)->middleware('can:users.manage')->name('roles.index');
    Route::resource('groups', Workspace\PermissionGroupController::class)->except('show')->middleware('can:users.manage');
    Route::resource('users', Workspace\UserController::class)->except('show');

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [Workspace\SettingsController::class, 'edit'])->name('settings.edit');
        Route::get('/health', [Workspace\SystemHealthController::class, 'index'])->name('health.index');
        Route::post('/health/errors/{error}/resolve', [Workspace\SystemHealthController::class, 'resolve'])->whereNumber('error')->name('health.errors.resolve');
        Route::post('/health/jobs/{uuid}/retry', [Workspace\SystemHealthController::class, 'retryJob'])->whereUuid('uuid')->name('health.jobs.retry');
        Route::delete('/health/jobs/{uuid}', [Workspace\SystemHealthController::class, 'forgetJob'])->whereUuid('uuid')->name('health.jobs.forget');
        Route::put('/settings', [Workspace\SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/mail', [Workspace\SettingsController::class, 'updateMail'])->name('settings.mail');
        Route::post('/settings/mail/test', [Workspace\SettingsController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.mail.test');

        Route::get('/email-templates', [Workspace\EmailTemplateController::class, 'index'])->name('templates.index');
        Route::get('/email-templates/{template}', [Workspace\EmailTemplateController::class, 'edit'])->name('templates.edit');
        Route::put('/email-templates/{template}', [Workspace\EmailTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/email-templates/{template}', [Workspace\EmailTemplateController::class, 'reset'])->name('templates.reset');
        Route::get('/email-templates/{template}/preview', [Workspace\EmailTemplateController::class, 'preview'])->name('templates.preview');
    });

    Route::get('/audit', Workspace\AuditLogController::class)->middleware('can:audit.view')->name('audit.index');

    // Deleted items: restore soft-deleted records (same permission as deleting them).
    Route::get('/deleted-items', [Workspace\RecycleBinController::class, 'index'])->middleware('can:recycle-bin.view')->name('recycle-bin.index');
    Route::post('/deleted-items/{type}/{id}/restore', [Workspace\RecycleBinController::class, 'restore'])
        ->middleware(['can:recycle-bin.view', 'throttle:30,1'])->whereAlpha('type')->whereNumber('id')->name('recycle-bin.restore');

    Route::get('/account', [Workspace\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/account', [Workspace\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/account/password', [Workspace\ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/account/sessions', [Workspace\ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.destroy');
});

/*
|--------------------------------------------------------------------------
| CMS pages: /about, /faq, /privacy ... (registered last so real routes win)
|--------------------------------------------------------------------------
*/

Route::get('/{page}', Site\PageController::class)
    ->where('page', '^(?!up$|api$|workspace$|portal$|notifications$|community$|gallery$|media$|email$|password$)[a-z0-9-]+$')
    ->name('site.page');
