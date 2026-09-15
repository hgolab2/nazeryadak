<?php

namespace App\Providers;

use App\Http\Middleware\CachePublicPage;
use App\Models\Advertisement;
use App\Models\Article1;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductReview;
use App\Models\SeoTerm;
use App\Models\Setting;
use App\Models\SpecialOfferFeature;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // تنظیم طول پیش‌فرض رشته برای سازگاری با MySQL
        // (رفع خطای Specified key was too long)
        Schema::defaultStringLength(191);

        /*
        | هر تغییری که روی صفحه‌های عمومی دیده می‌شود، کش HTML مهمان‌ها را
        | باطل می‌کند. فهرست عمدا کوتاه است: مدل‌هایی که در HTML صفحه‌ی
        | عمومی رندر می‌شوند. بازدید و سفارش اینجا نیستند چون از query
        | builder می‌نویسند و HTML صفحه را عوض نمی‌کنند.
        */
        foreach ([
            Product::class, ProductImage::class, ProductReview::class, Category::class,
            Article1::class, SeoTerm::class, Setting::class, Advertisement::class,
            SpecialOfferFeature::class,
        ] as $model) {
            $model::saved(fn () => CachePublicPage::flush());
            $model::deleted(fn () => CachePublicPage::flush());
        }
    }
}
