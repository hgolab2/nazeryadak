<?php

namespace App\Http\Middleware;

use App\Models\Product;
use App\Models\ProductView;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * کش کامل HTML صفحه‌های عمومی برای بازدیدکننده‌ی واردنشده.
 *
 * اندازه‌گیری روی سرور: زمان پاسخ صفحه‌ی اصلی حدود ۱٫۱ ثانیه، دسته حدود
 * ۱ ثانیه و محصول حدود ۰٫۶ ثانیه بود (بدون احتساب شبکه). گوگل‌بات با این
 * سرعت روزانه تعداد کمی از ۴۴۰۰ صفحه‌ی محصول را می‌خزد و Core Web Vitals
 * هم ضعیف می‌ماند. با کش، همان صفحه در حد چند میلی‌ثانیه برمی‌گردد.
 *
 * چه چیزی کش می‌شود: فقط GET، فقط مسیرهای فهرست‌شده در ALLOWED_PATHS،
 * فقط با پارامترهای صفحه‌بندی/خودرو، فقط وقتی هیچ کاربری (مشتری یا مدیر)
 * وارد نشده و پیام فلشی در سشن نیست. بقیه‌ی درخواست‌ها دست‌نخورده رد
 * می‌شوند.
 *
 * چرا کش برای مهمان بی‌خطر است: شمارنده و محتوای سبد خرید با جاوااسکریپت
 * پر می‌شود (HTML همیشه «۰» است)، نام کاربر فقط برای واردشده‌ها رندر
 * می‌شود، و تنها چیز وابسته به سشن — توکن CSRF — هنگام تحویل با توکن سشنِ
 * همین درخواست جایگزین می‌شود.
 *
 * تازگی: ذخیره‌ی هر محصول/دسته/مقاله/نظر/تنظیم، نسخه‌ی کش را بالا می‌برد
 * (bump) و همه‌ی صفحه‌ها یک‌جا باطل می‌شوند؛ به‌روزرسانی‌های انبوهی که از
 * رویداد مدل رد نمی‌شوند (query builder) با TTL پوشش داده می‌شوند.
 */
class CachePublicPage
{
    /** مسیرهایی که ارزش و امکان کش دارند (بدون اسلش ابتدایی). */
    private const ALLOWED_PATHS = '#^(
        |shop
        |shop/[^/]+
        |car/[^/]+(/[^/]+)?
        |part/[^/]+(/[^/]+)?
        |product/\d+/[^/]+
        |blog
        |blog/[^/]+(/[^/]+)?
        |article/lists/\d+
        |about-us|contact-us|faq|terms|privacy|shipping|return-policy
    )$#xu';

    private const VERSION_KEY = 'page-cache:version';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cacheable($request)) {
            return $next($request);
        }

        $store = self::store();
        $key = $this->key($request, $store);
        $hit = $store->get($key);

        if (is_array($hit) && isset($hit['html'], $hit['token'])) {
            // ثبت بازدید محصول در کنترلر انجام می‌شود که با کش اجرا نمی‌شود؛
            // اینجا جبران می‌کنیم تا آمار «پربازدیدها» با کش صفر نشود.
            $this->recordProductView($request);

            $html = str_replace($hit['token'], csrf_token(), $hit['html']);

            return response($html, 200, [
                'Content-Type' => $hit['content_type'] ?? 'text/html; charset=UTF-8',
                'X-Page-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($this->storable($response)) {
            $store->put($key, [
                'html'         => $response->getContent(),
                'token'        => csrf_token(),
                'content_type' => $response->headers->get('Content-Type'),
            ], (int) config('seo.page_cache.ttl', 900));

            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    /**
     * باطل‌کردن همه‌ی صفحه‌های کش‌شده.
     *
     * به‌جای پاک‌کردن تک‌تک کلیدها (که روی درایور فایل ممکن نیست)، شماره‌ی
     * نسخه بالا می‌رود و کلیدهای قدیمی دیگر خوانده نمی‌شوند؛ خودشان با TTL
     * از بین می‌روند.
     */
    public static function flush(): void
    {
        try {
            self::store()->forever(self::VERSION_KEY, (string) microtime(true));
        } catch (\Throwable) {
            // کش نباید هیچ‌وقت ذخیره‌ی محصول را بشکند
        }
    }

    public static function store(): Repository
    {
        return Cache::store((string) config('seo.page_cache.store', 'file'));
    }

    private function cacheable(Request $request): bool
    {
        if (! config('seo.page_cache.enabled', true)) {
            return false;
        }

        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        if (! preg_match(self::ALLOWED_PATHS, trim($request->path(), '/'))) {
            return false;
        }

        // فقط پارامترهایی که canonical هم قبولشان دارد؛ جستجو و فیلترها
        // کش نمی‌شوند (ضمنا ثبت عبارت جستجو باید در کنترلر انجام شود).
        $allowedQuery = (array) config('seo.canonical_query_whitelist', ['page', 'car_model']);
        if (array_diff(array_keys($request->query()), $allowedQuery)) {
            return false;
        }

        if (Auth::guard('customer')->check() || Auth::check()) {
            return false;
        }

        if ($request->hasSession()) {
            $session = $request->session();
            foreach (['impersonator_id', 'success', 'error', 'errors', 'status'] as $flag) {
                if ($session->has($flag)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function storable(Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $type = (string) $response->headers->get('Content-Type', '');
        if ($type !== '' && ! str_contains($type, 'text/html')) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content) && $content !== '';
    }

    private function key(Request $request, Repository $store): string
    {
        $query = $request->query();
        ksort($query);

        $version = (string) $store->get(self::VERSION_KEY, '0');

        return 'page-cache:' . $version . ':' . sha1(
            $request->getHost() . '/' . trim($request->path(), '/') . '?' . http_build_query($query)
        );
    }

    private function recordProductView(Request $request): void
    {
        if (! preg_match('#^product/(\d+)/#', trim($request->path(), '/'), $m)) {
            return;
        }

        try {
            $product = Product::query()->select(['id'])->where('is_active', 1)->find((int) $m[1]);
            if ($product) {
                ProductView::record($product, $request);
            }
        } catch (\Throwable) {
            // آمار بازدید نباید تحویل صفحه را بشکند
        }
    }
}
