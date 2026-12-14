<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'react';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => $request->user() ? [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'isAdmin' => $request->user()->is_admin,
                'isStaff' => $request->user()->isStaff(),
                'avatarUrl' => $request->user()->avatarUrl(),
                'profileVersion' => $request->user()->profileVersion(),
            ] : null,
            'unreadNoticeCount' => fn () => $request->user() ? \App\Models\AccountNotice::query()->where('user_id', $request->user()->id)->whereNull('read_at')->count() : 0,
            'csrfToken' => fn () => $request->user() ? csrf_token() : null,
            'flash' => ['success' => fn () => $request->session()->get('success')],
            'locale' => app()->getLocale(),
            'translations' => fn () => json_decode(
                file_get_contents(lang_path(app()->getLocale().'.json')),
                true,
                flags: JSON_THROW_ON_ERROR,
            ),
            'urls' => [
                'home' => route('beranda'),
                'login' => route('login'),
                'register' => route('register'),
                'loginStore' => route('login.store'),
                'registerStore' => route('register.store'),
                'banjarImage' => asset('images/banjar.jpg'),
                'reports' => route('laporan.index'),
                'createReport' => route('laporan.create'),
                'settings' => route('settings.edit'),
                'saveProfile' => route('settings.profile'),
                'saveLanguage' => route('settings.language'),
                'admin' => route('admin.dashboard'),
                'notices' => route('notices.index'),
                'readAllNotices' => route('notices.read-all'),
                'tariffs' => route('tariffs.edit'),
                'staff' => route('staff.index'),
                'workerTasks' => route('worker.index'),
                'pickups' => route('pickups.index'),
                'createPickup' => route('pickups.create'),
                'billing' => route('billing.index'),
                'createInvoice' => route('billing.create'),
                'storeInvoice' => route('billing.store'),
                'logout' => route('logout'),
            ],
        ];
    }
}
