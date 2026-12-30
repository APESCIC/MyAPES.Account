<?php

use App\Core\Qa\Http\Controllers\QaLoginController;
use App\Core\Qa\Http\Middleware\EnsureQaLoginEnabled;
use App\Http\Controllers\AccountNotificationController;
use App\Http\Controllers\AccountPrivacyController;
use App\Http\Controllers\AccountSecurityController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Admin\AdminAccessController;
use App\Http\Controllers\Admin\AdminAddonController;
use App\Http\Controllers\Admin\AdminApiClientController;
use App\Http\Controllers\Admin\AdminCatalogueController;
use App\Http\Controllers\Admin\AdminCustomFormController;
use App\Http\Controllers\Admin\AdminEmailController;
use App\Http\Controllers\Admin\AdminEmailImportController;
use App\Http\Controllers\Admin\AdminFormCreateController;
use App\Http\Controllers\Admin\AdminFormDefaultController;
use App\Http\Controllers\Admin\AdminFormEmbeddingController;
use App\Http\Controllers\Admin\AdminFormEmbedKeyController;
use App\Http\Controllers\Admin\AdminFormEmbedPreviewController;
use App\Http\Controllers\Admin\AdminFormEmbedThemeController;
use App\Http\Controllers\Admin\AdminFormHubSettingsController;
use App\Http\Controllers\Admin\AdminFormRecruitmentFormController;
use App\Http\Controllers\Admin\AdminFormsController;
use App\Http\Controllers\Admin\AdminFormTicketCopyController;
use App\Http\Controllers\Admin\AdminGeneralSettingsController;
use App\Http\Controllers\Admin\AdminGroupController;
use App\Http\Controllers\Admin\AdminHomeController;
use App\Http\Controllers\Admin\AdminInboundEmailController;
use App\Http\Controllers\Admin\AdminIntegrationController;
use App\Http\Controllers\Admin\AdminKeysAndSecretsController;
use App\Http\Controllers\Admin\AdminLocalRepliesController;
use App\Http\Controllers\Admin\AdminMaintenanceController;
use App\Http\Controllers\Admin\AdminManagedListController;
use App\Http\Controllers\Admin\AdminModuleController;
use App\Http\Controllers\Admin\AdminOrganisationModuleController;
use App\Http\Controllers\Admin\AdminPluginController;
use App\Http\Controllers\Admin\AdminPushNotificationsController;
use App\Http\Controllers\Admin\AdminSecurityController;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminVersionController;
use App\Http\Controllers\Admin\AdminWebhookController;
use App\Http\Controllers\Admin\ProfileMatchSuggestionController as AdminProfileMatchSuggestionController;
use App\Http\Controllers\Admin\PublicProfileLinkController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\EmailChangeController;
use App\Http\Controllers\Auth\ForcedPasswordChangeController;
use App\Http\Controllers\Auth\OidcAuthController;
use App\Http\Controllers\Auth\ProfileMatchController;
use App\Http\Controllers\Auth\PublicAuthController;
use App\Http\Controllers\Auth\PublicPasswordResetController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\BookingsController;
use App\Http\Controllers\ChangeLogController;
use App\Http\Controllers\ClientRecordsNoticeController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuidedTourController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MailReplyLinkController;
use App\Http\Controllers\MailUnsubscribeController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PhoneVerificationPinController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileNotificationController;
use App\Http\Controllers\PublicCustomFormController;
use App\Http\Controllers\PushServiceWorkerController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\RobotsTxtController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Staff\CallerController;
use App\Http\Controllers\Staff\ClientController;
use App\Http\Controllers\Staff\ClientNoteController;
use App\Http\Controllers\Staff\ClientProfileLinkController;
use App\Http\Controllers\Staff\CrmOrganisationController;
use App\Http\Controllers\Staff\ProfileMatchSuggestionController;
use App\Http\Controllers\Staff\StaffClientRecordController;
use App\Http\Controllers\Staff\StaffMessageController;
use App\Http\Controllers\Staff\StaffReportProblemController;
use App\Http\Controllers\SubCoreController;
use App\Http\Controllers\SupportAttachmentController;
use App\Http\Controllers\ThemePreferenceController;
use App\Http\Controllers\Workspace\WorkspaceRecordSearchController;
use App\Http\Middleware\EnsureLocalReplyLoop;
use App\Support\Tour\GuidedTour;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Plugins\Tickets\Http\Controllers\Admin\AdminTicketEmbedFormController;

Route::middleware('guest')->group(function (): void {
    Route::view('/', 'auth.landing')->name('home');
});

