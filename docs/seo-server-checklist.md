# چک‌لیست سئوی فنی روی سرور

وضعیت ۱۵ سپتامبر ۲۰۲۶ (۲۴ شهریور ۱۴۰۵): بندهای ۱ تا ۵ همان روز روی سرور
اجرا شد و `seo:health --live` همه‌چیز را سبز گزارش داد (زمان پاسخ کش‌شده‌ی
صفحه‌ی اصلی: ۳۰۸ms، قبلش ۳ تا ۴ ثانیه). پشتیبان پیش از تغییر عنوان‌ها و
توضیحات در `/home/nazeryad/deploy/products-backup-20260915-112002.json.gz`
است. بندهای ۶ و ۷ (سرچ کنسول، بک‌لینک، محتوا) دست خود ماست.

سرور cPanel است (نه لیارا): لاراول در `/home/nazeryad/laravel`، docroot در
`public_html`، PHP از `/opt/cpanel/ea-php82/root/usr/bin/php`، بدون ترمینال
و بدون `shell_exec` — دستورهای artisan فقط از cron اجرا می‌شوند. `.htaccess`
سرور یک بلوک PHP-handler ساخته‌ی cPanel در انتهایش دارد که با هر آپلود باید
حفظ شود. تنظیمات و مسیرها روی سرور کش شده‌اند؛ بعد از هر تغییر `.env` یا
`routes/`، `config:cache` و `route:cache` لازم است.

هر بار بعد از دیپلوی، این را اجرا کنید تا چیزی جا نماند:

```bash
php artisan seo:health --live
```

هر مورد قرمز، دستور رفعش را کنارش دارد. مواردی که پیش از ۱۵ سپتامبر روی سرور قرمز بود:

## ۱. عنوان محصولات با حروف عربی (تقریبا همه‌ی ۴۴۰۰ محصول)

نمونه از سایت زنده: «خرید **نوارلاستيكي** دوردرب صندوق عقب»، «**ميله** بست
نگهدارنده **باتري**». کاربر «فیلتر روغن» را با ی و ک فارسی می‌نویسد و گوگل
این دو را یکی نمی‌گیرد.

```bash
php artisan products:normalize-titles --dry-run   # فقط گزارش
php artisan products:normalize-titles             # اصلاح حروف + یکتاسازی عنوان‌های تکراری
php artisan pages:flush
```

اسلاگ آدرس‌ها عوض می‌شود؛ آدرس قدیمی خودکار ۳۰۱ می‌شود (ProductController::show)
پس لینک‌های ایندکس‌شده‌ی گوگل نمی‌شکنند.

## ۲. توضیحات کپی‌شده از ایساکو → محتوای تکراری

متای یک محصول زنده: «فیلتر روغنفیلترروغن موتور / پیشرانه برقی روغن درون
موتور ماننـد خون…» — این متن isaco.ir است. ستون `description_source` باید
وجود داشته باشد (مهاجرت روی سرور به‌خاطر drift می‌شکند؛ SQL خام):

```sql
ALTER TABLE products ADD description_source TEXT NULL AFTER description;
```

سپس:

```bash
php artisan products:seo-describe --dry-run
php artisan products:seo-describe          # بازنویسی متن‌های کپی، متن اصلی در description_source می‌ماند
php artisan products:describe              # محصول‌های بدون متن + متا دیسکریپشن + کلیدواژه
php artisan pages:flush
```

## ۳. ریدایرکت https و بدون www

`public/.htaccess` جدید هر چهار نسخه را به `https://nazeryadak.ir` می‌برد و
HSTS می‌فرستد. روی لیارا TLS در لودبالانسر تمام می‌شود و `X-Forwarded-Proto`
می‌آید؛ قاعده‌ها این را در نظر گرفته‌اند (حلقه نمی‌شود). در `.env` سرور هم:

```
SEO_FORCE_HTTPS=true
SEO_FORCE_HOST=nazeryadak.ir
```

