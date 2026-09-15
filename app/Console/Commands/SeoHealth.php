<?php

namespace App\Console\Commands;

use App\Support\ProductDescription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * گزارش وضعیت سئوی فنی روی همین سرور — چه چیزی اجرا شده و چه چیزی مانده.
 *
 * چرا لازم شد: کد و دیتابیس لوکال جلوتر از سرور است. دستور اصلاح حروف
 * عربی عنوان‌ها نوشته و لوکال اجرا شده بود ولی روی سرور هیچ‌وقت اجرا نشد و
 * ۴۴۰۰ صفحه‌ی محصول ماه‌ها با «فيلتر» و «باتري» عربی در گوگل ماندند؛ هیچ‌جا
 * چیزی این را نشان نمی‌داد. این دستور همان چک‌لیست است، به‌جای حافظه.
 *
 *   php artisan seo:health          → بررسی دیتابیس، تنظیمات و cron
 *   php artisan seo:health --live   → به‌علاوه چند درخواست HTTP به دامنه‌ی
 *                                     واقعی (ریدایرکت‌ها و کش صفحه)
 *
 * خروجی ۰ اگر همه چیز سبز باشد، ۱ اگر حداقل یک مورد قرمز باشد؛ برای cron یا
 * اسکریپت دیپلوی قابل استفاده است.
 */
class SeoHealth extends Command
{
    protected $signature = 'seo:health {--live : بررسی HTTP روی دامنه‌ی واقعی}';

    protected $description = 'چک‌لیست سئوی فنی: چه چیزی روی این سرور اجرا شده و چه چیزی مانده';

    private bool $failed = false;

    public function handle(): int
    {
        $this->section('دیتابیس');
        $this->checkSchema();
        $this->checkProducts();

        $this->section('تنظیمات و محیط');
        $this->checkEnvironment();

        $this->section('زمان‌بند (cron)');
        $this->checkScheduler();

        if ($this->option('live')) {
            $this->section('دامنه‌ی واقعی');
            $this->checkLive();
        }

        $this->newLine();
        $this->line($this->failed
            ? '<fg=red>حداقل یک مورد نیاز به اقدام دارد؛ دستور کنار هر مورد قرمز آمده است.</>'
            : '<fg=green>همه چیز سبز است.</>');

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function checkSchema(): void
    {
        $columns = [
            ['products', 'description_source', 'ALTER TABLE products ADD description_source TEXT NULL AFTER description;'],
            ['products', 'isaco_code', 'database/sql — مهاجرت 2026_08_12_000300'],
            ['products', 'seo_title', 'database/sql — مهاجرت 2026_08_12'],
            ['products', 'views_count', 'database/sql/2026-09-05-product-views.sql'],
        ];
        foreach ($columns as [$table, $column, $fix]) {
            $this->report(
                Schema::hasColumn($table, $column),
                "ستون {$table}.{$column}",
                'وجود دارد',
                "وجود ندارد → {$fix}"
            );
        }

        $tables = [
            'product_views'  => 'database/sql/2026-09-05-product-views.sql',
            'search_terms'   => 'مهاجرت 2026_09_09',
            'seo_keywords'   => 'database/sql/2026_09_12_seo_keywords.sql',
            'gsc_queries'    => 'database/sql/2026_09_12_seo_keywords.sql',
            'errorlog'       => 'مهاجرت 2026_09_07',
        ];
        foreach ($tables as $table => $fix) {
            $this->report(Schema::hasTable($table), "جدول {$table}", 'وجود دارد', "وجود ندارد → {$fix}");
        }
    }

    private function checkProducts(): void
    {
        $total = (int) DB::table('products')->count();
        $this->line("  محصولات: {$total}");

        // حروف عربی در عنوان — کاربر با «ی» و «ک» فارسی جستجو می‌کند.
        $arabic = (int) DB::table('products')->whereRaw("title REGEXP 'ي|ك|ة'")->count();
        $this->report($arabic === 0, 'عنوان با حروف عربی (ي ك ة)', 'هیچ', "{$arabic} محصول → php artisan products:normalize-titles && php artisan pages:flush");

        $empty = (int) DB::table('products')->whereRaw('description IS NULL OR LENGTH(description) < 200')->count();
        $this->report($empty === 0, 'محصول بدون توضیحات (محتوای نازک)', 'هیچ', "{$empty} محصول → php artisan products:describe && php artisan pages:flush");

        /*
        | متنی که products:describe یا products:seo-describe ساخته باشد، امضای
        | ProductDescription را دارد. متن بلندِ بدون امضا همان چیزی است که
        | products:sync-isaco-content از isaco.ir آورده و هنوز بازنویسی نشده —
        | برای گوگل محتوای تکراری.
        */
        $copied = (int) DB::table('products')
            ->whereRaw('LENGTH(description) >= 200')
            ->where('description', 'not like', '%' . ProductDescription::SIGNATURE . '%')
            ->count();
        $this->report($copied === 0, 'توضیحات کپی از ایساکو (بازنویسی‌نشده)', 'هیچ', "{$copied} محصول → php artisan products:seo-describe && php artisan pages:flush");

        $noSeoDesc = (int) DB::table('products')->whereRaw("seo_description IS NULL OR seo_description = ''")->count();
        $this->report($noSeoDesc === 0, 'محصول بدون متا دیسکریپشن', 'هیچ', "{$noSeoDesc} محصول → php artisan products:describe --only=seo");

        $noImage = (int) DB::table('products')
            ->where('is_active', 1)
            ->whereRaw("(file_path IS NULL OR file_path = '')")
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('product_images')->whereColumn('product_images.product_id', 'products.id'))
            ->count();
        $this->report($noImage === 0, 'محصول فعال بدون تصویر', 'هیچ', "{$noImage} محصول → php artisan products:fetch-images (تصویر در نتیجه‌ی گوگل و LCP)", warn: true);
    }

