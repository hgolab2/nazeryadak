<?php

namespace Database\Seeders;

use App\Models\Article1;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * انتشار مقاله‌های آموزشی از فایل‌های database/seeders/content/blog-*.php.
 *
 * چرا seeder و نه پنل: مقاله‌ها از روی داده‌ی سرچ کنسول نوشته می‌شوند و باید
 * هم لوکال و هم سرور یکسان باشند؛ سرور ترمینال ندارد و ورود به پنل از
 * اسکریپت ممکن نیست. اجرا روی هر دو محیط بی‌خطر است:
 *
 *     php artisan db:seed --class=BlogArticlesSeeder
 *
 * مقاله‌ای که با همین «titr» از قبل هست، فقط متن و فیلدهای سئویش به‌روز
 * می‌شود (مقاله‌ی جدید ساخته نمی‌شود، آدرس عوض نمی‌شود). کاور از تصویر
 * موضوعی خودکار (article_cover) می‌آید؛ اگر content:images در دسترس بود،
 * بعدش اجرا شود تا کاور واقعی بگیرند.
 */
class BlogArticlesSeeder extends Seeder
{
    /** همان دسته‌ای که ArticleAdminController برای مقاله‌های وبلاگ می‌گذارد. */
    private const BLOG_CATEGORY_ID = 17;

    public function run(): void
    {
        $adminId = (int) (DB::table('users')->orderBy('user_id')->value('user_id') ?? 1);
        $created = $updated = 0;

        foreach (glob(__DIR__ . '/content/blog-*.php') as $file) {
            foreach (require $file as $item) {
                $data = [
                    'sutitr'          => $item['sutitr'],
                    'rutitr'          => 'راهنمای ناظر یدک',
                    'text'            => trim($item['text']),
                    'keywords'        => $item['keywords'],
                    'seo_title'       => $item['seo_title'],
                    'seo_description' => $item['seo_description'],
                    'focus_keyword'   => $item['focus_keyword'],
                    'canonical_url'   => '',
                    'robots_index'    => 1,
                    'robots_follow'   => 1,
                    'source'          => 'ناظر یدک',
                    'urlsource'       => 'https://nazeryadak.ir',
                    // str_word_count فارسی را نمی‌شمارد؛ شمارش با فاصله
                    'countword'       => count(preg_split('/\s+/u', trim(strip_tags($item['text'])), -1, PREG_SPLIT_NO_EMPTY)),
                    'updateid'        => $adminId,
                    'updatetime'      => now(),
                ];

                $article = Article1::where('titr', $item['titr'])->where('deleted', 0)->first();

                if ($article) {
                    $article->update($data);
                    $updated++;
                } else {
                    $article = Article1::create($data + [
                        'titr'           => $item['titr'],
                        'createid'       => $adminId,
                        'createdate'     => now(),
                        'showdate'       => now(),
                        'showDateServer' => 0,
                        'hidden'         => '0',   // enum('0','1')
                        'deleted'        => 0,
                        'selective'      => '0',
                        'slider'         => '0',
                        'mainid'         => 0,
                        'image'          => null,
                        'imageId'        => null,
                        'elasticId'      => '',
                        'isElastic'      => 0,
                        'withoutCategiry' => 0,
                    ]);
                    $created++;
                }

                DB::table('articleincategory')->updateOrInsert(
                    ['articleid' => $article->articleid, 'siteid' => 1, 'type' => 'cat'],
                    ['categoryid' => self::BLOG_CATEGORY_ID]
                );

                $this->command?->line("  {$article->articleid}  {$item['titr']}");
            }
        }

        $this->command?->info("مقاله‌ها: {$created} جدید، {$updated} به‌روزرسانی.");
    }
}
