<?php

use App\Http\Controllers\AboutUSController;
use App\Http\Controllers\CmsModuleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CmsSectionsController;

use App\Http\Controllers\CmsPageController;
use App\Http\Controllers\CmsSubModulesController;
use App\Http\Controllers\CommonController;
use App\Http\Controllers\CustomizeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductPageController;
use Illuminate\Support\Facades\Artisan;
use PhpParser\Node\Expr\PostDec;

Route::get('/optimize-app', function () {
    try {
        Artisan::call('config:cache');
        Artisan::call('route:cache');
        Artisan::call('view:cache');
        Artisan::call('optimize');

        return 'Optimization commands executed successfully.';
    } catch (\Exception $e) {
        return 'Error: ' . $e->getMessage();
    }
});


Route::prefix('modules')->group(function () {
    Route::get('/', [CmsModuleController::class, 'getCmsModules']);
});

Route::prefix('submodules')->group(function () {
    Route::get('/{cms_modules_id}', [CmsSubModulesController::class, 'getCmsSubmodules']);
});

Route::prefix('pages')->group(function () {
    Route::get('/get-pages', [CmsPageController::class, 'getCmsPages']);
    Route::post('/add-pages', [CmsPageController::class, 'storeCmsPages']);
    Route::patch('/update-page-status/{cms_page_id}', [CmsPageController::class, 'updatePageStatus']);
});


Route::prefix('common')->group(function () {

    // common api
    Route::get('/get-footer/{store_id}', [CommonController::class, 'getCommonFooter']);
    Route::get('/blog-hero', [CommonController::class, 'getCommonBlogNHero']);
    Route::put('/update-branding/{branding_id}', [CommonController::class, 'updateBranding']);

    Route::post('/add-newsletter', [CommonController::class, 'storeNewsletter']);
    Route::get('/get-newsletter/{store_id}', [CommonController::class, 'getNewsletter']);
    Route::put('/update-newsletter/{newsletter_id}', [CommonController::class, 'updateNewsletter']);
    Route::patch('/update-newsletter-status/{newsletter_id}', [CommonController::class, 'updateNewsletterStatus']);
    Route::get('/newsletters/{newsletter_id}', [CommonController::class, 'getNewsletterById']);
    Route::match(['get', 'post'], '/newsletter-order', [CommonController::class, 'newsletterOrder']);

    Route::post('/add-social', [CommonController::class, 'storeSocials']);
    Route::get('/get-social', [CommonController::class, 'getSocials']);
    Route::put('/update-social/{social_section_id}', [CommonController::class, 'updateSocials']);
    Route::patch('/update-social-status/{social_section_id}', [CommonController::class, 'updateSocialsStatus']);
    Route::get('/socials/{social_section_id}', [CommonController::class, 'getSocialById']);
    Route::match(['get', 'post'], '/social-order', [CommonController::class, 'socialOrder']);

    Route::post('/add-footer', [CommonController::class, 'storeFooter']);
    // Route::get('/get-footer', [CommonController::class, 'getfooter']);
    Route::put('/update-footer/{footer_section_id}', [CommonController::class, 'updateFooter']);
    Route::get('/get-footersection/{footer_section_id}', [CommonController::class, 'getFooterById']);
    Route::patch('/update-footer-status/{footer_section_id}', [CommonController::class, 'updateFooterStatus']);
    Route::match(['get', 'post'], '/footer-order', [CommonController::class, 'footerOrder']);


    Route::post('/add-footer-copyright', [CommonController::class, 'storefooterCopyright']);
    Route::get('/get-footer-copyright', [CommonController::class, 'getfooterCopyright']);
    Route::put('/update-footer-copyright/{footer_copyright_id}', [CommonController::class, 'updatefooterCopyright']);
    Route::patch('/update-footer-copyright-status/{footer_copyright_id}', [CommonController::class, 'updatefooterCopyrightStatus']);

    Route::post('/add-payment-option', [CommonController::class, 'storePaymentOption']);
    Route::get('/get-payment-option/{payment_option_id}', [CommonController::class, 'getPaymentOptionById']);
    Route::put('/update-payment-option/{payment_option_id}', [CommonController::class, 'updatePaymentOption']);
    Route::patch('/update-payment-option-status/{payment_option_id}', [CommonController::class, 'updatePaymentOptionStatus']);

    Route::post('/add-faq-category', [CommonController::class, 'storeFaqCategory']);
    Route::get('/get-faq-category/{faq_category_id}', [CommonController::class, 'getFaqCategoryById']);
    Route::put('/update-faq-category/{faq_category_id}', [CommonController::class, 'updateFaqCategory']);
    Route::patch('/update-faq-category-status/{faq_category_id}', [CommonController::class, 'updateFAqCategoryStatus']);


    Route::post('/add-blog-category', [CommonController::class, 'storeBlogCategory']);
    Route::get('/get-blog-category/{blog_category_id}', [CommonController::class, 'getBlogCategoryById']);
    Route::put('/update-blog-category/{blog_category_id}', [CommonController::class, 'updateBlogCategory']);
    Route::patch('/update-blog-category-status/{blog_category_id}', [CommonController::class, 'updateBlogCategoryStatus']);
    Route::get('/blog/{blog_category_slug}', [CommonController::class, 'getBlogsByCategorySlug']);
    Route::get('/get-blogs', [CommonController::class, 'getBlogs']);
    Route::get('/get-blog-category', [CommonController::class, 'getBlogCategory']);
    Route::delete('/destroy-blog-category/{blog_category_id}', [CommonController::class, 'destroyBlogCategory']);
    Route::delete('/destroy-blog/{blog_id}', [CommonController::class, 'destroyBlog']);
    Route::patch('/update-blog-status/{blog_id}', [CommonController::class, 'updateblogstatus']);
});


