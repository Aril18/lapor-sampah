<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkspaceLanguagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_languages_save_and_translate_profile_reports_and_validation(): void
    {
        $user = User::factory()->create();
        $report = $this->report($user, 'Sampah di Banjar Abian');
        $labels = [
            'id' => ['Pengaturan akun', 'Laporan saya', 'Password saat ini belum sesuai.'],
            'en' => ['Account settings', 'My reports', 'The password is incorrect.'],
            'ms' => ['Tetapan akaun', 'Laporan saya', 'Kata laluan semasa tidak sepadan.'],
            'ja' => ['アカウント設定', '自分の報告', '現在のパスワードが違います。'],
            'zh' => ['账户设置', '我的报告', '当前密码不正确。'],
        ];

        $this->actingAs($user);
        foreach ($labels as $locale => [$settings, $reports, $passwordError]) {
            $this->patch('/pengaturan/bahasa', ['locale' => $locale])->assertSessionHasNoErrors()->assertRedirect('/pengaturan');
            $this->assertSame($locale, $user->fresh()->preferred_locale);
            $this->get('/pengaturan')->assertOk()->assertSee('<html lang="'.$locale.'">', false)->assertInertia(fn (Assert $page) => $page->component('Settings/Edit')->where('translations.Pengaturan akun', $settings));
            $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('locale', $locale)->where('translations.Laporan saya', $reports)
                ->where('reports.data.0.title', $report->judul));
            $this->from('/pengaturan')->patch('/pengaturan/profil', [
                'name' => $user->name, 'email' => 'changed@example.test', 'current_password' => 'wrong-password',
            ])->assertSessionHasErrorsIn('profile', ['current_password' => $passwordError]);
            $this->get('/laporan/'.$report->id)->assertOk()->assertSee($report->lokasi);
            $this->assertSame('Baru', $report->fresh()->status);
        }
    }

    public function test_language_catalogues_cover_the_same_messages_and_preserve_placeholders(): void
    {
        $base = json_decode(file_get_contents(lang_path('id.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach (array_keys(config('locales.supported')) as $locale) {
            $messages = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $this->assertEqualsCanonicalizing(array_keys($base), array_keys($messages));
            foreach ($base as $key => $value) {
                preg_match_all('/:[a-zA-Z_]+/', $key, $original);
                preg_match_all('/:[a-zA-Z_]+/', $messages[$key], $translated);
                $this->assertEqualsCanonicalizing($original[0], $translated[0], $locale.': '.$key);
                $this->assertNotSame('', $messages[$key]);
            }
        }
    }

    public function test_admin_has_distinct_workspace_and_prioritized_queue_across_pages(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'preferred_locale' => 'en']);
        $user = User::factory()->create();
        $oldestNew = $this->report($user, 'First new report');
        $ongoing = $this->report($user, 'Ongoing report', 'Ditangani');
        $this->report($user, 'Completed report', 'Selesai');
        $newestNew = $this->report($user, 'Second new report');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')->where('auth.isAdmin', true)->where('locale', 'en')
            ->where('queue.0.id', $oldestNew->id)->where('queue.1.id', $newestNew->id)->where('queue.2.id', $ongoing->id)
            ->where('counts', ['Baru' => 2, 'Ditangani' => 1, 'Selesai' => 1])->where('userCount', 1));
        $this->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Reports/Index')->where('auth.isAdmin', true)->where('translations.Navigasi admin', 'Admin navigation'));
        $this->get('/laporan/'.$oldestNew->id)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Reports/Show')->where('auth.isAdmin', true));
        $this->get('/pengaturan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.isAdmin', true));
        $this->get('/')->assertOk()->assertDontSee('data-admin-workspace', false);
        $this->actingAs($user)->get('/laporan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.isAdmin', false));
        $this->get('/pengaturan')->assertOk()->assertDontSee('data-admin-workspace', false);
        $this->get('/admin')->assertForbidden();
    }

    public function test_empty_dashboard_and_unsupported_locale_are_safe(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'preferred_locale' => 'xx']);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')->has('queue', 0)->where('counts', ['Baru' => 0, 'Ditangani' => 0, 'Selesai' => 0])
            ->where('locale', 'id'));
        $this->from('/pengaturan')->patch('/pengaturan/bahasa', ['locale' => '../ja'])->assertSessionHasErrorsIn('preferences', 'locale');
        $this->assertSame('xx', $admin->fresh()->preferred_locale);
    }

    private function report(User $user, string $title, string $status = 'Baru'): Laporan
    {
        $report = new Laporan;
        $report->user_id = $user->id;
        $report->judul = $title;
        $report->lokasi = 'Banjar Abian';
        $report->deskripsi = 'Botol plastik menumpuk.';
        $report->status = $status;
        $report->save();

        return $report;
    }
}