    private function checkEnvironment(): void
    {
        $isLocal = app()->environment('local');

        $this->report(! config('app.debug') || $isLocal, 'APP_DEBUG', config('app.debug') ? 'روشن (لوکال)' : 'خاموش', 'روشن → در .env مقدار APP_DEBUG=false (خطاها با جزئیات به گوگل و کاربر نشان داده می‌شود)');
        $this->report(app()->configurationIsCached() || $isLocal, 'کش تنظیمات', 'فعال', 'غیرفعال → php artisan config:cache');
        $this->report(app()->routesAreCached() || $isLocal, 'کش مسیرها', 'فعال', 'غیرفعال → php artisan route:cache');
        // در CLI فقط تنظیم php.ini قابل خواندن است، نه وضعیت واقعی وب‌سرور
        $this->report((string) ini_get('opcache.enable') === '1', 'OPcache (php.ini)', 'فعال', 'غیرفعال → در php.ini مقدار opcache.enable=1 (هر درخواست کل لاراول را دوباره کامپایل می‌کند)', warn: true);

        $this->report((bool) config('seo.canonical.force_https') || $isLocal, 'SEO_FORCE_HTTPS', 'فعال', 'غیرفعال → در .env مقدار SEO_FORCE_HTTPS=true سپس config:cache');
        $this->report(config('seo.canonical.force_host') !== '' || $isLocal, 'SEO_FORCE_HOST', config('seo.canonical.force_host') ?: '(لوکال)', 'خالی → در .env مقدار SEO_FORCE_HOST=nazeryadak.ir سپس config:cache');
        $this->report((bool) config('seo.page_cache.enabled'), 'کش صفحه‌های عمومی', 'فعال، TTL ' . config('seo.page_cache.ttl') . ' ثانیه', 'غیرفعال → SEO_PAGE_CACHE=true');

        $verification = (array) config('seo.verification', []);
        $this->report(! empty($verification['google']) || ! empty(seo_config('verification.google')), 'کد تأیید سرچ کنسول', 'تنظیم شده', 'خالی → پنل سئو → تنظیمات → verification.google (یا تأیید از طریق DNS)', warn: true);

        $ga = (string) config('seo.analytics.ga4', '');
        $this->report($ga !== '', 'Google Analytics', $ga, 'خالی', warn: true);
    }

    private function checkScheduler(): void
    {
        $last = Cache::get('schedule:last-run');
        if (! $last) {
            $this->report(false, 'cron دقیقه‌ای schedule:run', '', 'هرگز اجرا نشده → crontab -e:  * * * * * cd ' . base_path() . ' && php artisan schedule:run >> /dev/null 2>&1');
            return;
        }

        $age = now()->diffInMinutes($last);
        $this->report($age <= 5, 'cron دقیقه‌ای schedule:run', "آخرین اجرا {$last}", "آخرین اجرا {$age} دقیقه پیش ({$last}) → cron متوقف شده");

        if (Schema::hasTable('gsc_queries')) {
            $synced = DB::table('gsc_queries')->max('synced_at');
            $this->report($synced !== null, 'داده‌ی سرچ کنسول', "آخرین همگام‌سازی {$synced}", 'خالی → CSV سرچ کنسول را در /admin/seo/gsc آپلود کنید یا SEO_GSC_CREDENTIALS را تنظیم کنید', warn: true);
        }
    }