Route::prefix('home')->group(function () {

    // get Home Page All Sections
    Route::get('/get-homepage-section/{store_id}/{cms_page_id}', [HomeController::class, 'getHomePageSections']);

    Route::get('/hero-section', [HomeController::class, 'getHeroSection']);
    Route::post('/add-hero-section', [HomeController::class, 'storeHeroSection']);
    Route::patch('/update-hero-section-status/{hero_section_id}', [HomeController::class, 'updateHeroSectionStatus']);
    Route::put('/update-hero-section/{hero_section_id}', [HomeController::class, 'updateHeroSection']);
    Route::get('/get-hero-section-by-id/{hero_section_id}', [HomeController::class, 'getHeroSectionById']);
    Route::match(['get', 'post'], '/hero-order', [HomeController::class, 'heroOrder']);

    Route::get('/collection-section', [HomeController::class, 'getCollectionSection']);
    Route::post('/add-collection-section', [HomeController::class, 'storeCollectionSection']);
    Route::patch('/update-collection-section-status/{collection_section_id}', [HomeController::class, 'updateCollectionSectionStatus']);
    Route::put('/update-collection-section/{collection_section_id}', [HomeController::class, 'updateCollectionSection']);
    Route::get('/get-collection-section-by-id/{collection_section_id}', [HomeController::class, 'getCollectionSectionById']);
    Route::match(['get', 'post'], '/collection-order', [HomeController::class, 'collectionOrder']);

    Route::post('/add-dimond-icon-section', [HomeController::class, 'storeDiamondIconSection']);
    Route::get('/diamond-icon-section', [HomeController::class, 'getDiamondIconSection']);
    Route::patch('/update-diamond-icon-section-status/{diamond_icon_section_id}', [HomeController::class, 'updateDimondIconStatus']);
    Route::put('/update-diamond-icon-section/{diamond_icon_section_id}', [HomeController::class, 'updateDiamondIconSection']);
    Route::get('/get-diamond-icon-section-by-id/{diamond_icon_section_id}', [HomeController::class, 'getDiamondIconSectionById']);
    Route::match(['get', 'post'], '/diamond-order', [HomeController::class, 'DiamondOrder']);

    Route::post('/add-why-choose-section', [HomeController::class, 'storeWhyChooseSection']);
    Route::patch('/update-why-choose-section-status/{why_choose_section_id}', [HomeController::class, 'updateWhyChooseStatus']);
    Route::put('/update-why-choose-section/{why_choose_section_id}', [HomeController::class, 'updateWhyChooseSection']);
    Route::get('/get-why-choose-section/{why_choose_section_id}', [HomeController::class, 'getWhyChooseSection']);
    Route::match(['get', 'post'], '/why-choose-order', [HomeController::class, 'whyChooseOrder']);

    Route::post('/add-services', [HomeController::class, 'storeServiceSection']);
    Route::get('/get-services', [HomeController::class, 'getServiceSection']);
    Route::patch('/update-service-status/{service_section_id}', [HomeController::class, 'updateServiceStatus']);
    Route::put('/update-service-section/{service_section_id}', [HomeController::class, 'updateServiceSection']);
    Route::get('/get-service-section-by-id/{service_section_id}', [HomeController::class, 'getServiceSectionById']);
    Route::match(['get', 'post'], '/service-order', [HomeController::class, 'ServiceOrder']);

    Route::post('/add-testimonials', [HomeController::class, 'storeTestimonial']);
    Route::get('/get-testimonials', [HomeController::class, 'getTestimonialSections']);
    Route::patch('/update-testimonial-status/{testimonial_section_id}', [HomeController::class, 'updateTestimonialStatus']);
    Route::put('/update-testimonial-section/{testimonial_section_id}', [HomeController::class, 'updateTestimonial']);
    Route::get('/testimonials/{testimonial_section_id}', [HomeController::class, 'getTestimonialById']);
    Route::match(['get', 'post'], '/testimonial-order', [HomeController::class, 'TestimonialOrder']);

    Route::post('/add-banner', [HomeController::class, 'storeBannerSection']);
    Route::get('/get-banner', [HomeController::class, 'getBannerSection']);
    Route::patch('/update-banner-status/{banner_section_id}', [HomeController::class, 'updatebannerStatus']);
    Route::put('/update-banner/{banner_section_id}', [HomeController::class, 'updateBanner']);
    Route::get('/banners/{banner_section_id}', [HomeController::class, 'getBannerById']);
    Route::match(['get', 'post'], '/banner-order', [HomeController::class, 'bannerOrder']);

    Route::post('/add-lovedby', [HomeController::class, 'storeLovedBy']);
    Route::get('/get-lovedby', [HomeController::class, 'getlovedBy']);
    Route::put('/update-lovedby/{lovedBy_id}', [HomeController::class, 'updatelovedBy']);
    Route::patch('/update-lovedby-status/{lovedBy_id}', [HomeController::class, 'updateLovedByStatus']);
    Route::get('/loved-by/{lovedBy_id}', [HomeController::class, 'getLovedByById']);
    Route::match(['get', 'post'], '/lovedby-order', [HomeController::class, 'lovedByOrder']);
});

