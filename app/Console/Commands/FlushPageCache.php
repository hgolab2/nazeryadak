<?php

namespace App\Console\Commands;

use App\Http\Middleware\CachePublicPage;
use Illuminate\Console\Command;

/**
 * باطل‌کردن دستی کش HTML صفحه‌های عمومی.
 *
 * بعد از دیپلوی قالب یا اجرای دستورهایی که با query builder محصولات را
 * انبوه تغییر می‌دهند (normalize-titles، seo-describe، همگام‌سازی قیمت)
 * اجرا شود؛ وگرنه مهمان‌ها تا پایان TTL نسخه‌ی قبلی را می‌بینند.
 */
class FlushPageCache extends Command
{
    protected $signature = 'pages:flush';

    protected $description = 'باطل‌کردن کش HTML صفحه‌های عمومی (CachePublicPage)';

    public function handle(): int
    {
        CachePublicPage::flush();
        $this->info('کش صفحه‌های عمومی باطل شد.');

        return self::SUCCESS;
    }
}