Route::get('/robots.txt', RobotsTxtController::class)->name('robots');
Route::post('/csp-report', CspReportController::class)
    ->middleware('throttle:30,1')
    ->name('csp.report');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::post('/locale', [LocaleController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('locale.store');

Route::get('/change-log', ChangeLogController::class)->name('change-log.index');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/cookies', 'legal.cookies')->name('cookies');
Route::get('/help', [HelpController::class, 'public'])->name('help');
Route::get('/bookings', [BookingsController::class, 'index'])
    ->middleware('account.public')
    ->name('bookings.index');
Route::get('/bookings/{page}', [BookingsController::class, 'show'])
    ->where('page', '[a-z-]+')
    ->middleware('account.public')
    ->name('bookings.show');
Route::view('/terms', 'legal.terms')->name('terms');
Route::get('/mail/reply', MailReplyLinkController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('mail.reply');
Route::get('/mail/unsubscribe/{user}', [MailUnsubscribeController::class, 'show'])
    ->middleware(['signed', 'throttle:30,1'])
    ->whereNumber('user')
    ->name('mail.unsubscribe');
Route::post('/mail/unsubscribe/{user}', [MailUnsubscribeController::class, 'store'])
    ->middleware(['signed', 'throttle:30,1'])
    ->whereNumber('user')
    ->name('mail.unsubscribe.store');
Route::get('/log-in', static fn () => redirect()->route('public.login'))->name('login');
Route::get('/email/change/confirm/{user}/{hash}', [EmailChangeController::class, 'confirm'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('email.change.confirm');
Route::middleware('plugin.enabled:apes-cic,recruitment')->group(function (): void {
    require base_path('plugins/recruitment/routes/public.php');
});
Route::middleware('plugin.enabled:apes-cic,knowledge-base')->group(function (): void {
    require base_path('plugins/knowledge-base/routes/public.php');
});
Route::middleware('plugin.enabled:apes-cic,live-chat')->group(function (): void {
    require base_path('plugins/live-chat/routes/embed.php');
});
require base_path('plugins/tickets/routes/public.php');
require base_path('plugins/tickets/routes/embed.php');
Route::get('/forms/c/{publicKey}', [PublicCustomFormController::class, 'show'])
    ->where('publicKey', 'cf_[A-Za-z0-9]+')
    ->name('custom-forms.show');
Route::post('/forms/c/{publicKey}', [PublicCustomFormController::class, 'submit'])
    ->where('publicKey', 'cf_[A-Za-z0-9]+')
    ->middleware('throttle:20,1')
    ->name('custom-forms.submit');
Route::get('/storage/pet-profiles/{path?}', static fn () => abort(404))
    ->where('path', '.*');

Route::middleware('guest')->controller(PublicAuthController::class)->group(function (): void {
    Route::get('/login', 'showLogin')->name('public.login');
    Route::post('/login', 'login')->middleware('throttle:public-login')->name('public.login.submit');
    Route::get('/register', 'showRegister')->middleware('registration.open')->name('public.register');
    Route::post('/register', 'register')->middleware('registration.open')->name('public.register.submit');
});

Route::middleware('guest')->controller(TwoFactorChallengeController::class)->group(function (): void {
    Route::get('/two-factor-challenge', 'create')->name('two-factor.login');
    Route::post('/two-factor-challenge', 'store')
        ->middleware('throttle:two-factor-challenge')
        ->name('two-factor.login.store');
});

Route::middleware('guest')->controller(PublicPasswordResetController::class)->group(function (): void {
    Route::get('/forgot-password', 'create')->name('password.request');
    Route::post('/forgot-password', 'store')->middleware('throttle:public-password-reset-request')->name('password.email');
    Route::get('/reset-password/{token}', 'edit')->name('password.reset');
    Route::post('/reset-password', 'update')->middleware('throttle:public-password-reset-submit')->name('password.update');
    Route::get('/set-password/{token}', 'editSetPassword')->name('password.set');
    Route::post('/set-password', 'updateSetPassword')->middleware('throttle:public-password-reset-submit')->name('password.set.update');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/staff/login', function () {
        return view('auth.staff-login');
    })->name('staff.login');

    if (app()->environment(['local', 'testing'])) {
        Route::post('/staff/login', [PublicAuthController::class, 'localStaffLogin'])
            ->name('staff.local-login.submit');
    }
});

if (app()->environment(['local', 'testing'])) {
    Route::middleware(EnsureQaLoginEnabled::class)
        ->controller(QaLoginController::class)
        ->group(function (): void {
            Route::get('/qa', 'index')->name('qa.index');
            Route::post('/qa/login', 'store')->name('qa.login');
            Route::post('/qa/logout', 'destroy')->name('qa.logout');
        });
}

Route::get('/sw.js', PushServiceWorkerController::class)
    ->middleware('throttle:60,1')
    ->name('push.service-worker');

Route::get('/push/vapid-public-key', [PushSubscriptionController::class, 'vapidPublicKey'])
    ->middleware('throttle:60,1')
    ->name('push.vapid-public-key');

Route::prefix('staff/auth')->controller(OidcAuthController::class)->group(function (): void {
    Route::get('/login', 'login')->name('staff.auth.login');
    Route::get('/step-up', 'stepUp')->middleware('auth')->name('staff.auth.step-up');
    Route::get('/callback', 'callback')->name('staff.auth.callback');
    Route::post('/logout', 'logout')->middleware('auth')->name('auth.logout');
});

Route::middleware([
    'auth',
    'authorization.context',
    'directory.current',
    'account.password-changed',
])->group(function (): void {
    Route::get('/password/change-required', [ForcedPasswordChangeController::class, 'edit'])
        ->name('password.forced-change.edit');
    Route::post('/password/change-required', [ForcedPasswordChangeController::class, 'update'])
        ->middleware('throttle:public-password-change')
        ->name('password.forced-change.update');

    Route::prefix('admin/maintenance')
        ->name('admin.maintenance.')
        ->middleware([
            'maintenance.recovery',
            'admin.denial-audit',
            'can:admin.maintenance.manage',
        ])
        ->group(function (): void {
            Route::get('/', [AdminMaintenanceController::class, 'index'])
                ->name('index');
            Route::post('/activate', [AdminMaintenanceController::class, 'activate'])
                ->name('activate');
            Route::post('/deactivate', [AdminMaintenanceController::class, 'deactivate'])
                ->name('deactivate');
        });

    Route::controller(ProfileMatchController::class)->group(function (): void {
        Route::get('/register/profile-match', 'show')->name('public.register.profile-match');
        Route::post('/register/profile-match', 'submit')->name('public.register.profile-match.submit');
        Route::post('/register/profile-match/skip', 'skip')->name('public.register.profile-match.skip');
    });

    Route::get('/email/verify', function (Request $request) {
        if ($request->session()->get(ProfileMatchController::SESSION_PENDING) === true
            && $request->session()->get(ProfileMatchController::SESSION_COMPLETED) !== true) {
            return redirect()->route('public.register.profile-match');
        }

        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('onboarding.edit')
            : view('auth.verify-email');
    })->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('onboarding.edit');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', __('auth.verify_email.sent'));
    })->middleware('throttle:verification-resend')->name('verification.send');

    Route::get('/onboarding', [OnboardingController::class, 'edit'])->name('onboarding.edit');
    Route::put('/onboarding', [OnboardingController::class, 'update'])->name('onboarding.update');
});

Route::middleware([
    'auth',
    'authorization.context',
    'directory.current',
    'account.password-changed',
    'account.ready',
])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/', [AccountNotificationController::class, 'index'])->name('index');
        Route::get('/{notification}/open', [AccountNotificationController::class, 'open'])->name('open');
        Route::patch('/{notification}/read', [AccountNotificationController::class, 'markRead'])->name('read');
        Route::post('/read-all', [AccountNotificationController::class, 'markAllRead'])->name('read-all');
    });
    Route::get('/workspace/search/records', WorkspaceRecordSearchController::class)
        ->middleware('throttle:60,1')
        ->name('workspace.search.records');

    Route::middleware(['plugin.enabled:apes-cic,knowledge-base', 'can:apes-cic.knowledge-base.view'])
        ->prefix('knowledge-base/staff')
        ->name('knowledge-base.staff.')
        ->group(function (): void {
            require base_path('plugins/knowledge-base/routes/staff.php');
        });
    Route::middleware(['plugin.enabled:apes-cic,live-chat', 'can:apes-cic.live-chat.answer'])
        ->prefix('live-chat/staff')
        ->name('live-chat.staff.')
        ->group(function (): void {
            require base_path('plugins/live-chat/routes/staff.php');
        });
    Route::middleware(['plugin.enabled:apes-cic,live-chat', 'can:apes-cic.live-chat.answer'])
        ->prefix('live-chat')
        ->name('live-chat.')
        ->group(function (): void {
            require base_path('plugins/live-chat/routes/console.php');
        });
    Route::get('/help/staff', [HelpController::class, 'staff'])->name('help.staff');
    Route::get('/help/admin', [HelpController::class, 'admin'])->name('help.admin');
    Route::get('/staff/report-problem', [StaffReportProblemController::class, 'create'])
        ->name('staff.report-problem.create');
    Route::post('/staff/report-problem', [StaffReportProblemController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('staff.report-problem.store');
    Route::post('/tour/{audience}/complete', [GuidedTourController::class, 'complete'])
        ->whereIn('audience', GuidedTour::AUDIENCES)
        ->middleware('throttle:20,1')
        ->name('tour.complete');
    Route::post('/account/client-records-notice/dismiss', [ClientRecordsNoticeController::class, 'dismiss'])
        ->middleware('throttle:20,1')
        ->name('client-records-notice.dismiss');
    Route::post('/account/theme-preference', [ThemePreferenceController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('account.theme-preference.store');
    Route::prefix('staff/callers')->name('callers.')->group(function (): void {
        Route::get('/', [CallerController::class, 'index'])->name('index');
        Route::get('/{caller}', [CallerController::class, 'show'])->whereNumber('caller')->name('show');
        Route::post('/{caller}/verify', [CallerController::class, 'verify'])
            ->whereNumber('caller')
            ->middleware('throttle:20,1')
            ->name('verify');
        Route::post('/{caller}/end-call', [CallerController::class, 'endCall'])->whereNumber('caller')->name('end-call');
        Route::put('/{caller}/details', [CallerController::class, 'updateDetails'])->whereNumber('caller')->name('details.update');
        Route::post('/{caller}/call-logs', [CallerController::class, 'storeCallLog'])->whereNumber('caller')->name('call-logs.store');
    });
    Route::prefix('staff/messages')->name('messages.')->group(function (): void {
        Route::get('/', [StaffMessageController::class, 'index'])->name('index');
        Route::get('/create', [StaffMessageController::class, 'create'])->name('create');
        Route::post('/', [StaffMessageController::class, 'store'])->middleware('throttle:30,1')->name('store');
        Route::get('/user-candidates', [StaffMessageController::class, 'userCandidates'])->name('user-candidates');
        Route::get('/{message}', [StaffMessageController::class, 'show'])->whereNumber('message')->name('show');
        Route::get('/{message}/edit', [StaffMessageController::class, 'edit'])->whereNumber('message')->name('edit');
        Route::put('/{message}', [StaffMessageController::class, 'update'])->whereNumber('message')->middleware('throttle:30,1')->name('update');
        Route::get('/{message}/preview', [StaffMessageController::class, 'preview'])->whereNumber('message')->name('preview');
        Route::post('/{message}/confirm', [StaffMessageController::class, 'confirm'])->whereNumber('message')->middleware('throttle:staff-messages')->name('confirm');
    });
    Route::prefix('staff/clients/match-suggestions')->name('clients.match-suggestions.')->group(function (): void {
        Route::get('/', [ProfileMatchSuggestionController::class, 'index'])
            ->middleware('can:staff.clients.manage')
            ->name('index');
        Route::post('/{suggestion}/approve', [ProfileMatchSuggestionController::class, 'approve'])
            ->whereNumber('suggestion')
            ->middleware(['can:staff.clients.manage', 'throttle:30,1'])
            ->name('approve');
        Route::post('/{suggestion}/reject', [ProfileMatchSuggestionController::class, 'reject'])
            ->whereNumber('suggestion')
            ->middleware(['can:staff.clients.manage', 'throttle:30,1'])
            ->name('reject');
    });
    Route::prefix('staff/organisations')->name('organisations.')->group(function (): void {
        Route::get('/', [CrmOrganisationController::class, 'index'])->name('index');
        Route::get('/create', [CrmOrganisationController::class, 'create'])->name('create');
        Route::post('/', [CrmOrganisationController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/{organisation}', [CrmOrganisationController::class, 'show'])->whereNumber('organisation')->name('show');
        Route::post('/{organisation}/people', [CrmOrganisationController::class, 'linkPerson'])
            ->whereNumber('organisation')
            ->middleware('throttle:20,1')
            ->name('people.store');
    });

    Route::prefix('staff/clients')->name('clients.')->group(function (): void {
        Route::get('/', [ClientController::class, 'index'])->name('index');
        Route::post('/', [ClientController::class, 'store'])->middleware('throttle:20,1')->name('store');
        Route::get('/{client}', [ClientController::class, 'show'])->whereNumber('client')->name('show');
        Route::post('/{client}/organisations', [CrmOrganisationController::class, 'storeForClient'])
            ->whereNumber('client')
            ->middleware('throttle:20,1')
            ->name('organisations.store');
        Route::post('/{client}/organisations/link', [CrmOrganisationController::class, 'linkFromClient'])
            ->whereNumber('client')
            ->middleware('throttle:20,1')
            ->name('organisations.link');
        Route::post('/{client}/notes', [ClientNoteController::class, 'store'])
            ->whereNumber('client')
            ->middleware('throttle:30,1')
            ->name('notes.store');
        Route::put('/{client}/notes/{note}', [ClientNoteController::class, 'update'])
            ->whereNumber('client')
            ->whereNumber('note')
            ->name('notes.update');
        Route::delete('/{client}/notes/{note}', [ClientNoteController::class, 'destroy'])
            ->whereNumber('client')
            ->whereNumber('note')
            ->name('notes.destroy');
        Route::post('/{client}/tickets', [StaffClientRecordController::class, 'storeTicket'])
            ->whereNumber('client')
            ->middleware('throttle:30,1')
            ->name('tickets.store');
        Route::post('/{client}/cases', [StaffClientRecordController::class, 'storeCase'])
            ->whereNumber('client')
            ->middleware('throttle:30,1')
            ->name('cases.store');
        Route::post('/{client}/password-reset', [ClientController::class, 'resetLocalPassword'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('password-reset');
        Route::post('/{client}/create-account', [ClientController::class, 'createAccount'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('create-account');
        Route::post('/{client}/resend-sign-in', [ClientController::class, 'resendSignInDetails'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('resend-sign-in');
        Route::post('/{client}/two-factor-reset', [ClientController::class, 'resetTwoFactor'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('two-factor.reset');
        Route::post('/{client}/suspension', [ClientController::class, 'suspend'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('suspension.store');
        Route::delete('/{client}/suspension', [ClientController::class, 'reactivate'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('suspension.destroy');
        Route::get('/{client}/link-profile', [ClientProfileLinkController::class, 'create'])
            ->whereNumber('client')
            ->middleware('can:staff.clients.manage')
            ->name('link-profile');
        Route::post('/{client}/link-profile', [ClientProfileLinkController::class, 'store'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('link-profile.store');
        Route::post('/{client}/unlink-profile', [ClientProfileLinkController::class, 'unlink'])
            ->whereNumber('client')
            ->middleware(['can:staff.clients.manage', 'throttle:20,1'])
            ->name('unlink-profile');
    });
    Route::get('/support/attachments/{attachment}', [SupportAttachmentController::class, 'download'])
        ->name('support.attachments.download');
    Route::delete('/support/attachments/{attachment}', [SupportAttachmentController::class, 'destroy'])
        ->name('support.attachments.destroy');

    Route::get('/account', [AccountSettingsController::class, 'show'])->name('account.show');
    Route::get('/account/profile', [AccountSettingsController::class, 'profile'])->name('account.profile');
    Route::get('/account/security', [AccountSettingsController::class, 'security'])->name('account.security');
    Route::delete('/account/security/sessions/others', [AccountSecurityController::class, 'destroyOtherSessions'])
        ->middleware(['account.step-up', 'throttle:6,1'])
        ->name('account.security.sessions.destroy-others');
    Route::get('/account/requests', [AccountSettingsController::class, 'requests'])->name('account.requests');
    Route::get('/account/consents', [AccountSettingsController::class, 'consents'])->name('account.consents');
    Route::get('/account/download', [AccountSettingsController::class, 'download'])->name('account.download');
    Route::get('/account/privacy', [AccountSettingsController::class, 'privacy'])->name('account.privacy');
    Route::put('/account/privacy/contact-preferences', [AccountPrivacyController::class, 'updateContactPreference'])
        ->middleware('throttle:60,1')
        ->name('account.privacy.contact-preferences.update');
    Route::get('/account/privacy/data-export', [AccountPrivacyController::class, 'download'])
        ->middleware('throttle:6,1')
        ->name('account.privacy.data-export');
    Route::post('/account/privacy/deletion-request', [AccountPrivacyController::class, 'requestDeletion'])
        ->middleware('throttle:6,1')
        ->name('account.privacy.deletion-request');

    Route::get('/profile', [AccountSettingsController::class, 'legacyProfileRedirect'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Step-up (#233): password.confirm via account.step-up. Wire later children
    // (MFA #231/#232) with the same middleware alias. Username #227 / email #228 use it here.
    Route::put('/profile/username', [ProfileController::class, 'updateUsername'])
        ->middleware(['account.step-up', 'throttle:public-username-change'])
        ->name('profile.username.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware(['account.step-up', 'throttle:public-password-change'])
        ->name('profile.password.update');
    Route::put('/profile/phone-pin', [PhoneVerificationPinController::class, 'update'])
        ->middleware(['account.step-up', 'throttle:6,1'])
        ->name('profile.phone-pin.update');
    Route::post('/profile/email/change', [EmailChangeController::class, 'store'])
        ->middleware(['account.step-up', 'throttle:public-email-change'])
        ->name('profile.email.change');
    Route::delete('/profile/email/pending', [EmailChangeController::class, 'destroy'])
        ->middleware(['throttle:public-email-change'])
        ->name('profile.email.cancel');
    Route::get('/profile/two-factor', [TwoFactorController::class, 'show'])
        ->name('two-factor.setup');
    Route::post('/profile/two-factor', [TwoFactorController::class, 'store'])
        ->middleware(['account.step-up', 'throttle:two-factor-manage'])
        ->name('two-factor.enable');
    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->middleware(['throttle:two-factor-manage'])
        ->name('two-factor.confirm');
    Route::delete('/profile/two-factor', [TwoFactorController::class, 'destroy'])
        ->middleware(['account.step-up', 'throttle:two-factor-manage'])
        ->name('two-factor.disable');
    Route::post('/profile/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate'])
        ->middleware(['account.step-up', 'throttle:two-factor-manage'])
        ->name('two-factor.recovery.regenerate');
    Route::get('/profile/staff-photo', [ProfileController::class, 'staffPhoto'])->name('profile.staff-photo');

    Route::post('/push/subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('push.subscriptions.store');
    Route::delete('/push/subscriptions', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('push.subscriptions.destroy');

    Route::put('/profile/notifications', [ProfileNotificationController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('profile.notifications.update');
    Route::delete('/profile/notifications/devices/{subscription}', [ProfileNotificationController::class, 'destroyDevice'])
        ->whereNumber('subscription')
        ->middleware('throttle:30,1')
        ->name('profile.notifications.devices.destroy');
    Route::post('/profile/notifications/devices/{subscription}/test', [ProfileNotificationController::class, 'sendTest'])
        ->whereNumber('subscription')
        ->middleware('throttle:30,1')
        ->name('profile.notifications.devices.test');

    Route::get('/user/confirm-password', [ConfirmPasswordController::class, 'show'])
        ->name('password.confirm');
    Route::post('/user/confirm-password', [ConfirmPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.confirm.store');

    Route::middleware('plugin.enabled:apes-cic,recruitment')->group(function (): void {
        require base_path('plugins/recruitment/routes/public-auth.php');
    });

    Route::prefix('apes-cic')->name('apes-cic.')->group(function (): void {
        Route::get('/', [SubCoreController::class, 'show'])
            ->defaults('subCoreKey', 'apes-cic')
            ->middleware('service.selected:apes-cic')
            ->name('index');
        Route::middleware(['plugin.enabled:apes-cic,tickets', 'service.selected:apes-cic'])
            ->group(function (): void {
                require base_path('plugins/tickets/routes/apes-cic.php');
            });
        Route::middleware(['plugin.enabled:apes-cic,cases', 'service.selected:apes-cic'])
            ->group(function (): void {
                require base_path('plugins/cases/routes/apes-cic.php');
            });
        Route::middleware(['plugin.enabled:apes-cic,recruitment', 'service.selected:apes-cic'])
            ->group(function (): void {
                require base_path('plugins/recruitment/routes/apes-cic.php');
            });
    });

    Route::prefix('shelter')->name('shelter.')->group(function (): void {
        Route::get('/', [SubCoreController::class, 'show'])
            ->defaults('subCoreKey', 'shelter-rescue')
            ->middleware('service.selected:shelter-rescue')
            ->name('index');
        Route::middleware(['plugin.enabled:shelter-rescue,tickets', 'service.selected:shelter-rescue'])
            ->group(function (): void {
                require base_path('plugins/tickets/routes/shelter.php');
            });
        Route::middleware(['plugin.enabled:shelter-rescue,pet-profiles', 'service.selected:shelter-rescue'])
            ->group(function (): void {
                require base_path('plugins/pet-profiles/routes/shelter.php');
            });
        Route::middleware(['plugin.enabled:shelter-rescue,cases', 'service.selected:shelter-rescue'])
            ->group(function (): void {
                require base_path('plugins/cases/routes/shelter.php');
            });
    });

    Route::prefix('petcare')->name('petcare.')->group(function (): void {
        Route::get('/', [SubCoreController::class, 'show'])
            ->defaults('subCoreKey', 'pet-care-clinic')
            ->middleware('service.selected:pet-care-clinic')
            ->name('index');
        Route::middleware(['plugin.enabled:pet-care-clinic,tickets', 'service.selected:pet-care-clinic'])
            ->group(function (): void {
                require base_path('plugins/tickets/routes/petcare.php');
            });
        Route::middleware(['plugin.enabled:pet-care-clinic,pet-profiles', 'service.selected:pet-care-clinic'])
            ->group(function (): void {
                require base_path('plugins/pet-profiles/routes/petcare.php');
            });
        Route::middleware(['plugin.enabled:pet-care-clinic,consultations', 'service.selected:pet-care-clinic'])
            ->group(function (): void {
                require base_path('plugins/consultations/routes/petcare.php');
            });
    });

    Route::prefix('superadmin')
        ->name('superadmin.')
        ->middleware('admin.denial-audit')
        ->group(function (): void {
            // Legacy Super Admin shell URLs collapse into the unified Admin area (#252 / #293 / #459 ? 301).
            Route::get('/', fn () => redirect()->route('admin.index', request()->query(), 301))
                ->middleware('can:admin.analytics.view')
                ->name('index');
            Route::get('/groups', fn () => redirect()->route('admin.groups.index', [], 301))
                ->middleware('can:admin.groups.view')
                ->name('groups');
            Route::get('/plugins', fn () => redirect()->route('admin.modules.index', [], 301))
                ->middleware('can:admin.modules.view')
                ->name('plugins');
            Route::get('/modules', fn () => redirect()->route('admin.modules.index', [], 301))
                ->middleware('can:admin.modules.view')
                ->name('modules');
        });

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('admin.denial-audit')
        ->group(function (): void {
            Route::get('/', AdminHomeController::class)
                ->name('index');

            Route::get('/public-accounts', [AdminUserController::class, 'publicAccountsIndex'])
                ->middleware('can:admin.users.view')
                ->name('public-accounts.index');
            Route::get('/public-profiles', [AdminUserController::class, 'publicProfilesIndex'])
                ->middleware('can:admin.public-profiles.view')
                ->name('public-profiles.index');
            Route::get('/staff-accounts', [AdminUserController::class, 'staffAccountsIndex'])
                ->middleware('can:admin.users.view')
                ->name('staff-accounts.index');
            Route::get('/public-accounts/{user}', [AdminUserController::class, 'publicAccountShow'])
                ->middleware('can:admin.users.view')
                ->name('public-accounts.show');
            Route::get('/public-profiles/match-suggestions', [AdminProfileMatchSuggestionController::class, 'index'])
                ->middleware('can:admin.public-profiles.manage')
                ->name('public-profiles.match-suggestions.index');
            Route::post('/public-profiles/match-suggestions/{suggestion}/approve', [AdminProfileMatchSuggestionController::class, 'approve'])
                ->whereNumber('suggestion')
                ->middleware(['can:admin.public-profiles.manage', 'throttle:30,1'])
                ->name('public-profiles.match-suggestions.approve');
            Route::post('/public-profiles/match-suggestions/{suggestion}/reject', [AdminProfileMatchSuggestionController::class, 'reject'])
                ->whereNumber('suggestion')
                ->middleware(['can:admin.public-profiles.manage', 'throttle:30,1'])
                ->name('public-profiles.match-suggestions.reject');
            Route::get('/public-profiles/{user}', [AdminUserController::class, 'publicProfileShow'])
                ->middleware('can:admin.public-profiles.view')
                ->name('public-profiles.show');
            Route::get('/public-profiles/{user}/link-profile', [PublicProfileLinkController::class, 'create'])
                ->middleware('can:admin.public-profiles.manage')
                ->name('public-profiles.link-profile');
            Route::post('/public-profiles/{user}/link-profile', [PublicProfileLinkController::class, 'store'])
                ->middleware(['can:admin.public-profiles.manage', 'throttle:20,1'])
                ->name('public-profiles.link-profile.store');
            Route::post('/public-profiles/{user}/unlink-profile', [PublicProfileLinkController::class, 'unlink'])
                ->middleware(['can:admin.public-profiles.manage', 'throttle:20,1'])
                ->name('public-profiles.unlink-profile');
            Route::get('/public-accounts/{user}/link-profile', [PublicProfileLinkController::class, 'create'])
                ->middleware('can:admin.public-profiles.manage')
                ->name('public-accounts.link-profile');
            Route::post('/public-accounts/{user}/link-profile', [PublicProfileLinkController::class, 'store'])
                ->middleware(['can:admin.public-profiles.manage', 'throttle:20,1'])
                ->name('public-accounts.link-profile.store');
            Route::post('/public-accounts/{user}/unlink-profile', [PublicProfileLinkController::class, 'unlink'])
                ->middleware(['can:admin.public-profiles.manage', 'throttle:20,1'])
                ->name('public-accounts.unlink-profile');
            Route::get('/staff-accounts/{user}', [AdminUserController::class, 'staffAccountShow'])
                ->middleware('can:admin.users.view')
                ->name('staff-accounts.show');

            Route::get('/users', [AdminUserController::class, 'redirectLegacyUsersIndex'])
                ->middleware('can:admin.users.view')
                ->name('users.index');
            Route::get('/users/{user}', [AdminUserController::class, 'redirectLegacyUsersShow'])
                ->middleware('can:admin.users.view')
                ->name('users.show');
            Route::put('/users/{user}/profile', [AdminUserController::class, 'updateProfile'])
                ->middleware('can:admin.users.manage')
                ->name('users.profile.update');
            Route::put('/users/{user}/staff-profile', [AdminUserController::class, 'updateStaffProfile'])
                ->middleware('can:admin.users.manage')
                ->name('users.staff-profile.update');
            Route::get('/users/{user}/staff-photo', [AdminUserController::class, 'staffPhoto'])
                ->middleware('can:admin.users.view')
                ->name('users.staff-photo');
            Route::put('/users/{user}/roles', [AdminUserController::class, 'updateRoles'])
                ->middleware('can:admin.users.manage')
                ->name('users.roles.update');
            Route::post('/users/{user}/suspension', [AdminUserController::class, 'suspend'])
                ->middleware('can:admin.users.manage')
                ->name('users.suspension.store');
            Route::delete('/users/{user}/suspension', [AdminUserController::class, 'reactivate'])
                ->middleware('can:admin.users.manage')
                ->name('users.suspension.destroy');
            Route::post('/users/{user}/password-reset', [AdminUserController::class, 'resetLocalPassword'])
                ->middleware('can:admin.users.manage')
                ->name('users.password-reset');
            Route::post('/users/{user}/create-account', [AdminUserController::class, 'createAccountFromProfile'])
                ->middleware('can:admin.users.manage')
                ->name('users.create-account');
            Route::post('/users/{user}/resend-sign-in', [AdminUserController::class, 'resendSignInDetails'])
                ->middleware('can:admin.users.manage')
                ->name('users.resend-sign-in');
            Route::post('/users/{user}/pending-first-login-chase', [AdminUserController::class, 'chasePendingFirstLogin'])
                ->middleware('can:admin.users.manage')
                ->name('users.pending-first-login-chase');
            Route::put('/users/{user}/contact-preferences', [AdminUserController::class, 'updateContactPreferences'])
                ->middleware('can:admin.users.manage')
                ->name('users.contact-preferences.update');
            Route::post('/users/{user}/two-factor-reset', [AdminUserController::class, 'resetTwoFactor'])
                ->middleware('can:admin.users.manage')
                ->name('users.two-factor.reset');

            Route::get('/security', [AdminSecurityController::class, 'index'])
                ->middleware('can:admin.security.view')
                ->name('security.index');
            Route::get('/security/audit-log', [AdminSecurityController::class, 'auditLog'])
                ->middleware('can:admin.security.view')
                ->name('security.audit-log');
            Route::get('/security/audit-log/export', [AdminSecurityController::class, 'exportAuditLog'])
                ->middleware('can:admin.security.manage')
                ->name('security.audit-log.export');
            Route::get('/security/keys-and-secrets', [AdminSecurityController::class, 'keysAndSecrets'])
                ->middleware('can:admin.security.view')
                ->name('security.keys-and-secrets');
            Route::put('/security/keys-and-secrets/mailbox-password', [AdminKeysAndSecretsController::class, 'store'])
                ->middleware(['can:admin.security.manage', 'account.step-up'])
                ->name('security.keys-and-secrets.store');
            Route::delete('/security/keys-and-secrets/mailbox-password', [AdminKeysAndSecretsController::class, 'destroy'])
                ->middleware(['can:admin.security.manage', 'account.step-up'])
                ->name('security.keys-and-secrets.destroy');
            Route::post('/security/keys-and-secrets/mailbox-password/test', [AdminKeysAndSecretsController::class, 'test'])
                ->middleware(['can:admin.security.manage', 'account.step-up', 'throttle:5,1'])
                ->name('security.keys-and-secrets.test');
            Route::get('/security/sign-in-policy', [AdminSecurityController::class, 'signInPolicy'])
                ->middleware('can:admin.security.view')
                ->name('security.sign-in-policy');
            Route::put('/security/sign-in-policy', [AdminSecurityController::class, 'updateSignInPolicy'])
                ->middleware('can:admin.security.manage')
                ->name('security.sign-in-policy.update');

            Route::get('/access', [AdminAccessController::class, 'index'])
                ->name('access.index');
            Route::post('/access/sync', [AdminAccessController::class, 'sync'])
                ->middleware('can:admin.group-mappings.manage')
                ->name('access.sync');
            Route::put('/access/matrix', [AdminAccessController::class, 'updateMatrix'])
                ->middleware('can:admin.group-mappings.manage')
                ->name('access.matrix.update');
            Route::post('/access/groups/{directoryGroup}/mappings', [AdminAccessController::class, 'storeMapping'])
                ->middleware('can:admin.group-mappings.manage')
                ->name('access.mappings.store');
            Route::delete('/access/mappings/{mapping}', [AdminAccessController::class, 'destroyMapping'])
                ->middleware('can:admin.group-mappings.manage')
                ->name('access.mappings.destroy');
            Route::post('/access/job-roles', [AdminAccessController::class, 'storeJobRole'])
                ->middleware('can:admin.roles.manage')
                ->name('access.job-roles.store');
            Route::get('/access/job-roles/{role}', [AdminAccessController::class, 'showJobRole'])
                ->middleware('can:admin.roles.view')
                ->name('access.job-roles.show');
            Route::put('/access/job-roles/{role}', [AdminAccessController::class, 'updateJobRole'])
                ->middleware('can:admin.roles.manage')
                ->name('access.job-roles.update');
            Route::delete('/access/job-roles/{role}', [AdminAccessController::class, 'destroyJobRole'])
                ->middleware('can:admin.roles.manage')
                ->name('access.job-roles.destroy');

            Route::get('/groups', fn () => redirect()->route('admin.access.index', ['tab' => 'groups'], 301))
                ->middleware('can:admin.groups.view')
                ->name('groups.index');
            Route::get('/groups/{directoryGroup}', [AdminGroupController::class, 'show'])
                ->middleware('can:admin.groups.view')
                ->name('groups.show');
            Route::get('/roles', fn () => redirect()->route('admin.access.index', ['tab' => 'job-roles'], 301))
                ->middleware('can:admin.roles.view')
                ->name('roles.index');
            Route::get('/roles/{role}', fn (string $role) => redirect()->route('admin.access.job-roles.show', $role, 301))
                ->middleware('can:admin.roles.view')
                ->name('roles.show');
            Route::get('/permissions', fn () => redirect()->route('admin.access.index', ['tab' => 'permissions'], 301))
                ->middleware('can:admin.permissions.view')
                ->name('permissions.index');

            Route::get('/emails', [AdminEmailController::class, 'index'])
                ->middleware('can:admin.emails.view')
                ->name('emails.index');
            Route::get('/emails/log', [AdminEmailController::class, 'log'])
                ->middleware('can:admin.emails.view')
                ->name('emails.log');
            Route::get('/emails/inbound', [AdminInboundEmailController::class, 'index'])
                ->middleware('can:admin.emails.view')
                ->name('emails.inbound.index');
            Route::put('/emails/inbound/services', [AdminInboundEmailController::class, 'updateServices'])
                ->middleware('can:admin.emails.manage')
                ->name('emails.inbound.services.update');
            Route::get('/emails/import', [AdminEmailImportController::class, 'index'])
                ->middleware('can:admin.emails.view')
                ->name('emails.import.index');
            // Connection form retired (#809); test and probe use the built-in connection (#812).
            Route::post('/emails/import/test', [AdminEmailImportController::class, 'test'])
                ->middleware('can:admin.settings.manage')
                ->name('emails.import.test');
            Route::post('/emails/import/probe', [AdminEmailImportController::class, 'probe'])
                ->middleware(['can:admin.settings.manage', 'throttle:5,1'])
                ->name('emails.import.probe');
            Route::post('/emails/import/fetch', [AdminEmailImportController::class, 'fetch'])
                ->middleware(['can:admin.emails.manage', 'throttle:10,1'])
                ->name('emails.import.fetch');
            Route::post('/emails/import/retry-failed', [AdminEmailImportController::class, 'retryFailed'])
                ->middleware(['can:admin.emails.manage', 'throttle:10,1'])
                ->name('emails.import.retry-failed');
            Route::get('/settings', [AdminSettingsController::class, 'index'])
                ->middleware('can:admin.settings.view')
                ->name('settings.index');
            // The Reply mailbox tab moved to Admin → Emails → Import (#774).
            Route::get('/settings/reply-mailbox', fn () => redirect()->route('admin.emails.import.index', [], 301))
                ->middleware('can:admin.settings.view')
                ->name('settings.reply-mailbox');
            // Keys and secrets page moved to Admin → Security (#947); mutations keep working on the old paths.
            Route::get('/settings/keys-and-secrets', fn () => redirect()->route('admin.security.keys-and-secrets', [], 301))
                ->middleware('can:admin.settings.view')
                ->name('settings.keys-and-secrets');
            Route::put('/settings/keys-and-secrets/mailbox-password', [AdminKeysAndSecretsController::class, 'store'])
                ->middleware(['can:admin.security.manage', 'account.step-up'])
                ->name('settings.keys-and-secrets.store');
            Route::delete('/settings/keys-and-secrets/mailbox-password', [AdminKeysAndSecretsController::class, 'destroy'])
                ->middleware(['can:admin.security.manage', 'account.step-up'])
                ->name('settings.keys-and-secrets.destroy');
            Route::post('/settings/keys-and-secrets/mailbox-password/test', [AdminKeysAndSecretsController::class, 'test'])
                ->middleware(['can:admin.security.manage', 'account.step-up', 'throttle:5,1'])
                ->name('settings.keys-and-secrets.test');
            Route::get('/settings/{tab}', [AdminSettingsController::class, 'show'])
                ->middleware('can:admin.settings.view')
                ->name('settings.show');
            Route::put('/settings/general', [AdminGeneralSettingsController::class, 'update'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.general.update');
            Route::put('/settings/push-notifications/vapid', [AdminPushNotificationsController::class, 'storeVapid'])
                ->middleware(['can:admin.settings.manage', 'account.step-up'])
                ->name('settings.push-notifications.vapid.store');
            Route::delete('/settings/push-notifications/vapid', [AdminPushNotificationsController::class, 'clearVapid'])
                ->middleware(['can:admin.settings.manage', 'account.step-up'])
                ->name('settings.push-notifications.vapid.clear');
            Route::post('/settings/push-notifications/vapid/generate', [AdminPushNotificationsController::class, 'generateVapid'])
                ->middleware(['can:admin.settings.manage', 'account.step-up'])
                ->name('settings.push-notifications.vapid.generate');
            Route::put('/settings/push-notifications/pause', [AdminPushNotificationsController::class, 'updatePause'])
                ->middleware(['can:admin.settings.manage', 'account.step-up'])
                ->name('settings.push-notifications.pause.update');
            Route::post('/settings/push-notifications/test', [AdminPushNotificationsController::class, 'sendTest'])
                ->middleware(['can:admin.settings.manage', 'account.step-up', 'throttle:5,1'])
                ->name('settings.push-notifications.test');
            Route::put('/settings/integrations/{integration}', [AdminIntegrationController::class, 'update'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.integrations.update');
            Route::post('/settings/integrations/{integration}/test', [AdminIntegrationController::class, 'test'])
                ->middleware(['can:admin.settings.manage', 'throttle:10,1'])
                ->name('settings.integrations.test');
            Route::post('/settings/api-clients', [AdminApiClientController::class, 'store'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('settings.api-clients.store');
            Route::put('/settings/api-clients/{apiClient}', [AdminApiClientController::class, 'update'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.api-clients.update');
            Route::post('/settings/api-clients/{apiClient}/rotate', [AdminApiClientController::class, 'rotate'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('settings.api-clients.rotate');
            Route::post('/settings/api-clients/{apiClient}/revoke', [AdminApiClientController::class, 'revoke'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.api-clients.revoke');
            Route::post('/settings/webhooks', [AdminWebhookController::class, 'store'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('settings.webhooks.store');
            Route::post('/settings/webhooks/{webhookEndpoint}/secret', [AdminWebhookController::class, 'rotateSecret'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('settings.webhooks.secret');
            Route::post('/settings/webhooks/{webhookEndpoint}/toggle', [AdminWebhookController::class, 'toggle'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.webhooks.toggle');
            Route::delete('/settings/webhooks/{webhookEndpoint}', [AdminWebhookController::class, 'destroy'])
                ->middleware('can:admin.settings.manage')
                ->name('settings.webhooks.destroy');
            Route::post('/settings/webhooks/deliveries/{webhookDelivery}/replay', [AdminWebhookController::class, 'replay'])
                ->middleware(['can:admin.settings.manage', 'throttle:30,1'])
                ->name('settings.webhooks.replay');
            Route::middleware('can:forms.manage')->group(function (): void {
                Route::get('/forms', [AdminFormsController::class, 'index'])
                    ->name('forms.index');
                Route::get('/forms/create', [AdminFormCreateController::class, 'create'])
                    ->name('forms.create');
                Route::post('/forms/create/type', [AdminFormCreateController::class, 'storeType'])
                    ->name('forms.create.type');
                Route::post('/forms/create/start', [AdminFormCreateController::class, 'storeStart'])
                    ->name('forms.create.start');
                Route::post('/forms/create', [AdminFormCreateController::class, 'store'])
                    ->middleware('throttle:20,1')
                    ->name('forms.create.store');
                Route::get('/forms/{form}', [AdminFormsController::class, 'show'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.show');
                Route::get('/forms/{form}/tab/{tab}', [AdminFormsController::class, 'show'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->where('tab', 'overview|fields|spam|privacy|submissions|history|embedding')
                    ->name('forms.show.tab');
                Route::post('/forms/{form}/copy', [AdminFormDefaultController::class, 'copy'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->middleware('throttle:20,1')
                    ->name('forms.copy');
                Route::post('/forms/{form}/hub-status', [AdminFormDefaultController::class, 'pause'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.hub-status');
                Route::put('/forms/{form}/name', [AdminFormDefaultController::class, 'rename'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.rename');
                Route::delete('/forms/{form}/custom', [AdminFormDefaultController::class, 'destroy'])
                    ->where('form', 'custom\.form\.\d+')
                    ->name('forms.custom.destroy');
                Route::post('/forms/{form}/custom-fields', [AdminCustomFormController::class, 'storeField'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.custom.fields.store');
                Route::put('/forms/{form}/custom-fields/{field}', [AdminCustomFormController::class, 'updateField'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->whereNumber('field')
                    ->name('forms.custom.fields.update');
                Route::delete('/forms/{form}/custom-fields/{field}', [AdminCustomFormController::class, 'destroyField'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->whereNumber('field')
                    ->name('forms.custom.fields.destroy');
                Route::post('/forms/{form}/custom-fields/{field}/move', [AdminCustomFormController::class, 'moveField'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->whereNumber('field')
                    ->name('forms.custom.fields.move');
                Route::put('/forms/{form}/custom-settings', [AdminCustomFormController::class, 'updateSettings'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.custom.settings');
                Route::post('/forms/{form}/custom-publish', [AdminCustomFormController::class, 'publish'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.custom.publish');
                Route::get('/forms/{form}/custom-export', [AdminCustomFormController::class, 'export'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.custom.export');
                Route::put('/forms/{form}/ticket-copy', [AdminFormTicketCopyController::class, 'update'])
                    ->where('form', 'tickets\.embed\.\d+')
                    ->name('forms.ticket-copy.update');
                Route::post('/forms/{form}/pause', [AdminFormTicketCopyController::class, 'pause'])
                    ->where('form', 'tickets\.embed\.\d+')
                    ->name('forms.ticket-copy.pause');
                Route::post('/forms/recruitment', [AdminFormRecruitmentFormController::class, 'store'])
                    ->middleware('throttle:20,1')
                    ->name('forms.recruitment.store');
                Route::post('/forms/{form}/publish', [AdminFormRecruitmentFormController::class, 'publish'])
                    ->where('form', '(?:recruitment\.form\.\d+|tickets\.embed\.\d+)')
                    ->name('forms.recruitment.publish');
                Route::post('/forms/{form}/recruitment-status', [AdminFormRecruitmentFormController::class, 'pause'])
                    ->where('form', '(?:recruitment\.form\.\d+|tickets\.embed\.\d+)')
                    ->name('forms.recruitment.pause');
                Route::delete('/forms/{form}/ticket-copy', [AdminFormTicketCopyController::class, 'destroy'])
                    ->where('form', 'tickets\.embed\.\d+')
                    ->name('forms.ticket-copy.destroy');
                Route::put('/forms/{form}/spam', [AdminFormHubSettingsController::class, 'updateSpam'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.spam.update');
                Route::put('/forms/{form}/privacy', [AdminFormHubSettingsController::class, 'updatePrivacy'])
                    ->where('form', '[A-Za-z0-9._-]+')
                    ->name('forms.privacy.update');
                Route::put('/forms/{form}/embedding', [AdminFormEmbeddingController::class, 'update'])
                    ->where('form', '(?:tickets\.open-a-ticket|tickets\.embed\.\d+|recruitment\.form\.\d+|custom\.contact-us|custom\.form\.\d+)')
                    ->name('forms.embedding.update');
                Route::post('/forms/{form}/embedding/pause', [AdminFormEmbeddingController::class, 'pause'])
                    ->where('form', '(?:tickets\.open-a-ticket|tickets\.embed\.\d+|recruitment\.form\.\d+|custom\.contact-us|custom\.form\.\d+)')
                    ->name('forms.embedding.pause');
                Route::put('/forms/{form}/embedding/theme', [AdminFormEmbedThemeController::class, 'update'])
                    ->where('form', '(?:tickets\.open-a-ticket|tickets\.embed\.\d+|recruitment\.form\.\d+|custom\.contact-us|custom\.form\.\d+)')
                    ->name('forms.embedding.theme');
                Route::post('/forms/{form}/embedding/rotate', [AdminFormEmbedKeyController::class, 'rotate'])
                    ->where('form', '(?:tickets\.open-a-ticket|tickets\.embed\.\d+|recruitment\.form\.\d+|custom\.contact-us|custom\.form\.\d+)')
                    ->middleware('throttle:20,1')
                    ->name('forms.embed-key.rotate');
                Route::get('/forms/{form}/embed-preview', [AdminFormEmbedPreviewController::class, 'show'])
                    ->where('form', '(?:tickets\.open-a-ticket|tickets\.embed\.\d+|recruitment\.form\.\d+|custom\.contact-us|custom\.form\.\d+)')
                    ->name('forms.embed-preview');
            });
            Route::middleware(['plugin.enabled:apes-cic,knowledge-base', 'can:apes-cic.knowledge-base.manage'])
                ->group(function (): void {
                    require base_path('plugins/knowledge-base/routes/admin.php');
                });
            Route::middleware(['plugin.enabled:apes-cic,live-chat', 'can:apes-cic.live-chat.manage'])
                ->group(function (): void {
                    require base_path('plugins/live-chat/routes/admin.php');
                });
            Route::get('/tickets/embed-forms', [AdminTicketEmbedFormController::class, 'index'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.index');
            Route::get('/tickets/embed-forms/create', [AdminTicketEmbedFormController::class, 'create'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.create');
            Route::post('/tickets/embed-forms', [AdminTicketEmbedFormController::class, 'store'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('tickets.embed-forms.store');
            Route::get('/tickets/embed-forms/{embedForm}/edit', [AdminTicketEmbedFormController::class, 'edit'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.edit');
            Route::put('/tickets/embed-forms/{embedForm}', [AdminTicketEmbedFormController::class, 'update'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.update');
            Route::post('/tickets/embed-forms/{embedForm}/toggle', [AdminTicketEmbedFormController::class, 'toggle'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.toggle');
            Route::post('/tickets/embed-forms/{embedForm}/rotate', [AdminTicketEmbedFormController::class, 'rotate'])
                ->middleware(['can:admin.settings.manage', 'throttle:20,1'])
                ->name('tickets.embed-forms.rotate');
            Route::delete('/tickets/embed-forms/{embedForm}', [AdminTicketEmbedFormController::class, 'destroy'])
                ->middleware('can:admin.settings.manage')
                ->name('tickets.embed-forms.destroy');
            Route::post('/emails/inbound/local/reply', [AdminLocalRepliesController::class, 'reply'])
                ->middleware(['can:admin.emails.manage', EnsureLocalReplyLoop::class])
                ->name('emails.inbound.local.reply');
            Route::post('/emails/inbound/local/fetch', [AdminLocalRepliesController::class, 'fetch'])
                ->middleware(['can:admin.emails.manage', EnsureLocalReplyLoop::class])
                ->name('emails.inbound.local.fetch');
            Route::get('/emails/inbound/{inboundEmail}', [AdminInboundEmailController::class, 'show'])
                ->middleware('can:admin.emails.view')
                ->whereNumber('inboundEmail')
                ->name('emails.inbound.show');
            Route::post('/emails/inbound/{inboundEmail}/retry', [AdminInboundEmailController::class, 'retry'])
                ->middleware('can:admin.emails.manage')
                ->whereNumber('inboundEmail')
                ->name('emails.inbound.retry');
            Route::post('/emails/inbound/{inboundEmail}/attach', [AdminInboundEmailController::class, 'attach'])
                ->middleware('can:admin.emails.manage')
                ->whereNumber('inboundEmail')
                ->name('emails.inbound.attach');
            Route::post('/emails/inbound/{inboundEmail}/discard', [AdminInboundEmailController::class, 'discard'])
                ->middleware('can:admin.emails.manage')
                ->whereNumber('inboundEmail')
                ->name('emails.inbound.discard');
            Route::get('/emails/{template}', [AdminEmailController::class, 'show'])
                ->middleware('can:admin.emails.view')
                ->where('template', '[a-z0-9_]+\.[a-z0-9_]+')
                ->name('emails.show');
            Route::get('/emails/{template}/preview', [AdminEmailController::class, 'preview'])
                ->middleware('can:admin.emails.view')
                ->where('template', '[a-z0-9_]+\.[a-z0-9_]+')
                ->name('emails.preview');
            Route::post('/emails/{template}/test', [AdminEmailController::class, 'sendTest'])
                ->middleware('can:admin.emails.manage')
                ->where('template', '[a-z0-9_]+\.[a-z0-9_]+')
                ->name('emails.test');
            Route::put('/emails/{template}/copy', [AdminEmailController::class, 'updateCopy'])
                ->middleware('can:admin.emails.manage')
                ->where('template', '[a-z0-9_]+\.[a-z0-9_]+')
                ->name('emails.copy.update');
            Route::delete('/emails/{template}/copy', [AdminEmailController::class, 'resetCopy'])
                ->middleware('can:admin.emails.manage')
                ->where('template', '[a-z0-9_]+\.[a-z0-9_]+')
                ->name('emails.copy.reset');
            Route::post('/users/{user}/resend-verification', [AdminEmailController::class, 'resendVerification'])
                ->middleware('can:admin.users.manage')
                ->name('users.resend-verification');

            Route::get('/catalogue', [AdminCatalogueController::class, 'show'])
                ->middleware('can:admin.modules.view')
                ->name('catalogue.show');

            Route::get('/plugins/{plugin}/forms', [AdminPluginController::class, 'forms'])
                ->middleware('can:forms.manage')
                ->where('plugin', '[a-z0-9-]+')
                ->name('plugins.forms.index');
            Route::get('/plugins/{plugin}', [AdminPluginController::class, 'show'])
                ->middleware('can:admin.modules.view')
                ->where('plugin', '[a-z0-9-]+')
                ->name('plugins.show');

            Route::get('/organisation-modules', [AdminOrganisationModuleController::class, 'index'])
                ->middleware('can:admin.modules.view')
                ->name('organisation-modules.index');
            Route::post('/organisation-modules/{slug}/transition', [AdminOrganisationModuleController::class, 'transition'])
                ->middleware('can:admin.modules.manage')
                ->name('organisation-modules.transition');
            Route::post('/organisation-modules/{slug}/uploads', [AdminOrganisationModuleController::class, 'uploads'])
                ->middleware('can:admin.modules.manage')
                ->name('organisation-modules.uploads');

            Route::get('/modules', [AdminModuleController::class, 'index'])
                ->middleware('can:admin.modules.view')
                ->name('modules.index');
            Route::get('/modules/{subCoreKey}/{moduleKey}/settings', [AdminModuleController::class, 'editSettings'])
                ->middleware('can:admin.modules.view')
                ->name('modules.settings.edit');
            Route::put('/modules/{subCoreKey}/{moduleKey}/settings', [AdminModuleController::class, 'updateSettings'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.settings.update');
            Route::post('/addons/{addon}/enable', [AdminAddonController::class, 'enable'])
                ->middleware('can:admin.addons.manage')
                ->name('addons.enable');
            Route::post('/addons/{addon}/disable', [AdminAddonController::class, 'disable'])
                ->middleware('can:admin.addons.manage')
                ->name('addons.disable');
            Route::get('/versions', AdminVersionController::class)
                ->middleware('can:admin.modules.view')
                ->name('versions.index');
            Route::get('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}', [AdminManagedListController::class, 'show'])
                ->middleware('can:admin.modules.view')
                ->name('modules.lists.show');
            Route::post('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}/items', [AdminManagedListController::class, 'store'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.lists.store');
            Route::put('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}/items/{itemKey}', [AdminManagedListController::class, 'update'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.lists.update');
            Route::post('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}/items/{itemKey}/move', [AdminManagedListController::class, 'move'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.lists.move');
            Route::post('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}/items/{itemKey}/restore', [AdminManagedListController::class, 'restore'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.lists.restore');
            Route::post('/modules/{subCoreKey}/{moduleKey}/lists/{listKey}/items/{itemKey}/remove', [AdminManagedListController::class, 'remove'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.lists.remove');
            Route::post('/modules/{subCoreKey}/{moduleKey}/transition', [AdminModuleController::class, 'transition'])
                ->middleware('can:admin.modules.manage')
                ->name('modules.transition');
        });
});