Route::prefix('about-us')->group(function () {

    Route::get('/get-about-us/{store_id}/{cms_page_id}', [AboutUSController::class, 'getAboutUsSection']);


    Route::get('/hero-section', [AboutUSController::class, 'getHeroSection']);
    Route::post('/add-hero-sections', [AboutUSController::class, 'storeHeroSection']);
    Route::patch('/update-hero-section-status/{hero_section_id}', [AboutUSController::class, 'updateHeroSectionStatus']);
    Route::put('/update-hero-section/{hero_section_id}', [AboutUSController::class, 'updateHeroSection']);
    Route::get('/get-hero-section-by-id/{hero_section_id}', [AboutUSController::class, 'getHeroSectionById']);
    Route::match(['get', 'post'], '/hero-order', [AboutUSController::class, 'heroOrder']);


    Route::post('/add-banner', [AboutUSController::class, 'storeBannerSection']);
    Route::patch('/update-banner-status/{banner_section_id}', [AboutUSController::class, 'updatebannerStatus']);
    Route::put('/update-banner/{banner_section_id}', [AboutUSController::class, 'updateBanner']);
    Route::get('/banners/{banner_section_id}', [AboutUSController::class, 'getBannerById']);
    Route::match(['get', 'post'], '/about-us-banner-order', [AboutUSController::class, 'bannerOrder']);


    Route::post('/add-explore', [AboutUSController::class, 'storeExploreSection']);
    Route::patch('/update-explore-status/{explore_section_id}', [AboutUSController::class, 'updateExploreStatus']);
    Route::put('/update-explore/{explore_section_id}', [AboutUSController::class, 'updateExplore']);
    Route::get('/explore/{explore_section_id}', [AboutUSController::class, 'getExploreById']);
    Route::match(['get', 'post'], '/explore-order', [AboutUSController::class, 'ExploreOrder']);

    Route::post('/add-services', [AboutUSController::class, 'storeServiceSection']);
    Route::get('/get-services', [AboutUSController::class, 'getServiceSection']);
    Route::patch('/update-service-status/{service_section_id}', [AboutUSController::class, 'updateServiceStatus']);
    Route::put('/update-service-section/{service_section_id}', [AboutUSController::class, 'updateServiceSection']);
    Route::get('/get-service-section-by-id/{service_section_id}', [AboutUSController::class, 'getServiceSectionById']);
    Route::match(['get', 'post'], '/service-order', [AboutUSController::class, 'ServiceOrder']);

    Route::post('/add-testimonials', [AboutUSController::class, 'storeTestimonial']);
    Route::get('/get-testimonials', [AboutUSController::class, 'getTestimonialSections']);
    Route::patch('/update-testimonial-status/{testimonial_section_id}', [AboutUSController::class, 'updateTestimonialStatus']);
    Route::put('/update-testimonial-section/{testimonial_section_id}', [AboutUSController::class, 'updateTestimonial']);
    Route::get('/testimonials/{testimonial_section_id}', [AboutUSController::class, 'getTestimonialById']);
    Route::match(['get', 'post'], '/testimonial-order', [AboutUSController::class, 'TestimonialOrder']);
});

