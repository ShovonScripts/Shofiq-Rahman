<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class]);
    }

    /**
     * Show settings edit form
     */
    public function edit()
    {
        $social = Setting::getJson('social_links', [
            'facebook' => null,
            'twitter' => null,
            'youtube' => null,
        ]);

        $fbCard = array_merge([
            'enabled' => true,
            'eyebrow' => 'Follow me on Facebook',
            'description' => 'নতুন বই, লেখালেখি, বইমেলার খবর এবং আমার সাথে সরাসরি যুক্ত থাকতে ফেসবুকে ফলো করুন।',
            'handle' => '@shofiq.rahman.14',
            'button_text' => 'ফেসবুকে ফলো করুন',
        ], Setting::getJson('facebook_card', []));

        return Inertia::render('Dashboard/Settings/Edit', [
            'form' => [
                'site_name' => Setting::get('site_name', config('app.name')),
                'tagline' => Setting::get('tagline', ''),
                'rss_title' => Setting::get('rss_title', 'Site RSS'),
                'comment_policy' => Setting::get('comment_policy', ''),
                'mail_from_name' => Setting::get('mail_from_name', config('mail.from.name')),
                'mail_from_address' => Setting::get('mail_from_address', config('mail.from.address')),
                'social_links' => $social,
                'facebook_card' => $fbCard,
                // previews (use asset() so they work in any env)
                'site_logo_url' => ($url = Setting::get('site_logo_url')) ? (str_starts_with($url, 'http') ? $url : asset($url)) : null,
                'site_favicon_url' => ($url = Setting::get('site_favicon_url')) ? (str_starts_with($url, 'http') ? $url : asset($url)) : null,
            ],
        ]);
    }

    /**
     * Update settings (text + social + files)
     */
    public function update(Request $request)
    {
        // --- Normalize social URLs so users can type without scheme (e.g., facebook.com/you) ---
        $links = (array) $request->input('social_links', []);
        $normalize = function ($url) {
            $u = trim((string) $url);
            if ($u === '') {
                return null;
            }
            // allow "@handle" for YouTube new handles? keep as plain url requirement, but normalize scheme
            if (! preg_match('~^https?://~i', $u)) {
                $u = 'https://'.$u;
            }

            return $u;
        };
        $request->merge([
            'social_links' => [
                'facebook' => $normalize(data_get($links, 'facebook')),
                'twitter' => $normalize(data_get($links, 'twitter')),
                'youtube' => $normalize(data_get($links, 'youtube')),
            ],
        ]);
        // ---------------------------------------------------------------------------------------

        $data = $request->validate([
            'site_name' => 'required|string|max:120',
            'tagline' => 'nullable|string|max:200',
            'rss_title' => 'required|string|max:160',
            'comment_policy' => 'nullable|string|max:5000',
            'mail_from_name' => 'required|string|max:120',
            'mail_from_address' => 'required|email|max:190',

            'social_links.facebook' => 'nullable|url',
            'social_links.twitter' => 'nullable|url',
            'social_links.youtube' => 'nullable|url',

            'facebook_card.enabled' => 'nullable|boolean',
            'facebook_card.eyebrow' => 'nullable|string|max:80',
            'facebook_card.description' => 'nullable|string|max:300',
            'facebook_card.handle' => 'nullable|string|max:80',
            'facebook_card.button_text' => 'nullable|string|max:60',

            // Files
            'logo' => 'nullable|file|mimetypes:image/png,image/jpeg,image/webp|mimes:png,jpg,jpeg,webp|max:2048',
            'favicon' => 'nullable|file|mimetypes:image/png,image/jpeg,image/webp,image/x-icon|mimes:png,jpg,jpeg,webp,ico|max:1024',
        ]);

        // === Text settings ===
        Setting::set('site_name', $data['site_name']);
        Setting::set('tagline', $data['tagline'] ?? '');
        Setting::set('rss_title', $data['rss_title']);
        Setting::set('comment_policy', $data['comment_policy'] ?? '');
        Setting::set('mail_from_name', $data['mail_from_name']);
        Setting::set('mail_from_address', $data['mail_from_address']);

        // Save social as JSON with all 3 keys always present
        $socialJson = [
            'facebook' => data_get($data, 'social_links.facebook'),
            'twitter' => data_get($data, 'social_links.twitter'),
            'youtube' => data_get($data, 'social_links.youtube'),
        ];
        Setting::setJson('social_links', $socialJson);

        // Save Facebook Follow Card settings
        Setting::setJson('facebook_card', [
            'enabled' => (bool) data_get($data, 'facebook_card.enabled', false),
            'eyebrow' => trim((string) data_get($data, 'facebook_card.eyebrow', 'Follow me on Facebook')) ?: 'Follow me on Facebook',
            'description' => trim((string) data_get($data, 'facebook_card.description', '')),
            'handle' => trim((string) data_get($data, 'facebook_card.handle', '')),
            'button_text' => trim((string) data_get($data, 'facebook_card.button_text', 'ফেসবুকে ফলো করুন')) ?: 'ফেসবুকে ফলো করুন',
        ]);

        // === File uploads (storage/app/public/brand) ===
        if ($request->hasFile('logo')) {
            $oldLogo = Setting::get('site_logo_url');
            $file = $request->file('logo');
            $ext = $file->extension() ?: $file->getClientOriginalExtension();
            $name = 'logo_'.time().'.'.$ext;

            $dest = storage_path('app/public/brand');
            if (! is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $name);
            Setting::set('site_logo_url', 'storage/brand/'.$name);
            if ($oldLogo && str_starts_with($oldLogo, 'storage/brand/')) {
                @unlink(storage_path('app/public/'.substr($oldLogo, strlen('storage/'))));
            }
            Log::info('Site logo uploaded', ['path' => 'storage/brand/'.$name]);
        }

        if ($request->hasFile('favicon')) {
            $oldFavicon = Setting::get('site_favicon_url');
            $file = $request->file('favicon');
            $ext = $file->extension() ?: $file->getClientOriginalExtension();
            $name = 'favicon_'.time().'.'.$ext;

            $dest = storage_path('app/public/brand');
            if (! is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $name);
            Setting::set('site_favicon_url', 'storage/brand/'.$name);
            if ($oldFavicon && str_starts_with($oldFavicon, 'storage/brand/')) {
                @unlink(storage_path('app/public/'.substr($oldFavicon, strlen('storage/'))));
            }
            Log::info('Site favicon uploaded', ['path' => 'storage/brand/'.$name]);
        }

        return back()->with('success', 'Settings saved successfully.');
    }

    /**
     * Send a test email using current settings
     */
    public function sendTestEmail(Request $request)
    {
        $data = $request->validate(['to' => 'required|email']);

        $fromName = Setting::get('mail_from_name', config('mail.from.name'));
        $fromEmail = Setting::get('mail_from_address', config('mail.from.address'));

        // runtime override for this request only
        config([
            'mail.from.address' => $fromEmail,
            'mail.from.name' => $fromName,
        ]);

        try {
            Mail::raw('Test email from your site settings. All good!', function ($m) use ($data, $fromName, $fromEmail) {
                $m->to($data['to'])
                    ->subject('Test email ✅')
                    ->from($fromEmail, $fromName);
            });

            return back()->with('success', 'Test email sent to '.$data['to']);
        } catch (\Throwable $e) {
            Log::error('Test mail failed: '.$e->getMessage());

            return back()->with('error', 'Test email failed: '.$e->getMessage());
        }
    }
}
