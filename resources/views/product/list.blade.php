@php
    /* --- سئوی صفحه‌ی فهرست محصولات --- */
    $shopPage = max(1, (int) request('page', 1));
    // خودرو یا از صفحه‌ی فرود (/car/{slug}) می‌آید یا از فیلتر سایدبار
    $shopCarLanding = trim((string) ($carLanding ?? ''));
    $shopCarSlug = trim((string) ($carLandingSlug ?? ''));
    $shopCarModel = $shopCarLanding ?: trim((string) request('car_model'));
    // دسته‌بندی از مسیر آدرس می‌آید (/shop/{slug})، نه از query string.
    $shopCategorySlug = trim((string) ($categorySlug ?? ''));
    $shopCategoryLabel = null;
    foreach (\App\Enums\ProductCategory::cases() as $shopCase) {
        if ($shopCase->slug() === $shopCategorySlug) { $shopCategoryLabel = $shopCase->label(); break; }
    }

    /* نوع قطعه از مسیر /part/{slug} می‌آید — یک پله دقیق‌تر از دسته‌بندی.
       «لنت ترمز» در برابر «چرخ، ترمز و جلوبندی». */
    $shopPartSlug = trim((string) ($partLanding ?? ''));
    $shopPartName = trim((string) ($partName ?? ''));
    // دسته‌ی والدِ نوع قطعه، فقط برای مسیر راهنما
    $shopPartCategory = $shopPartSlug ? \App\Support\PartTypes::categoryOf($shopPartSlug) : null;

    /* متن دستیِ صفحه‌ی فرود (اگر مدیر در پنل «صفحات فرود سئو» ثبت کرده باشد).
       نوع ترم از ترکیب نوع قطعه، خودرو و دسته تعیین می‌شود؛ دقیق‌ترین ترکیب
       اول بررسی می‌شود. */
    $shopTerm = null;
    if ($shopPartSlug && $shopCarSlug) {
        $shopTerm = \App\Models\SeoTerm::find_(\App\Models\SeoTerm::TYPE_PART_CAR, $shopPartSlug . '/' . $shopCarSlug);
    } elseif ($shopPartSlug) {
        $shopTerm = \App\Models\SeoTerm::find_(\App\Models\SeoTerm::TYPE_PART, $shopPartSlug);
    } elseif ($shopCarSlug && $shopCategorySlug) {
        $shopTerm = \App\Models\SeoTerm::find_(\App\Models\SeoTerm::TYPE_CAR_CATEGORY, $shopCarSlug . '/' . $shopCategorySlug);
    } elseif ($shopCarSlug) {
        $shopTerm = \App\Models\SeoTerm::find_(\App\Models\SeoTerm::TYPE_CAR, $shopCarSlug);
    } elseif ($shopCategorySlug) {
        $shopTerm = \App\Models\SeoTerm::find_(\App\Models\SeoTerm::TYPE_CATEGORY, $shopCategorySlug);
    }

    // عنوان به ترتیب اولویت: قطعه×خودرو ← قطعه ← دسته×خودرو ← دسته ← خودرو ← جستجو ← عمومی
    if ($shopPartName && $shopCarLanding) {
        $shopTitle = 'خرید ' . $shopPartName . ' ' . $shopCarLanding . ' | قیمت و کد فنی';
        $shopDescription = seo_description('خرید ' . $shopPartName . ' ' . $shopCarLanding . ' با ضمانت اصالت؛ کد فنی اصلی، نشانه‌های خرابی، زمان تعویض و قیمت روز در فروشگاه ناظر یدک.');
    } elseif ($shopPartName) {
        $shopTitle = 'خرید ' . $shopPartName . ' | قیمت روز و کد فنی اصلی';
        $shopDescription = seo_description('خرید ' . $shopPartName . ' برای انواع خودرو با ضمانت اصالت کالا؛ راهنمای انتخاب، زمان تعویض، کد فنی و قیمت روز در ناظر یدک.');
    } elseif ($shopCategoryLabel && $shopCarLanding) {
        $shopTitle = 'خرید ' . $shopCategoryLabel . ' ' . $shopCarLanding . ' | ناظر یدک';
        $shopDescription = seo_description('خرید ' . $shopCategoryLabel . ' مناسب ' . $shopCarLanding . ' با کد فنی اصلی، ضمانت اصالت کالا، قیمت روز و ارسال سریع به سراسر ایران از فروشگاه ناظر یدک.');
    } elseif ($shopCategoryLabel) {
        $shopTitle = 'خرید ' . $shopCategoryLabel . ' | قطعات اصلی ایساکو';
        $shopDescription = seo_description('خرید ' . $shopCategoryLabel . ' اصل و باکیفیت در ناظر یدک؛ قیمت روز، ضمانت اصالت کالا، بررسی کد فنی و ارسال سریع به سراسر ایران.');
    } elseif ($shopCarModel) {
        $shopTitle = 'قطعات ' . $shopCarModel . ' | خرید لوازم یدکی ' . $shopCarModel;
        $shopDescription = seo_description('لیست کامل قطعات یدکی ' . $shopCarModel . ' شامل قطعات موتوری، مصرفی، برقی، ترمز و بدنه با ضمانت اصالت و ارسال سراسر کشور از ناظر یدک.');
    } elseif ($title) {
        $shopTitle = 'خرید ' . $title . ' | فروشگاه لوازم یدکی ناظر یدک';
        $shopDescription = seo_description('جستجو و خرید ' . $title . ' در فروشگاه ناظر یدک؛ قطعات اصلی خودرو با امکان بررسی کد فنی، قیمت روز، ضمانت اصالت و ارسال سراسر کشور.');
    } else {
        $shopTitle = 'خرید لوازم یدکی خودرو | قطعات اصلی ایساکو در ناظر یدک';
        $shopDescription = 'خرید آنلاین لوازم یدکی خودرو با تمرکز ویژه بر قطعات اصلی ایساکو؛ قطعات موتوری، مصرفی، برقی، بدنه، جلوبندی و ترمز با قیمت روز و ارسال سراسر کشور از ناظر یدک.';
    }

    // مقدار دستیِ مدیر بر متن خودکار مقدم است
    $shopHeading = $shopTerm && $shopTerm->heading ? $shopTerm->heading : null;
    if ($shopTerm && $shopTerm->seo_title) {
        $shopTitle = $shopTerm->seo_title;
    }
    if ($shopTerm && $shopTerm->seo_description) {
        $shopDescription = seo_description($shopTerm->seo_description);
    }

    if ($shopPage > 1) {
        $shopTitle = $shopTitle . ' - صفحه ' . $shopPage;
    }

    /* هر صفحه‌ی فرود آدرس اختصاصی خودش را دارد؛ canonical باید همان باشد
       نه /shop، وگرنه گوگل این صفحه را نسخه‌ی تکراری فروشگاه می‌بیند. */
    if ($shopPartSlug) {
        $shopCanonical = seo_canonical('/part/' . $shopPartSlug . ($shopCarSlug ? '/' . $shopCarSlug : ''));
    } elseif ($shopCarSlug) {
        $shopCanonical = seo_canonical('/car/' . $shopCarSlug . ($shopCategorySlug ? '/' . $shopCategorySlug : ''));
    } elseif ($shopCategorySlug) {
        $shopCanonical = seo_canonical('/shop/' . $shopCategorySlug);
    } else {
        $shopCanonical = seo_canonical('/shop');
    }

    // مسیر راهنما
    $shopCrumbs = [['name' => 'ناظر یدک', 'url' => seo_url()], ['name' => 'فروشگاه لوازم یدکی', 'url' => seo_url('/shop')]];
    if ($shopPartName) {
        // دسته‌ی والد حلقه‌ی میانی است تا صفحه‌ی قطعه در سلسله‌مراتب سایت جا بیفتد
        if ($shopPartCategory) {
            $shopCrumbs[] = ['name' => $shopPartCategory->label(), 'url' => seo_url('/shop/' . $shopPartCategory->slug())];
        }
        $shopCrumbs[] = [
            'name' => $shopPartName,
            'url'  => $shopCarSlug ? seo_url('/part/' . $shopPartSlug) : null,
        ];
        if ($shopCarLanding) {
            $shopCrumbs[] = ['name' => $shopCarLanding, 'url' => null];
        }
    } elseif ($shopCarLanding) {
        // در صفحه‌ی ترکیبی، خودرو حلقه‌ی میانی است و لینک‌دار می‌ماند
        $shopCrumbs[] = [
            'name' => 'قطعات ' . $shopCarLanding,
            'url'  => $shopCategorySlug ? seo_url('/car/' . $shopCarSlug) : null,
        ];
        if ($shopCategoryLabel) {
            $shopCrumbs[] = ['name' => $shopCategoryLabel, 'url' => null];
        }
    } elseif ($shopCategoryLabel) {
        $shopCrumbs[] = ['name' => $shopCategoryLabel, 'url' => null];
    } elseif ($shopCarModel) {
        $shopCrumbs[] = ['name' => 'قطعات ' . $shopCarModel, 'url' => null];
    } elseif ($title) {
        $shopCrumbs[] = ['name' => $title, 'url' => null];
    }

    // فهرست محصولات این صفحه برای ItemList
    $shopItems = collect($model->items() ?? [])->map(fn($p) => [
        'name'  => $p->title,
        'url'   => seo_url($p->url()),
        'image' => seo_image_url($p->image()),
    ])->all();

    // صفحه‌بندی: prev/next برای کشف بهتر و canonical خودارجاع در هر صفحه
    $shopPrev = $model->currentPage() > 1 ? $model->previousPageUrl() : null;
    $shopNext = $model->hasMorePages() ? $model->nextPageUrl() : null;

    /* جستجوهای آزاد و ترکیب فیلترها محتوای تکراری تولید می‌کنند؛ فقط
       دسته‌بندی، مدل خودرو و صفحه‌بندی اجازه‌ی ایندکس دارند.

       صفحه‌ی فرودِ خودرویی که چند قطعه بیشتر ندارد هم ایندکس نمی‌شود: صفحه
       ساخته و از داخل سایت در دسترس است (لینک‌های موجود ۴۰۴ نمی‌گیرند)، اما
       تا وقتی موجودی‌اش کم است وارد ایندکس نمی‌شود. با زیاد شدن قطعات،
       خودبه‌خود ایندکس‌پذیر می‌شود. */
    $shopIndexable = !seo_should_noindex()
        && $model->total() > 0
        && (!$shopTerm || $shopTerm->robots_index)
        && (!$shopCarSlug || \App\Support\CarModels::isIndexable($shopCarSlug))
        && (!($shopCarSlug && $shopCategorySlug) || $model->total() >= \App\Support\SeoContent::COMBO_MIN_INDEXABLE)
        // صفحه‌ی نوع قطعه هم همین قاعده را دارد: کم‌محصول یعنی نازک
        && (!$shopPartSlug || $model->total() >= ($shopCarSlug
            ? \App\Support\PartTypes::COMBO_MIN_INDEXABLE
            : \App\Support\PartTypes::INDEX_MIN_PRODUCTS));

    $shopRobots = seo_robots_tag($shopIndexable);

    /* لینک‌سازی داخلی صفحات فرود:
       - در صفحه‌ی خودرو، دسته‌بندی‌ها لینک می‌شوند (خودرو → دسته×خودرو)
       - در صفحه‌ی دسته یا فروشگاه، پرمحصول‌ترین خودروها لینک می‌شوند
       بدون این لینک‌ها، صفحات ترکیبی فقط در نقشه‌ی سایت وجود دارند و
       هیچ مسیر خزشی از داخل سایت به آن‌ها نمی‌رسد. */
    /* پرسش‌های متداولِ اختصاصیِ همین صفحه. یک‌بار خوانده می‌شود و هم در HTML
       و هم در FAQPage schema به کار می‌رود، تا این دو هرگز از هم جدا نیفتند.
       صفحه‌ی noindex نباید FAQ schema بدهد؛ داده‌ی ساختاریافته روی صفحه‌ای
       که قرار نیست ایندکس شود فقط سردرگمی می‌سازد. */
    $shopFaqs = $shopTerm ? $shopTerm->faqList() : [];

    $shopCarLinks = [];
    $shopComboLinks = [];
    $shopPartLinks = [];
    $shopPartLinksTitle = null;

    if ($shopPartSlug) {
        /* صفحه‌ی نوع قطعه → خودروهایی که همان قطعه را دارند.
           فهرست از شمارشِ واقعی می‌آید، پس لینکی به ترکیب خالی ساخته نمی‌شود. */
        $shopPartCars = \App\Support\PartTypes::carCounts()[$shopPartSlug] ?? [];
        arsort($shopPartCars);
        foreach ($shopPartCars as $shopPartCarSlug => $shopPartCarCount) {
            if ($shopPartCarCount < \App\Support\PartTypes::COMBO_MIN_INDEXABLE || $shopPartCarSlug === $shopCarSlug) {
                continue;
            }
            $shopCarLinks[] = [
                'label' => $shopPartName . ' ' . (\App\Support\CarModels::fromSlug($shopPartCarSlug) ?? $shopPartCarSlug),
                'url'   => '/part/' . rawurlencode($shopPartSlug) . '/' . rawurlencode($shopPartCarSlug),
                'count' => $shopPartCarCount,
            ];
            if (count($shopCarLinks) >= 14) { break; }
        }

        /* در صفحه‌ی قطعه×خودرو، سایر قطعاتِ همان خودرو هم لینک می‌شوند تا
           بازدیدکننده و خزنده بین صفحات این خودرو حرکت کنند. */
        if ($shopCarSlug) {
            foreach (\App\Support\PartTypes::carCounts() as $shopOtherPart => $shopOtherCars) {
                if ($shopOtherPart === $shopPartSlug) { continue; }
                $shopOtherCount = $shopOtherCars[$shopCarSlug] ?? 0;
                if ($shopOtherCount < \App\Support\PartTypes::COMBO_MIN_INDEXABLE) { continue; }
                $shopPartLinks[] = [
                    'label' => \App\Support\PartTypes::name($shopOtherPart) . ' ' . $shopCarLanding,
                    'url'   => '/part/' . rawurlencode($shopOtherPart) . '/' . rawurlencode($shopCarSlug),
                    'count' => $shopOtherCount,
                ];
            }
            usort($shopPartLinks, fn($a, $b) => $b['count'] <=> $a['count']);
            $shopPartLinks = array_slice($shopPartLinks, 0, 14);
            $shopPartLinksTitle = 'سایر قطعات ' . $shopCarLanding;
        }
    } elseif ($shopCarSlug && !$shopCategorySlug) {
        foreach (\App\Enums\ProductCategory::cases() as $shopCase) {
            $shopComboLinks[] = [
                'label' => $shopCase->label() . ' ' . $shopCarLanding,
                'url'   => '/car/' . rawurlencode($shopCarSlug) . '/' . rawurlencode($shopCase->slug()),
            ];
        }

        /* از صفحه‌ی خودرو به صفحات «نوع قطعه × خودرو».
           این پرجستجوترین صفحات سایت‌اند و بدون لینک داخلی، فقط از نقشه‌ی
           سایت قابل کشف بودند. */
        foreach (\App\Support\PartTypes::carCounts() as $shopPartKey => $shopPartCars) {
            $shopPartCount = $shopPartCars[$shopCarSlug] ?? 0;
            if ($shopPartCount < \App\Support\PartTypes::COMBO_MIN_INDEXABLE) { continue; }
            $shopPartLinks[] = [
                'label' => \App\Support\PartTypes::name($shopPartKey) . ' ' . $shopCarLanding,
                'url'   => '/part/' . rawurlencode($shopPartKey) . '/' . rawurlencode($shopCarSlug),
                'count' => $shopPartCount,
            ];
        }
        usort($shopPartLinks, fn($a, $b) => $b['count'] <=> $a['count']);
        $shopPartLinks = array_slice($shopPartLinks, 0, 16);
        $shopPartLinksTitle = 'قطعات پرجستجوی ' . $shopCarLanding;
    } else {
        foreach (array_slice(\App\Support\CarModels::all(), 0, 12, true) as $shopCarKey => $shopCarInfo) {
            $shopCarLinks[] = [
                'label' => 'قطعات ' . $shopCarInfo['name'],
                'url'   => '/car/' . rawurlencode($shopCarKey) . ($shopCategorySlug ? '/' . rawurlencode($shopCategorySlug) : ''),
                'count' => $shopCarInfo['count'],
            ];
        }

        /* در صفحه‌ی دسته‌بندی، انواع قطعه‌ی همان دسته لینک می‌شوند؛ این همان
           پلی است که از گروه کلان («چرخ، ترمز و جلوبندی») به عبارتی می‌رسد
           که کاربر واقعا جستجو می‌کند («لنت ترمز»). */
        if ($shopCategorySlug) {
            foreach (\App\Support\PartTypes::counts() as $shopPartKey => $shopPartCount) {
                $shopPartCase = \App\Support\PartTypes::categoryOf($shopPartKey);
                if (! $shopPartCase || $shopPartCase->slug() !== $shopCategorySlug) { continue; }
                if ($shopPartCount < 1) { continue; }
                $shopPartLinks[] = [
                    'label' => \App\Support\PartTypes::name($shopPartKey),
                    'url'   => '/part/' . rawurlencode($shopPartKey),
                    'count' => $shopPartCount,
                ];
            }
            $shopPartLinksTitle = 'خرید بر اساس نوع قطعه';
        }
    }