Route::prefix('customize')->group(function () {


    Route::get('/get-customize/{store_id}/{cms_page_id}', [CustomizeController::class, 'getCuctomizePage']);

    Route::get('/hero-section', [CustomizeController::class, 'getHeroSection']);
    Route::post('/add-hero-section', [CustomizeController::class, 'storeHeroSection']);
    Route::patch('/update-hero-section-status/{hero_section_id}', [CustomizeController::class, 'updateHeroSectionStatus']);
    Route::put('/update-hero-section/{hero_section_id}', [CustomizeController::class, 'updateHeroSection']);
    Route::get('/get-hero-section-by-id/{hero_section_id}', [CustomizeController::class, 'getHeroSectionById']);
    Route::match(['get', 'post'], '/hero-order', [CustomizeController::class, 'heroOrder']);


    Route::get('/collection-section', [CustomizeController::class, 'getCollectionSection']);
    Route::post('/add-collection-section', [CustomizeController::class, 'storeCollectionSection']);
    Route::patch('/update-collection-section-status/{collection_section_id}', [CustomizeController::class, 'updateCollectionSectionStatus']);
    Route::put('/update-collection-section/{collection_section_id}', [CustomizeController::class, 'updateCollectionSection']);
    Route::get('/get-collection-section-by-id/{collection_section_id}', [CustomizeController::class, 'getCollectionSectionById']);
    Route::match(['get', 'post'], '/collection-order', [CustomizeController::class, 'collectionOrder']);

    Route::post('/add-services', [CustomizeController::class, 'storeServiceSection']);
    Route::get('/get-services', [CustomizeController::class, 'getServiceSection']);
    Route::patch('/update-service-status/{service_section_id}', [CustomizeController::class, 'updateServiceStatus']);
    Route::put('/update-service-section/{service_section_id}', [CustomizeController::class, 'updateServiceSection']);
    Route::get('/get-service-section-by-id/{service_section_id}', [CustomizeController::class, 'getServiceSectionById']);
    Route::match(['get', 'post'], '/service-order', [CustomizeController::class, 'ServiceOrder']);


    Route::post('/add-dimond-icon-section', [CustomizeController::class, 'storeDiamondIconSection']);
    Route::get('/diamond-icon-section', [CustomizeController::class, 'getDiamondIconSection']);
    Route::patch('/update-diamond-icon-section-status/{diamond_icon_section_id}', [CustomizeController::class, 'updateDimondIconStatus']);
    Route::put('/update-diamond-icon-section/{diamond_icon_section_id}', [CustomizeController::class, 'updateDiamondIconSection']);
    Route::get('/get-diamond-icon-section-by-id/{diamond_icon_section_id}', [CustomizeController::class, 'getDiamondIconSectionById']);
    Route::match(['get', 'post'], '/diamond-order', [CustomizeController::class, 'DiamondOrder']);

    Route::post('/add-banner', [CustomizeController::class, 'storeBannerSection']);
    Route::get('/get-banner', [CustomizeController::class, 'getBannerSection']);
    Route::patch('/update-banner-status/{banner_section_id}', [CustomizeController::class, 'updatebannerStatus']);
    Route::put('/update-banner/{banner_section_id}', [CustomizeController::class, 'updateBanner']);
    Route::get('/banners/{banner_section_id}', [CustomizeController::class, 'getBannerById']);
    Route::match(['get', 'post'], '/banner-order', [CustomizeController::class, 'bannerOrder']);
});

Route::prefix('productpage')->group(function () {

    Route::post('/add-category-hero', [ProductPageController::class, 'storeCategoryHero']);
    Route::get('/get-category-hero/{store_id}/{category_id}', [ProductPageController::class, 'getCategoryHero']);
    Route::patch('/update-category-hero-status/{category_id}', [ProductPageController::class, 'updateStatus']);
});