و بعد `php artisan config:cache`.

## ۴. کش HTML صفحه‌های عمومی (زمان پاسخ ۱ ثانیه → چند میلی‌ثانیه)

خودکار است (`CachePublicPage`)؛ فقط `storage/framework/cache` باید قابل نوشتن
باشد. بررسی: دو بار `curl -sI https://nazeryadak.ir/ | grep -i x-page-cache`
— دومی باید `HIT` باشد. بعد از هر تغییر انبوه از خط فرمان (نرمال‌سازی، قیمت
انبوه) `php artisan pages:flush`؛ ذخیره از پنل خودش کش را باطل می‌کند.

## ۵. cron دقیقه‌ای

بدون آن نه سرچ کنسول همگام می‌شود نه ممیزی هفتگی کلیدواژه‌ها. در cPanel
(Cron Jobs) ثبت شده:

```
* * * * * cd /home/nazeryad/laravel && /opt/cpanel/ea-php82/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

`seo:health` از روی ضربان `schedule-heartbeat` می‌گوید cron کار می‌کند یا نه.

## ۶. سرچ کنسول (مهم‌ترین چیزی که هنوز نداریم)

بدون سرچ کنسول نمی‌دانیم گوگل چند صفحه را ایندکس کرده و برای چه عبارتی
نمایش داده. مراحل:

1. https://search.google.com/search-console → Add property → نوع **Domain**
   → `nazeryadak.ir` → رکورد TXT را در DNS دامنه بگذارید (یا نوع URL prefix و
   کد متا را در پنل سئو → تنظیمات → `verification.google`).
2. Sitemaps → `https://nazeryadak.ir/sitemap.xml` را ثبت کنید.
3. بعد از ۲–۳ روز: Pages → عدد Indexed / Not indexed و دلیل Not indexed
   (معمولا «Discovered – currently not indexed» یعنی گوگل هنوز وقت نکرده؛
   «Crawled – currently not indexed» یعنی محتوا را کم‌ارزش دانسته).
4. Performance → Export → Queries.csv و Pages.csv → آپلود در `/admin/seo/gsc`.

## ۷. کارهایی که کد حلشان نمی‌کند

سایت ۳ ماهه است و هیچ سایتی به آن لینک نداده. با سئوی فنی درست، سقف
رشد را «اعتبار دامنه» تعیین می‌کند. واقع‌بینانه ۶ تا ۱۲ ماه، به شرط:

- **بک‌لینک**: ثبت در دایرکتوری‌های کسب‌وکار (ترب، ایمالز، نظرکده، Google
  Business Profile برای فروشگاه فیزیکی)، تبادل با سایت‌های خودرویی، کانال‌های
  تلگرام/اینستاگرام قطعات، پاسخ در انجمن‌های خودرو با لینک به صفحه‌ی محصول.
- **محتوای غیرمحصول**: هفته‌ای ۲ مقاله روی عبارت‌های پرجستجو (`/admin/seo/keywords`
  فهرست را می‌دهد) — راهنمای تعویض، علائم خرابی، مقایسه‌ی کد فنی.
- **صفحه‌های فرود خودرو × قطعه** (`/car/…`، `/part/…`) فعلا خوب ساخته شده‌اند؛
  بعد از آمدن داده‌ی سرچ کنسول، آن‌هایی که impression دارند ولی کلیک ندارند
  عنوان/توضیح دستی بگیرند.
- **ترب و ایمالز**: در حوزه‌ی قطعات خودرو در ایران، ترافیک این دو از گوگل
  کمتر نیست و برای سایت نو سریع‌تر جواب می‌دهد. فید محصول برای ترب یک
  روز کار است.

مخزن `hgolab2/nazeryadak` در گیت‌هاب عمومی است و در نتایج جستجو می‌آید؛
`.env` داخلش نیست ولی کل کد باز است: `gh repo edit hgolab2/nazeryadak --visibility private`.