@endphp
@extends('layout.layout', [
    'title' => $shopTitle,
    'metaDescription' => $shopDescription,
    'keywords' => trim(implode(', ', array_filter([$shopCategoryLabel, $shopCarModel ? 'قطعات ' . $shopCarModel : null, $title, seo_default_keywords()])), ', '),
    'canonical' => $shopCanonical,
    'robots' => $shopRobots,
    'prevPage' => $shopPrev,
    'nextPage' => $shopNext,
    'ogType' => 'website',
    'schema' => array_values(array_filter([
        seo_webpage_schema($shopTitle, $shopDescription, $shopCanonical, 'CollectionPage'),
        seo_breadcrumb_schema($shopCrumbs),
        seo_itemlist_schema($shopTitle, $shopItems, $shopCanonical),
        // فقط صفحه‌ی اول و فقط وقتی صفحه ایندکس‌پذیر است؛ FAQ تکراری روی
        // صفحه‌ی دوم و سوم، همان پرسش‌ها را چند بار به گوگل اعلام می‌کند.
        $shopFaqs && $shopIndexable && $shopPage === 1 ? seo_faq_schema($shopFaqs) : null,
    ])),
])
@section('preload')
    @php
        /* تصویر LCP فهرست فروشگاه: نخستین کارت گرید. */
        $lcpListImage = $model->first() ? $model->first()->image() : null;
        $lcpListSrcset = $lcpListImage ? thumb_srcset($lcpListImage, 300, 600) : null;
    @endphp
    @if($lcpListSrcset)
    <link rel="preload" as="image" type="image/webp" imagesrcset="{{ $lcpListSrcset }}" fetchpriority="high">
    @endif
