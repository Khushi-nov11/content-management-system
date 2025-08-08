<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;



class CmsPages extends Model
{
    protected $fillable = [
        'cms_submodule_id',
        'store_id',
        'title',
        'slug',
        'status',
    ];
    public function submodule()
    {
        return $this->belongsTo(CmsSubModules::class , 'cms_submodule_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');;
    }

    public function heroSection()
    {
        return $this->hasMany(HeroSection::class, 'cms_page_id');
    }

    public function collectionSection()
    {
        return $this->hasMany(CollectionSection::class, 'cms_page_id');
    }

    public function diamondIconShape()
    {
        return $this->hasMany(DiamondIconSection::class, 'cms_page_id');
    }

    public function whyChooseSection()
    {
        return $this->hasMany(WhyChooseSection::class, 'cms_page_id');
    }

    public function serviceSection()
    {
        return $this->hasMany(ServiceSection::class, 'cms_page_id');
    }

    public function testimonialSection()
    {
        return $this->hasMany(TestimonialSection::class, 'cms_page_id');
    }


    public function bannerSection()
    {
        return $this->hasMany(BannerSection::class, 'cms_page_id');
    }


    public function lovedBySection()
    {
        return $this->hasMany(LovedBySection::class, 'cms_page_id');
    }

    public function newsLetterSection()
    {
        return $this->hasMany(Newsletter::class, 'store_id');
    }

    public function socialSection()
    {
        return $this->hasMany(SocialSection::class, 'store_id');
    }

    public function footerSection()
    {
        return $this->hasMany(FooterSections::class, 'store_id');
    }

    public function FooterCopyright()
    {
        return $this->hasMany(FooterCopyright::class, 'store_id');
    }

    public function explore()
    {
        return $this->hasMany(ExploreSection::class, 'cms_page_id');
    }

    public function realStories()
    {
        return $this->hasMany(RealStories::class, 'cms_page_id');
    }

    public function paymentOption()
    {
        return $this->hasMany(PaymentOption::class, 'store_id');
    }

    public function blogCategory()
    {
        return $this->hasMany(BlogCategory::class, 'store_id');
    }
}
