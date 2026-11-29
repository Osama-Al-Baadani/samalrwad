<?php

namespace Database\Seeders;

use App\Models\ApiKey;
use App\Models\AppSetting;
use App\Models\Banner;
use App\Models\BrandSetting;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Faq;
use App\Models\HomeDepartment;
use App\Models\HomeSection;
use App\Models\Policy;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SamaAlrowadSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin User
        User::updateOrCreate(
            ['email' => 'admin@samaalrwad.com'],
            [
                'name'     => 'إدارة سماء الرواد',
                'password' => Hash::make('admin123'),
            ]
        );

        // 2. API Key matching frontend .env.local
        ApiKey::updateOrCreate(
            ['key' => 'ck_pPY9qYvxah9Q4T2cXzXbUNyilv0kiEL4'],
            [
                'label'       => 'Sama Alrowad Web Storefront',
                'secret_hash' => Hash::make('cs_1PiUTD2AMsdA5SJVoqKwSNW809ySwOMrvdX7Z5CQ'),
                'is_active'   => true,
            ]
        );

        // 3. App Settings
        $setting = AppSetting::current();
        $setting->update([
            'delivery_fee'            => 20.00,
            'free_shipping_threshold' => 150.00,
            'min_order_value'         => 40.00,
            'whatsapp_phone'          => '0550000000',
            'support_phone'           => '920000000',
            'support_email'           => 'info@samaalrwad.com',
            'working_hours_weekday'   => 'السبت – الخميس: 8:00 ص – 11:00 م',
            'working_hours_friday'    => 'الجمعة: 2:00 م – 11:00 م',
            'announcement_active'     => true,
            'announcement_text'       => 'شحن مجاني للطلبات فوق 150 ر.س — عروض الجملة والتجزئة على كافة المنظفات والبلاستيكيات!',
            'badge1_label'            => 'أسعار الجملة للجميع',
            'badge2_label'            => 'تشكيلة منظفات وبلاستيك متكاملة',
            'badge3_label'            => 'توصيل سريع للمنازل والمنشآت',
            'badge4_label'            => 'جودة عالية ومعتمدة 100%',
            'default_max_qty'         => 50,
            'cod_enabled'             => true,
            'cod_fee_enabled'         => false,
            'cod_fee_amount'          => 0,
        ]);

        // 4. Delivery Zones
        DeliveryZone::query()->delete();
        DeliveryZone::create([
            'name'           => 'داخل الرياض',
            'cities'         => ['الرياض'],
            'base_fee'       => 20.00,
            'free_threshold' => 150.00,
            'promo_active'   => false,
            'sort_order'     => 1,
            'is_active'      => true,
        ]);
        DeliveryZone::create([
            'name'           => 'كافة مدن المملكة',
            'cities'         => [],
            'base_fee'       => 28.00,
            'free_threshold' => 250.00,
            'promo_active'   => false,
            'sort_order'     => 2,
            'is_active'      => true,
        ]);

        // 5. Brands
        $brandsData = [
            ['name' => 'سماء الرواد (SMR)', 'name_en' => 'Sama Alrowad (SMR)', 'slug' => 'smr'],
            ['name' => 'كلوركس', 'name_en' => 'Clorox', 'slug' => 'clorox'],
            ['name' => 'ديتول', 'name_en' => 'Dettol', 'slug' => 'dettol'],
            ['name' => 'فيري', 'name_en' => 'Fairy', 'slug' => 'fairy'],
            ['name' => 'اريال', 'name_en' => 'Ariel', 'slug' => 'ariel'],
            ['name' => 'داوني', 'name_en' => 'Downy', 'slug' => 'downy'],
            ['name' => 'داك', 'name_en' => 'DAC', 'slug' => 'dac'],
            ['name' => 'سانيتا', 'name_en' => 'Sanita', 'slug' => 'sanita'],
            ['name' => 'كلينكس', 'name_en' => 'Kleenex', 'slug' => 'kleenex'],
            ['name' => 'فالكون', 'name_en' => 'Falcon', 'slug' => 'falcon'],
        ];

        $brands = [];
        foreach ($brandsData as $i => $b) {
            $brands[$b['slug']] = BrandSetting::updateOrCreate(
                ['slug' => $b['slug']],
                [
                    'name'       => $b['name'],
                    'name_en'    => $b['name_en'],
                    'is_active'  => true,
                    'sort_order' => $i + 1,
                ]
            );
        }

        // 6. Tags
        $tagWholesale = Tag::updateOrCreate(['slug' => 'wholesale'], ['name' => 'عروض الكرتون والجملة', 'name_en' => 'Carton & Wholesale']);
        $tagBestseller = Tag::updateOrCreate(['slug' => 'bestseller'], ['name' => 'الأكثر طلباً', 'name_en' => 'Best Sellers']);
        $tagEco = Tag::updateOrCreate(['slug' => 'eco-pack'], ['name' => 'عبوات التوفير', 'name_en' => 'Value Packs']);

        // 7. Categories (Detergents, Plastics, Paper, Trash Bags, Kitchen Supplies, Tools)
        $categoriesData = [
            [
                'key'         => 'detergents',
                'name'        => 'المنظفات والمطهرات',
                'name_en'     => 'Detergents & Disinfectants',
                'slug'        => 'detergents-disinfectants',
                'description' => 'مطهرات أرضيات، مبيضات، منظفات زجاج وأسطح وحمامات بتركيبات فعالة.',
                'emoji'       => '🧴',
                'children'    => [
                    ['key' => 'floor_cleaners', 'name' => 'مطهرات ومنظفات الأرضيات', 'name_en' => 'Floor Disinfectants', 'slug' => 'floor-cleaners'],
                    ['key' => 'surface_glass', 'name' => 'منظفات الأسطح والزجاج', 'name_en' => 'Surface & Glass Cleaners', 'slug' => 'surface-glass'],
                ],
            ],
            [
                'key'         => 'laundry_dish',
                'name'        => 'العناية بالغسيل والأطباق',
                'name_en'     => 'Laundry & Dishwashing',
                'slug'        => 'laundry-dishwashing',
                'description' => 'مساحيق وجل الغسيل، منعمات الأقمشة، وسوائل جلي الصحون المركزة.',
                'emoji'       => '🫧',
                'children'    => [
                    ['key' => 'laundry', 'name' => 'مساحيق ومنعمات الغسيل', 'name_en' => 'Laundry Detergents & Softeners', 'slug' => 'laundry-care'],
                    ['key' => 'dishwashing', 'name' => 'سوائل وأقراص غسيل الصحون', 'name_en' => 'Dishwashing Liquids', 'slug' => 'dishwashing'],
                ],
            ],
            [
                'key'         => 'plastics',
                'name'        => 'البلاستيكيات والعبوات',
                'name_en'     => 'Plastics & Containers',
                'slug'        => 'plastics-containers',
                'description' => 'أكواب، صحون، ملاعق، علب حفظ الطعام والميكروويف عالية الجودة.',
                'emoji'       => '🥡',
                'children'    => [
                    ['key' => 'food_containers', 'name' => 'علب حفظ الطعام والتمور', 'name_en' => 'Food Containers', 'slug' => 'food-containers'],
                    ['key' => 'cups_plates', 'name' => 'أكواب وصحون وملاعق', 'name_en' => 'Cups, Plates & Cutlery', 'slug' => 'cups-plates'],
                ],
            ],
            [
                'key'         => 'paper',
                'name'        => 'المنتجات الورقية والمناديل',
                'name_en'     => 'Paper Products & Tissues',
                'slug'        => 'paper-tissues',
                'description' => 'مناديل وجه فاخرة، رولات مطبخ فائقة الامتصاص، ومناديل حمام بالجملة.',
                'emoji'       => '🧻',
                'children'    => [],
            ],
            [
                'key'         => 'bags_wraps',
                'name'        => 'أكياس النفايات والسفرة والتغليف',
                'name_en'     => 'Trash Bags, Tablecloths & Wraps',
                'slug'        => 'bags-tablecloths-wraps',
                'description' => 'أكياس نفايات متينة بجميع المقاسات، مفارش سفرة، رول تغليف وقصدير.',
                'emoji'       => '🛍️',
                'children'    => [],
            ],
            [
                'key'         => 'cleaning_tools',
                'name'        => 'أدوات التنظيف والقفازات',
                'name_en'     => 'Cleaning Tools & Gloves',
                'slug'        => 'cleaning-tools-gloves',
                'description' => 'مماسح، مكانس، إسفنج جلي، مايكروفايبر، وقفازات حماية لليدين.',
                'emoji'       => '🧹',
                'children'    => [],
            ],
            [
                'key'         => 'wholesale_packs',
                'name'        => 'بكجات التوفير والجملة',
                'name_en'     => 'Wholesale & Value Bundles',
                'slug'        => 'wholesale-bundles',
                'description' => 'بوكسات توفير شهرية متكاملة للمنازل والمطاعم والمكاتب.',
                'emoji'       => '📦',
                'children'    => [],
            ],
        ];

        $cats = [];
        HomeDepartment::query()->delete();

        foreach ($categoriesData as $idx => $cData) {
            $parent = Category::updateOrCreate(
                ['slug' => $cData['slug']],
                [
                    'name'        => $cData['name'],
                    'name_en'     => $cData['name_en'],
                    'description' => $cData['description'],
                    'parent_id'   => null,
                    'sort_order'  => $idx + 1,
                    'is_active'   => true,
                ]
            );
            $cats[$cData['key']] = $parent;

            HomeDepartment::create([
                'category_id' => $parent->id,
                'source_type' => 'category',
                'title'       => $parent->name,
                'icon'        => $cData['emoji'],
                'sort_order'  => $idx + 1,
                'visible'     => true,
            ]);

            foreach ($cData['children'] as $cIdx => $childData) {
                $child = Category::updateOrCreate(
                    ['slug' => $childData['slug']],
                    [
                        'name'       => $childData['name'],
                        'name_en'    => $childData['name_en'],
                        'parent_id'  => $parent->id,
                        'sort_order' => $cIdx + 1,
                        'is_active'  => true,
                    ]
                );
                $cats[$childData['key']] = $child;
            }
        }

        // 8. Products with clean SVG Data-URI / Crisp Packaging Visuals or Local SVG illustrations
        $productsList = [
            // Detergents & Disinfectants
            [
                'sku'          => 'SMR-DET-101',
                'name'         => 'مطهر ومنظف أرضيات سماء الرواد برائحة الصنوبر المركز - 3 لتر',
                'name_en'      => 'Sama Alrowad Concentrated Pine Floor Disinfectant - 3L',
                'brand'        => 'smr',
                'cats'         => ['detergents', 'floor_cleaners'],
                'tags'         => [$tagBestseller->id, $tagEco->id],
                'regular'      => 28.00,
                'sale'         => 21.50,
                'featured'     => true,
                'sales'        => 340,
                'rating'       => 4.9,
                'rating_count' => 84,
                'img'          => '/products/pine-disinfectant.svg',
                'short_ar'     => 'قوة تطهير مضاعفة تقضي على 99.9% من الجراثيم مع عطر الصنوبر المنعش طويل الأمد.',
                'short_en'     => 'Double disinfecting power kills 99.9% of germs with a fresh long-lasting pine scent.',
            ],
            [
                'sku'          => 'DET-102',
                'name'         => 'سائل ديتول المطهر ومضاد البكتيريا الأصلي - عبوة توفير 2 × 1 لتر',
                'name_en'      => 'Dettol Original Antiseptic Disinfectant Liquid - Twin Pack 2x1L',
                'brand'        => 'dettol',
                'cats'         => ['detergents', 'floor_cleaners'],
                'tags'         => [$tagBestseller->id],
                'regular'      => 69.00,
                'sale'         => 54.00,
                'featured'     => true,
                'sales'        => 290,
                'rating'       => 4.8,
                'rating_count' => 62,
                'img'          => '/products/antiseptic-twin.svg',
                'short_ar'     => 'حماية موثوقة لتعقيم الأسطح والأرضيات والغسيل بتركيبة ديتول الأصلية.',
                'short_en'     => 'Trusted protection for sanitizing surfaces, floors, and laundry.',
            ],
            [
                'sku'          => 'CLR-103',
                'name'         => 'مبيض ملابس ومنظف كلوركس الأصلي - جالون 3.78 لتر',
                'name_en'      => 'Clorox Original Liquid Bleach & Cleaner - 3.78L Gallon',
                'brand'        => 'clorox',
                'cats'         => ['detergents'],
                'tags'         => [$tagEco->id],
                'regular'      => 24.00,
                'sale'         => 18.75,
                'featured'     => false,
                'sales'        => 410,
                'rating'       => 4.9,
                'rating_count' => 95,
                'img'          => '/products/bleach-gallon.svg',
                'short_ar'     => 'إزالة فورية للبقع الصعبة وتبييض ناصع مع تعقيم متكامل للمنزل.',
                'short_en'     => 'Instant stain removal, bright whitening, and complete home sanitization.',
            ],
            [
                'sku'          => 'DAC-104',
                'name'         => 'مطهر داك للأرضيات برائحة اللافندر والزهور - 3 لتر',
                'name_en'      => 'DAC Lavender & Floral Floor Disinfectant - 3L',
                'brand'        => 'dac',
                'cats'         => ['detergents', 'floor_cleaners'],
                'tags'         => [],
                'regular'      => 26.00,
                'sale'         => 19.95,
                'featured'     => false,
                'sales'        => 185,
                'rating'       => 4.7,
                'rating_count' => 41,
                'img'          => '/products/lavender-cleaner.svg',
                'short_ar'     => 'لمعان فائق للأرضيات والسيراميك مع عطر اللافندر الفواح الذي يدوم 24 ساعة.',
                'short_en'     => 'Superior shine for ceramic floors with 24-hour lavender fragrance.',
            ],
            [
                'sku'          => 'SMR-GLS-105',
                'name'         => 'بخاخ ملمع الزجاج والمرايا سماء الرواد بدون خطوط - 750 مل (عبوتان)',
                'name_en'      => 'Sama Alrowad Streak-Free Glass & Mirror Cleaner Spray - 2x750ml',
                'brand'        => 'smr',
                'cats'         => ['detergents', 'surface_glass'],
                'tags'         => [$tagEco->id],
                'regular'      => 22.00,
                'sale'         => 16.00,
                'bundle_qty'   => 2,
                'featured'     => true,
                'sales'        => 150,
                'rating'       => 4.8,
                'rating_count' => 33,
                'img'          => '/products/glass-spray.svg',
                'short_ar'     => 'لمعان كريستالي فوري للنوافذ والمرايا والأسطح الناعمة بدون ترك أي أثر.',
                'short_en'     => 'Instant crystal shine for windows, mirrors, and smooth surfaces.',
            ],

            // Laundry & Dishwashing
            [
                'sku'          => 'FRY-201',
                'name'         => 'سائل غسيل الصحون فيري بقوة الليمون الأصلي - عبوة عائلية 1.5 لتر',
                'name_en'      => 'Fairy Original Lemon Dishwashing Liquid - 1.5L Family Pack',
                'brand'        => 'fairy',
                'cats'         => ['laundry_dish', 'dishwashing'],
                'tags'         => [$tagBestseller->id],
                'regular'      => 25.00,
                'sale'         => 19.50,
                'featured'     => true,
                'sales'        => 520,
                'rating'       => 4.9,
                'rating_count' => 112,
                'img'          => '/products/dish-lemon.svg',
                'short_ar'     => 'تركيبة مركزة تذيب أصعب الدهون من أول مسحة وتدوم طويلاً.',
                'short_en'     => 'Concentrated formula cuts through tough grease effortlessly.',
            ],
            [
                'sku'          => 'ARL-202',
                'name'         => 'مسحوق غسيل اريال أوتوماتيك المركز للغسالات - كيس 7 كجم',
                'name_en'      => 'Ariel Automatic Washing Powder Detergent - 7kg Bag',
                'brand'        => 'ariel',
                'cats'         => ['laundry_dish', 'laundry'],
                'tags'         => [$tagBestseller->id, $tagEco->id],
                'regular'      => 89.00,
                'sale'         => 68.00,
                'featured'     => true,
                'sales'        => 275,
                'rating'       => 4.9,
                'rating_count' => 78,
                'img'          => '/products/laundry-powder.svg',
                'short_ar'     => 'نظافة استثنائية وإزالة للبقع المستعصية من الغسلة الأولى مع الحفاظ على الألوان.',
                'short_en'     => 'Exceptional stain removal in one wash while keeping colors vibrant.',
            ],
            [
                'sku'          => 'DWN-203',
                'name'         => 'منعم الأقمشة المركز داوني نسيم الوادي - 3 لتر',
                'name_en'      => 'Downy Valley Breeze Concentrated Fabric Softener - 3L',
                'brand'        => 'downy',
                'cats'         => ['laundry_dish', 'laundry'],
                'tags'         => [],
                'regular'      => 38.00,
                'sale'         => 29.00,
                'featured'     => false,
                'sales'        => 210,
                'rating'       => 4.8,
                'rating_count' => 54,
                'img'          => '/products/fabric-softener.svg',
                'short_ar'     => 'نعومة فائقة للملابس وانتعاش يدوم لأيام بفضل كبسولات العطر المتجددة.',
                'short_en'     => 'Ultra-softness and freshness that lasts for days.',
            ],
            [
                'sku'          => 'SMR-GEL-204',
                'name'         => 'شامبو وجل غسيل العبايات والملابس السوداء سماء الرواد - 3 لتر',
                'name_en'      => 'Sama Alrowad Abaya & Black Clothes Liquid Wash - 3L',
                'brand'        => 'smr',
                'cats'         => ['laundry_dish', 'laundry'],
                'tags'         => [$tagEco->id],
                'regular'      => 27.00,
                'sale'         => 19.00,
                'featured'     => false,
                'sales'        => 165,
                'rating'       => 4.8,
                'rating_count' => 39,
                'img'          => '/products/abaya-gel.svg',
                'short_ar'     => 'يحافظ على سواد العبايات ونعومة الأقمشة الحساسة بعطر شرقي راقٍ.',
                'short_en'     => 'Preserves deep black abaya color and delicate fabric softness.',
            ],

            // Plastics & Containers
            [
                'sku'          => 'FLC-301',
                'name'         => 'علب بلاستيك مايكروويف شفافة بغطاء محكم فالكون (750 مل) - شد 50 حبة',
                'name_en'      => 'Falcon Clear Microwave Safe Plastic Containers (750ml) - 50 Pcs',
                'brand'        => 'falcon',
                'cats'         => ['plastics', 'food_containers'],
                'tags'         => [$tagBestseller->id, $tagWholesale->id],
                'regular'      => 42.00,
                'sale'         => 33.00,
                'featured'     => true,
                'sales'        => 480,
                'rating'       => 4.9,
                'rating_count' => 91,
                'img'          => '/products/microwave-containers.svg',
                'short_ar'     => 'علب صحية آمنة للميكروويف والفريزر بغطاء محكم يمنع التسرب تماماً.',
                'short_en'     => 'BPA-free microwave and freezer safe food containers with leak-proof lids.',
            ],
            [
                'sku'          => 'SMR-PLS-302',
                'name'         => 'أكواب ورقية وبلاستيكية للمشروبات الباردة والساخنة - كرتون 1000 كوب',
                'name_en'      => 'Sama Alrowad Hot & Cold Disposable Cups - Carton of 1000 Pcs',
                'brand'        => 'smr',
                'cats'         => ['plastics', 'cups_plates'],
                'tags'         => [$tagWholesale->id, $tagBestseller->id],
                'regular'      => 115.00,
                'sale'         => 89.00,
                'featured'     => true,
                'sales'        => 310,
                'rating'       => 4.8,
                'rating_count' => 67,
                'img'          => '/products/cups-carton.svg',
                'short_ar'     => 'أكواب متينة عالية السماكة مثالية للضيافة والمكاتب والكافيهات والمناسبات.',
                'short_en'     => 'Heavy-duty disposable cups ideal for hospitality, offices, and events.',
            ],
            [
                'sku'          => 'FLC-303',
                'name'         => 'صحون بلاستيك مقسمة ومقواة للاستخدام الواحد - شد 100 صحن',
                'name_en'      => 'Heavy-Duty Divided Disposable Plastic Plates - 100 Pcs Pack',
                'brand'        => 'falcon',
                'cats'         => ['plastics', 'cups_plates'],
                'tags'         => [$tagEco->id],
                'regular'      => 34.00,
                'sale'         => 26.00,
                'featured'     => false,
                'sales'        => 230,
                'rating'       => 4.7,
                'rating_count' => 45,
                'img'          => '/products/plastic-plates.svg',
                'short_ar'     => 'صحون بلاستيك مقواة تتحمل الأطعمة الساخنة والرحلات والولائم.',
                'short_en'     => 'Sturdy disposable plates built for hot meals, picnics, and gatherings.',
            ],
            [
                'sku'          => 'SMR-PLS-304',
                'name'         => 'طقم ملاعق وشوك وسكاكين بلاستيك فاخرة مغلفة - كرتون 500 طقم',
                'name_en'      => 'Wrapped Heavy-Duty Plastic Cutlery Set - Carton of 500 Sets',
                'brand'        => 'smr',
                'cats'         => ['plastics', 'cups_plates'],
                'tags'         => [$tagWholesale->id],
                'regular'      => 95.00,
                'sale'         => 74.00,
                'featured'     => false,
                'sales'        => 190,
                'rating'       => 4.8,
                'rating_count' => 38,
                'img'          => '/products/cutlery-set.svg',
                'short_ar'     => 'طقم مائدة مغلف صحياً (ملعقة + شوكة + سكين + منديل) بجودة ممتازة للمطاعم والمناسبات.',
                'short_en'     => 'Hygienically wrapped cutlery kit (spoon, fork, knife, napkin) for events.',
            ],

            // Paper Products & Tissues
            [
                'sku'          => 'SMR-PAP-401',
                'name'         => 'مناديل وجه ناعمة سماء الرواد (500 منديل مفرد) - بالة التوفير 10 عبوات',
                'name_en'      => 'Sama Alrowad Soft Facial Tissues (500 Sheets) - 10 Boxes Bundle',
                'brand'        => 'smr',
                'cats'         => ['paper'],
                'tags'         => [$tagBestseller->id, $tagWholesale->id],
                'regular'      => 39.00,
                'sale'         => 28.50,
                'featured'     => true,
                'sales'        => 640,
                'rating'       => 4.9,
                'rating_count' => 145,
                'img'          => '/products/facial-tissues.svg',
                'short_ar'     => 'مناديل طبيعية 100% فائقة النعومة والامتصاص بتصميم أنيق يناسب كافة المجالس.',
                'short_en'     => '100% virgin pulp ultra-soft and absorbent facial tissues (10 pack).',
            ],
            [
                'sku'          => 'KLX-402',
                'name'         => 'رول مناديل مطبخ ماكسي فائقة الامتصاص كلينكس - 6 رول جامبو',
                'name_en'      => 'Kleenex Ultra Absorbent Maxi Kitchen Towel Rolls - 6 Jumbo Rolls',
                'brand'        => 'kleenex',
                'cats'         => ['paper'],
                'tags'         => [$tagEco->id],
                'regular'      => 36.00,
                'sale'         => 27.50,
                'featured'     => true,
                'sales'        => 320,
                'rating'       => 4.8,
                'rating_count' => 72,
                'img'          => '/products/kitchen-rolls.svg',
                'short_ar'     => 'سماكة مضاعفة لامتصاص الزيوت والسوائل وتجفيف الأسطح بكفاءة عالية.',
                'short_en'     => 'Double-thick sheets engineered to absorb oils and spills quickly.',
            ],

            // Trash Bags, Tablecloths & Wraps
            [
                'sku'          => 'SNT-501',
                'name'         => 'أكياس نفايات سانيتا متينة برباط إغلاق (55 جالون) - عبوة التوفير 60 كيس',
                'name_en'      => 'Sanita Heavy-Duty Tie-Handle Trash Bags (55 Gallon) - 60 Bags',
                'brand'        => 'sanita',
                'cats'         => ['bags_wraps'],
                'tags'         => [$tagBestseller->id, $tagEco->id],
                'regular'      => 44.00,
                'sale'         => 34.00,
                'featured'     => true,
                'sales'        => 410,
                'rating'       => 4.9,
                'rating_count' => 88,
                'img'          => '/products/trash-bags.svg',
                'short_ar'     => 'بلاستيك سماكة عالية مقاوم للتمزق والتسرب للأحمال الثقيلة والمطابخ.',
                'short_en'     => 'Tear- and leak-resistant thick plastic bags for heavy kitchen loads.',
            ],
            [
                'sku'          => 'SMR-BAG-502',
                'name'         => 'مفارش سفرة طعام بلاستيك سماء الرواد فاخرة - كرتون 12 رول كبير',
                'name_en'      => 'Sama Alrowad Premium Disposable Tablecloths - Carton of 12 Rolls',
                'brand'        => 'smr',
                'cats'         => ['bags_wraps'],
                'tags'         => [$tagWholesale->id],
                'regular'      => 58.00,
                'sale'         => 45.00,
                'featured'     => false,
                'sales'        => 295,
                'rating'       => 4.8,
                'rating_count' => 61,
                'img'          => '/products/table-cloths.svg',
                'short_ar'     => 'مفارش سفرة مقصوصة وجاهزة بسماكة ممتازة ونقشة عصرية للولائم والاستخدام اليومي.',
                'short_en'     => 'Pre-perforated thick plastic tablecloths for daily dining and banquets.',
            ],
            [
                'sku'          => 'FLC-503',
                'name'         => 'رول قصدير ألمنيوم فالكون متين للفرن والشوي (45 سم) - عبوة جامبو',
                'name_en'      => 'Falcon Heavy-Duty Aluminum Foil Roll (45cm) - Catering Jumbo Pack',
                'brand'        => 'falcon',
                'cats'         => ['bags_wraps'],
                'tags'         => [$tagEco->id],
                'regular'      => 49.00,
                'sale'         => 38.00,
                'featured'     => false,
                'sales'        => 240,
                'rating'       => 4.9,
                'rating_count' => 53,
                'img'          => '/products/aluminum-foil.svg',
                'short_ar'     => 'رقائق ألمنيوم شديدة التحمل لحفظ الحرارة وتغليف الصواني والشواء.',
                'short_en'     => 'Extra-strong aluminum foil for baking, grilling, and heat retention.',
            ],

            // Cleaning Tools & Wholesale Bundles
            [
                'sku'          => 'SMR-TL-601',
                'name'         => 'ممسحة أرضيات دوارة ستانلس ستيل مع دلو عصر ذكي + غيارين مايكروفايبر',
                'name_en'      => '360° Spin Mop Stainless Steel Bucket System + 2 Microfiber Heads',
                'brand'        => 'smr',
                'cats'         => ['cleaning_tools'],
                'tags'         => [$tagBestseller->id],
                'regular'      => 110.00,
                'sale'         => 79.00,
                'featured'     => true,
                'sales'        => 195,
                'rating'       => 4.8,
                'rating_count' => 49,
                'img'          => '/products/spin-mop.svg',
                'short_ar'     => 'تنظيف مريح وسريع بدون انحناء مع نظام عصر دوار 360 درجة وشعيرات فائقة الامتصاص.',
                'short_en'     => 'Effortless floor cleaning with 360-degree wringer bucket and microfiber refills.',
            ],
            [
                'sku'          => 'SMR-TL-602',
                'name'         => 'قفازات نايتريل طبية ومنزلية بدون بودرة (لون أزرق) - علبة 100 قفاز',
                'name_en'      => 'Powder-Free Blue Nitrile Cleaning & Kitchen Gloves - Box of 100',
                'brand'        => 'smr',
                'cats'         => ['cleaning_tools'],
                'tags'         => [$tagEco->id],
                'regular'      => 29.00,
                'sale'         => 21.00,
                'featured'     => false,
                'sales'        => 260,
                'rating'       => 4.8,
                'rating_count' => 44,
                'img'          => '/products/nitrile-gloves.svg',
                'short_ar'     => 'حماية مثالية لليدين أثناء التنظيف وتحضير الطعام، مرنة ومقاومة للتمزق.',
                'short_en'     => 'Durable, flexible hand protection for cleaning and food preparation.',
            ],
            [
                'sku'          => 'SMR-BOX-701',
                'name'         => 'بوكس التوفير الشهري الشامل من سماء الرواد (منظفات + بلاستيكيات + مناديل - 18 قطعة)',
                'name_en'      => 'Sama Alrowad Monthly Mega Saver Box (Detergents + Plastics + Tissues - 18 Pcs)',
                'brand'        => 'smr',
                'cats'         => ['wholesale_packs', 'detergents', 'plastics'],
                'tags'         => [$tagBestseller->id, $tagWholesale->id, $tagEco->id],
                'regular'      => 245.00,
                'sale'         => 179.00,
                'featured'     => true,
                'sales'        => 385,
                'rating'       => 5.0,
                'rating_count' => 128,
                'img'          => '/products/mega-box.svg',
                'short_ar'     => 'باقة المنزل المتكاملة لشهر كامل: مطهرات، سائل صحون، مسحوق غسيل، بالة مناديل، أكياس نفايات، مفارش سفرة، وعلب حفظ طعام مع توصيل مجاني!',
                'short_en'     => 'Complete 18-piece monthly home supply bundle with free shipping!',
            ],
        ];

        foreach ($productsList as $idx => $pData) {
            $brandModel = $brands[$pData['brand']] ?? null;
            $product = Product::updateOrCreate(
                ['sku' => $pData['sku']],
                [
                    'brand_setting_id'     => $brandModel?->id,
                    'name'                 => $pData['name'],
                    'name_en'              => $pData['name_en'],
                    'slug'                 => strtolower($pData['sku']),
                    'bundle_qty'           => $pData['bundle_qty'] ?? null,
                    'type'                 => 'simple',
                    'status'               => 'publish',
                    'published_at'         => now(),
                    'featured'             => $pData['featured'],
                    'short_description'    => $pData['short_ar'],
                    'short_description_en' => $pData['short_en'],
                    'description'          => $pData['short_ar'] . "\n\nمنتج أصلي مضمون مقدم من شركة سماء الرواد للتجارة (SMR) — خيارك الأول للمنظفات والبلاستيكيات والورقيات بالجملة والتجزئة.",
                    'description_en'       => $pData['short_en'] . "\n\n100% guaranteed quality supplied by Sama Alrowad Trading (SMR).",
                    'regular_price'        => $pData['regular'],
                    'sale_price'           => $pData['sale'],
                    'price'                => $pData['sale'],
                    'on_sale'              => true,
                    'stock_status'         => 'instock',
                    'manage_stock'         => true,
                    'stock_quantity'       => 120,
                    'average_rating'       => $pData['rating'],
                    'rating_count'         => $pData['rating_count'],
                    'total_sales'          => $pData['sales'],
                    'sort_order'           => $idx + 1,
                    'images'               => [['src' => 'http://localhost:3000' . $pData['img']]],
                ]
            );

            $catIds = array_values(array_filter(array_map(fn ($k) => $cats[$k]->id ?? null, $pData['cats'])));
            $product->categories()->sync($catIds);
            $product->tags()->sync($pData['tags']);
        }

        // 9. Home Sections
        HomeSection::query()->delete();
        HomeSection::create([
            'title'          => 'عروض الجملة وبكجات التوفير الكبرى',
            'icon'           => '📦',
            'source_type'    => 'tag',
            'source_id'      => $tagWholesale->id,
            'source_ids'     => [$tagWholesale->id],
            'visible'        => true,
            'sort_order'     => 1,
            'products_limit' => 10,
            'sort_by'        => 'popularity',
        ]);
        HomeSection::create([
            'title'          => 'المنظفات والمطهرات الأكثر مبيعاً',
            'icon'           => '🧴',
            'source_type'    => 'category',
            'source_id'      => $cats['detergents']->id,
            'source_ids'     => [$cats['detergents']->id, $cats['laundry_dish']->id],
            'visible'        => true,
            'sort_order'     => 2,
            'products_limit' => 10,
            'sort_by'        => 'popularity',
        ]);
        HomeSection::create([
            'title'          => 'البلاستيكيات والورقيات ومستلزمات المائدة',
            'icon'           => '🥡',
            'source_type'    => 'category',
            'source_id'      => $cats['plastics']->id,
            'source_ids'     => [$cats['plastics']->id, $cats['paper']->id, $cats['bags_wraps']->id],
            'visible'        => true,
            'sort_order'     => 3,
            'products_limit' => 10,
            'sort_by'        => 'popularity',
        ]);

        // 10. Banners
        Banner::query()->delete();
        Banner::create([
            'type'         => 'web_carousel',
            'title_ar'     => 'بوكس التوفير الشهري المتكامل',
            'subtitle_ar'  => 'منظفات، بلاستيكيات، ومناديل بخصم يصل إلى 30%',
            'external_url' => 'http://localhost:3000/banners/hero-clean.svg',
            'link_type'    => 'category',
            'link_value'   => (string) $cats['wholesale_packs']->id,
            'sort_order'   => 1,
            'is_active'    => true,
        ]);
        Banner::create([
            'type'         => 'web_carousel',
            'title_ar'     => 'تجهيز كامل للبلاستيكيات والورقيات',
            'subtitle_ar'  => 'أسعار الجملة للمنازل، المطاعم، والكافيهات',
            'external_url' => 'http://localhost:3000/banners/hero-plastics.svg',
            'link_type'    => 'category',
            'link_value'   => (string) $cats['plastics']->id,
            'sort_order'   => 2,
            'is_active'    => true,
        ]);

        // 11. Coupons
        Coupon::updateOrCreate(
            ['code' => 'SMR10'],
            [
                'description'    => 'خصم ترحيبي 10% من سماء الرواد للتجارة',
                'type'           => 'percent',
                'amount'         => 10,
                'minimum_amount' => 50,
                'is_active'      => true,
            ]
        );

        // 12. FAQs & Policies
        Faq::query()->delete();
        $faqs = [
            ['question' => 'هل تبيعون بسعر الجملة للأفراد والمنازل؟', 'answer' => 'نعم! في سماء الرواد للتجارة نوفر أسعار الجملة والشدّات والكراتين مباشرة للأفراد والمنازل والمنشآت بدون اشتراط سجل تجاري.'],
            ['question' => 'ما هي المنتجات المتوفرة في المتجر؟', 'answer' => 'نتخصص في كافة أنواع المنظفات والمطهرات، مساحيق الغسيل، البلاستيكيات (علب، أكواب، صحون)، الورقيات والمناديل، أكياس النفايات، ومفارش السفرة وأدوات التنظيف.'],
            ['question' => 'متى أحصل على توصيل مجاني؟', 'answer' => 'التوصيل مجاني تماماً للطلبات التي تبلغ قيمتها 150 ريالاً فأكثر داخل الرياض (و250 ريالاً لباقي مدن المملكة).'],
            ['question' => 'ما هي مدة التوصيل؟', 'answer' => 'داخل الرياض يتم التوصيل خلال أقل من 24 ساعة. وخارج الرياض عبر شركات الشحن المبردة والسريعة خلال 2 إلى 4 أيام عمل.'],
            ['question' => 'هل تتوفر طلبات خاصة للمطاعم والكافيهات والمدارس؟', 'answer' => 'بكل تأكيد، نوفر توريداً دورياً وبأسعار خاصة للكميات الكبيرة للمطاعم، الكافيهات، المكاتب، والمساجد والمدارس عبر التواصل المباشر على الواتساب.'],
            ['question' => 'ما طرق الدفع المتاحة؟', 'answer' => 'ندعم الدفع الإلكتروني الآمن عبر مدى، Apple Pay، Visa، Mastercard، بالإضافة إلى خيار الدفع عند الاستلام.'],
        ];
        foreach ($faqs as $i => $f) {
            Faq::create(array_merge($f, ['sort_order' => $i + 1, 'is_active' => true]));
        }

        Policy::query()->delete();
        Policy::create([
            'type'     => 'return',
            'title'    => 'سياسة الإرجاع والاستبدال',
            'sections' => [
                ['heading' => 'مدة الإرجاع والاستبدال', 'body' => 'يمكنك طلب إرجاع أو استبدال المنتجات خلال 7 أيام من تاريخ استلام الطلب بكل سهولة.'],
                ['heading' => 'شروط قبول الإرجاع', 'body' => "• أن يكون المنتج في عبوته وكرتونه الأصلي غير مفتوح أو مستخدم\n• إرفاق رقم الطلب أو الفاتورة الإلكترونية"],
                ['heading' => 'الاسترداد المالي', 'body' => 'تُعاد المبالغ المدفوعة إلى نفس البطاقة البنكية خلال 3 إلى 7 أيام عمل بعد استلام وفحص المنتجات المرتجعة.'],
            ],
        ]);
        Policy::create([
            'type'     => 'privacy',
            'title'    => 'سياسة الخصوصية وحماية البيانات',
            'sections' => [
                ['heading' => 'بيانات العملاء', 'body' => 'تلتزم شركة سماء الرواد للتجارة بحماية خصوصية بياناتك (الاسم، الجوال، والعنوان) واستخدامها حصرياً لتجهيز وتوصيل طلباتك.'],
                ['heading' => 'أمان المدفوعات', 'body' => 'تتم كافة عمليات الدفع الإلكتروني عبر بوابات دفع مشفرة ومعتمدة في المملكة العربية السعودية ولا يتم تخزين بيانات بطاقتك لدينا.'],
            ],
        ]);
        Policy::create([
            'type'     => 'terms',
            'title'    => 'الشروط والأحكام',
            'sections' => [
                ['heading' => 'الأنظمة المعمول بها', 'body' => 'يخضع متجر سماء الرواد للتجارة لأنظمة وزارة التجارة ونظام التجارة الإلكترونية في المملكة العربية السعودية.'],
                ['heading' => 'الأسعار والضريبة', 'body' => 'جميع الأسعار المعروضة في المتجر تشمل ضريبة القيمة المضافة (15%).'],
            ],
        ]);

        \App\Support\StorefrontCache::bump();
    }
}