    private function checkLive(): void
    {
        $host = 'nazeryadak.ir';
        $base = 'https://' . $host;

        // PHP ویندوزی لوکال فایل CA ندارد؛ روی سرور لینوکسی گواهی بررسی می‌شود.
        Http::macro('probe', fn () => Http::withOptions(['verify' => ! app()->environment('local')]));

        $probes = [
            ["http://{$host}/",     301, "https://{$host}/",     'ریدایرکت http → https'],
            ["https://www.{$host}/", 301, "https://{$host}/",    'ریدایرکت www → بدون www'],
            ["http://www.{$host}/",  301, null,                  'ریدایرکت http+www'],
        ];

        foreach ($probes as [$url, $expectedStatus, $expectedLocation, $label]) {
            try {
                $response = Http::probe()->withoutRedirecting()->timeout(20)->get($url);
                $status = $response->status();
                $location = (string) $response->header('Location');
                $ok = $status === $expectedStatus && ($expectedLocation === null || rtrim($location, '/') === rtrim($expectedLocation, '/'));
                $this->report($ok, $label, "{$status} → {$location}", "{$status} → " . ($location ?: '(بدون Location)') . ' — public/.htaccess روی سرور به‌روز نیست');
            } catch (\Throwable $e) {
                $this->report(false, $label, '', 'خطا: ' . $e->getMessage());
            }
        }

        try {
            $first = Http::probe()->timeout(30)->get($base . '/');
            $second = Http::probe()->timeout(30)->get($base . '/');
            $hit = $second->header('X-Page-Cache');
            $this->report($hit === 'HIT', 'کش صفحه‌ی اصلی', 'HIT', 'هدر X-Page-Cache: ' . ($hit ?: 'نیست') . ' — کد جدید دیپلوی نشده یا storage/framework/cache قابل نوشتن نیست');
            $this->report((bool) $first->header('Strict-Transport-Security'), 'HSTS', $first->header('Strict-Transport-Security'), 'هدر نیست — public/.htaccess روی سرور به‌روز نیست', warn: true);
            $ms = (int) round($second->transferStats?->getTransferTime() * 1000);
            $this->report($ms < 800, 'زمان پاسخ صفحه‌ی اصلی (کش‌شده)', "{$ms}ms", "{$ms}ms — با کش باید زیر ۸۰۰ms باشد (شبکه + سرور)", warn: true);

            $html = (string) $first->body();
            $this->report(preg_match('/[يك]/u', $html) === 0, 'حروف عربی در HTML صفحه‌ی اصلی', 'هیچ', 'هست → products:normalize-titles روی سرور اجرا نشده');
        } catch (\Throwable $e) {
            $this->report(false, 'درخواست به دامنه', '', 'خطا: ' . $e->getMessage());
        }

        try {
            $robots = Http::probe()->timeout(20)->get($base . '/robots.txt');
            $this->report($robots->ok() && str_contains($robots->body(), 'Sitemap:'), 'robots.txt با Sitemap', 'سالم', 'Sitemap: در robots.txt نیست');
            $sitemap = Http::probe()->timeout(20)->get($base . '/sitemap.xml');
            $this->report($sitemap->ok() && str_contains($sitemap->body(), '<sitemapindex'), 'sitemap.xml', 'سالم', 'کد ' . $sitemap->status());
        } catch (\Throwable $e) {
            $this->report(false, 'robots/sitemap', '', 'خطا: ' . $e->getMessage());
        }
    }

    private function section(string $title): void
    {
        $this->newLine();
        $this->line("<options=bold>── {$title}</>");
    }

    private function report(bool $ok, string $label, string $okText, string $failText, bool $warn = false): void
    {
        if ($ok) {
            $this->line("  <fg=green>✓</> {$label}: {$okText}");
            return;
        }

        if ($warn) {
            $this->line("  <fg=yellow>!</> {$label}: {$failText}");
            return;
        }

        $this->failed = true;
        $this->line("  <fg=red>✗</> {$label}: {$failText}");
    }
}