@endsection

@section('main_content')
<main class="nx-home nx-shop">
    <div class="nx-wrap">

        <nav class="nx-breadcrumb" aria-label="مسیر صفحه">
            <a href="/">ناظر یدک</a>
            <i class="fas fa-chevron-left"></i>
            <a href="/shop">فروشگاه قطعات</a>
            @if($title)
                <i class="fas fa-chevron-left"></i>
                <b>{{ $title }}</b>
            @endif
        </nav>

        <div class="nx-shop-layout">

            {{-- سایدبار فیلترها: در موبایل بعد از محصولات می‌آید تا کاربر
                 مجبور نباشد از روی فیلترها رد شود --}}
            <aside class="nx-shop-side">
                <section class="nx-card nx-side-card">
                    <div class="nx-card-head">
                        <h2><i class="fas fa-search"></i> جستجو در قطعات</h2>
                    </div>
                    <div class="nx-side-body">
                        <div class="nx-field">
                            <i class="fas fa-search"></i>
                            <input type="search"
                                id="search_title"
                                value="{{ $title }}"
                                placeholder="نام قطعه یا کد فنی...">
                        </div>
                        <label class="nx-field-label"><i class="fas fa-car"></i> خودرو مناسب</label>
                        {{-- فهرست خودروها ۳۱ موردی است؛ با کمبوباکس جستجوپذیر
                             به‌جای select ساده، پیدا کردن مدل سریع‌تر است. --}}
                        <div class="nx-combo" data-combo data-placeholder="نام خودرو را بنویسید...">
                            <select id="search_car_model">
                                <option value="">همه خودروها</option>
                                @foreach($carCategories as $carCategory)
                                    <option value="{{ $carCategory->id }}" {{ (string) ($carModel ?? '') === (string) $carCategory->id || (string) ($carModel ?? '') === (string) $carCategory->name ? 'selected' : '' }}>{{ $carCategory->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="nx-card nx-side-card">
                    <div class="nx-card-head">
                        <h2><i class="fas fa-filter"></i> دسته‌بندی قطعات</h2>
                    </div>
                    <div class="nx-side-body">
                        <ul class="nx-filter-list">
                            @foreach($categories as $cat)
                                <li>
                                    <label class="nx-filter-item">
                                        <input type="checkbox"
                                            class="category-filter"
                                            value="{{ $cat->value }}"
                                            {{ in_array($cat->value, $selectedCategoryIds ?? []) ? 'checked' : '' }}>
                                        <i class="fas {{ $cat->icon() }}"></i>
                                        <span>{{ $cat->label() }}</span>
                                        <b>{{ toPersianNumbers($categoryCounts[$cat->value] ?? 0) }}</b>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>

                <a href="/contact-us" class="nx-banner nx-banner-support nx-side-banner">
                    <i class="fas fa-headset"></i>
                    <span>
                        <strong>قطعه‌تان را پیدا نکردید؟</strong>
                        <p>با کد فنی یا مدل خودرو راهنمایی می‌شوید</p>
                        <span class="nx-banner-cta">تماس با کارشناس <i class="fas fa-chevron-left"></i></span>
                    </span>
                </a>
            </aside>

            {{-- نتایج --}}
            <div class="nx-shop-main">
                {{-- H1 پویا: موضوع دقیق همین صفحه (دسته، مدل خودرو یا جستجو)
                     را به گوگل اعلام می‌کند، نه یک عنوان ثابت برای همه. --}}
                <h1 class="nx-page-title">
                    @if($shopHeading)
                        {{ $shopHeading }}
                    @elseif($shopPartName && $shopCarLanding)
                        {{ $shopPartName }} {{ $shopCarLanding }}
                    @elseif($shopPartName)
                        خرید {{ $shopPartName }}
                    @elseif($shopCategoryLabel && $shopCarLanding)
                        {{ $shopCategoryLabel }} {{ $shopCarLanding }}
                    @elseif($shopCategoryLabel)
                        خرید {{ $shopCategoryLabel }}
                    @elseif($shopCarModel)
                        {{-- «لوازم یدکی» نه «قطعات یدکی»: عبارتی که کاربر واقعا
                             جستجو می‌کند (سرچ کنسول) و با title صفحه هم‌خوان است --}}
                        لوازم یدکی {{ $shopCarModel }}
                    @elseif($title)
                        نتایج جستجوی «{{ $title }}»
                    @else
                        فروشگاه لوازم یدکی خودرو و قطعات ایساکو
                    @endif
                </h1>

                {{-- متن معرفیِ صفحه‌ی فرود. صفحه‌ای که فقط فهرست فیلترشده است
                     برای گوگل نسخه‌ی تکراری فروشگاه به حساب می‌آید؛ این متن
                     همان چیزی است که آن را یک صفحه‌ی مستقل می‌کند. --}}
                @if($shopTerm && $shopTerm->intro)
                    <div class="nx-card nx-seo-intro">{!! $shopTerm->intro !!}</div>
                @endif

                <section class="nx-card">
                    <div class="nx-card-head nx-results-head">
                        <h2><i class="fas fa-th-large"></i> <span id="total-count-text">{{ toPersianNumbers($totalCount) }} قطعه یافت شد</span></h2>
                        <div class="nx-sort">
                            <span>مرتب‌سازی:</span>
                            <div class="nx-field nx-field-select nx-sort-field">
                                <select id="sort-select" aria-label="مرتب‌سازی نتایج">
                                    <option value="id-desc">جدیدترین</option>
                                    <option value="price-asc">ارزان‌ترین</option>
                                    <option value="price-desc">گران‌ترین</option>
                                </select>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                    </div>

                    <div class="nx-grid" id="content-wrapper">
                        @include('product.list_type', compact('model'))
                    </div>

                    {{-- صفحه‌بندی با لینک واقعی. بدون آن، خزنده از هر صفحه‌ی
                         دسته‌بندی یا مدل خودرو فقط ۱۲ قطعه‌ی اول را می‌دید. --}}
                    @include('layout._pagination', ['paginator' => $model])
                </section>

                {{-- لینک‌های داخلی به صفحات فرود. مسیر خزشِ گوگل از فروشگاه
                     به صفحات «قطعات {خودرو}» و از آنجا به «{دسته} {خودرو}». --}}
                @if($shopComboLinks)
                <section class="nx-card nx-seo-links">
                    <div class="nx-card-head"><h2><i class="fas fa-layer-group"></i> دسته‌بندی قطعات {{ $shopCarLanding }}</h2></div>
                    <div class="nx-seo-links-body">
                        @foreach($shopComboLinks as $shopLink)
                            <a href="{{ $shopLink['url'] }}">{{ $shopLink['label'] }}</a>
                        @endforeach
                    </div>
                </section>
                @endif

                @if($shopPartLinks)
                <section class="nx-card nx-seo-links">
                    <div class="nx-card-head"><h2><i class="fas fa-cogs"></i> {{ $shopPartLinksTitle }}</h2></div>
                    <div class="nx-seo-links-body">
                        @foreach($shopPartLinks as $shopLink)
                            <a href="{{ $shopLink['url'] }}">{{ $shopLink['label'] }}</a>
                        @endforeach
                    </div>
                </section>
                @endif

                @if($shopCarLinks)
                <section class="nx-card nx-seo-links">
                    <div class="nx-card-head"><h2><i class="fas fa-car"></i> {{ $shopPartName ? $shopPartName . ' بر اساس خودرو' : ($shopCategoryLabel ? $shopCategoryLabel . ' بر اساس خودرو' : 'قطعات بر اساس خودرو') }}</h2></div>
                    <div class="nx-seo-links-body">
                        @foreach($shopCarLinks as $shopLink)
                            <a href="{{ $shopLink['url'] }}">{{ $shopLink['label'] }}</a>
                        @endforeach
                    </div>
                </section>
                @endif

                @if($shopTerm && $shopTerm->body)
                    <section class="nx-card nx-seo-intro">{!! $shopTerm->body !!}</section>
                @endif

                {{-- پرسش‌های متداولِ همین صفحه. متن پاسخ‌ها دقیقا همان چیزی
                     است که به FAQPage schema رفته؛ گوگل ناهماهنگی بین متن
                     دیده‌شده و داده‌ی ساختاریافته را جریمه می‌کند. --}}
                @if($shopFaqs)
                <section class="nx-card nx-seo-faq">
                    <div class="nx-card-head"><h2><i class="fas fa-question-circle"></i> پرسش‌های متداول</h2></div>
                    <div class="nx-faq-body">
                        @foreach($shopFaqs as $shopFaqIndex => $shopFaq)
                        <details class="nx-faq-item" {{ $shopFaqIndex === 0 ? 'open' : '' }}>
                            <summary>{{ $shopFaq['q'] }}</summary>
                            <div class="nx-faq-answer">{{ $shopFaq['a'] }}</div>
                        </details>
                        @endforeach
                    </div>
                </section>
                @endif
            </div>

        </div>
    </div>
</main>
<style>
.nx-seo-intro{padding:18px 20px;line-height:2;margin-bottom:16px}
.nx-seo-intro h2,.nx-seo-intro h3{font-size:1.05rem;margin:14px 0 8px}
.nx-seo-intro p{margin-bottom:10px}
.nx-seo-links{margin-bottom:16px}
.nx-seo-links-body{display:flex;flex-wrap:wrap;gap:8px;padding:16px 20px}
.nx-seo-links-body a{display:inline-block;padding:7px 12px;border:1px solid var(--border,#e3e8ef);border-radius:999px;font-size:.82rem;color:var(--text,#333);text-decoration:none}
.nx-seo-links-body a:hover{border-color:var(--primary,#37b5b5);color:var(--primary,#37b5b5)}
.nx-seo-intro ul,.nx-seo-intro ol{margin:0 0 12px;padding-inline-start:20px}
.nx-seo-intro li{margin-bottom:6px}
.nx-seo-intro a{color:var(--primary,#37b5b5);text-decoration:none}
.nx-seo-intro a:hover{text-decoration:underline}
.nx-seo-faq{margin-bottom:16px}
.nx-faq-body{padding:8px 20px 16px}
.nx-faq-item{border-bottom:1px solid var(--border,#e3e8ef)}
.nx-faq-item:last-child{border-bottom:0}
.nx-faq-item summary{cursor:pointer;padding:14px 0;font-weight:600;font-size:.9rem;list-style:none}
.nx-faq-item summary::-webkit-details-marker{display:none}
.nx-faq-item summary::after{content:'+';float:left;color:var(--primary,#37b5b5);font-weight:700}
.nx-faq-item[open] summary::after{content:'−'}
.nx-faq-answer{padding:0 0 14px;line-height:2.1;font-size:.85rem;color:var(--text-gray,#666)}
</style>
@endsection
@section('js')
<script src="/js/paging.js"></script>
<script>
    var pagin = {{ (int) $model->currentPage() }};
    var str="";
    /* نوع قطعه کنترلی در سایدبار ندارد، پس باید صریح همراه هر درخواست ایجکسی
       برود؛ وگرنه با رفتن به صفحه‌ی دوم، فیلتر قطعه گم می‌شد و فهرست به همه‌ی
       محصولات برمی‌گشت. سمت سرور، همین پارامتر در حالت غیرایجکسی با 301 به
       /part/{slug} می‌رود تا نسخه‌ی تکراری ایندکس نشود. */
    var LANDING_PART = @json($shopPartSlug ?: null);
    function createQuery()
    {
        let params = [];
        if (LANDING_PART) {
            params.push('part=' + encodeURIComponent(LANDING_PART));
        }
        let title = $('#search_title').val();
        if (title && title.length > 0) {
            params.push('title=' + encodeURIComponent(title));
        }
        let carModel = $('#search_car_model').val();
        if (carModel && carModel.length > 0) {
            params.push('car_model=' + encodeURIComponent(carModel));
        }
        let categories = [];
        $('.category-filter:checked').each(function () {
            categories.push($(this).val());
        });
        if (categories.length > 0) {
            params.push('categories=' + categories.join(','));
        }
        let sort = $('#sort-select').val();
        if (sort) {
            let parts = sort.split('-');
            params.push('order=' + parts[0]);
            params.push('orderby=' + parts[1]);
        }
        return params.join('&');
    }
    // ارقام شمارنده باید مثل بقیه‌ی صفحه فارسی بماند
    function toFaDigits(value) {
        return String(value).replace(/\d/g, function (d) {
            return String.fromCharCode(1776 + Number(d));
        });
    }
    function loadMoreData(page, type)
    {
        if(page==1){
            $(".tab-content1").html("");
        }
        $.ajax({
                url: `/shop?ajaxi=1&page=${page}&${type}`,
                type: "get",
            })
            .done(function(data) {
                if (data.length == 0) return;
                $("#content-wrapper").html(data.html);
                $("#total-count-text").text(toFaDigits(Number(data.totalCount).toLocaleString('en-US')) + ' قطعه یافت شد');
                var result = Paging(pagin, 12, data.totalCount, "myClass", "myDisableClass");
                $("#pagination").html(result);
                $('html, body').animate({ scrollTop: $('#content-wrapper').offset().top - 90 }, 500);
            });
    }
    $(document).ready(function() {
        /* صفحه‌بندیِ اولیه را سرور رندر کرده و href واقعی دارد؛ بازنویسی‌اش با
           Paging() هم آن لینک‌ها را از بین می‌برد و هم صفحه‌ی جاری را همیشه
           «۱» نشان می‌داد. Paging فقط بعد از فیلتر ایجکسی جایگزین می‌شود. */
        $("#pagination").on("click", "a", function () {
            pagin = $(this).attr("pn");
            if(pagin > 0){
                str = createQuery();
                loadMoreData($(this).attr("pn"), str);
            }
        });
    });
    $('.category-filter').on('change', function () {
        pagin = 1;
        loadMoreData(1, createQuery());
    });
    $('#search_title').on('keyup', function () {
        clearTimeout(window.searchTimer);
        window.searchTimer = setTimeout(function () {
            pagin = 1;
            loadMoreData(1, createQuery());
        }, 500);
    });
    $('#search_car_model').on('change', function () {
        pagin = 1;
        loadMoreData(1, createQuery());
    });
    $('#sort-select').on('change', function () {
        pagin = 1;
        loadMoreData(1, createQuery());
    });
</script>
@endsection
