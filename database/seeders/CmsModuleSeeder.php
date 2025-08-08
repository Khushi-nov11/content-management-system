<?php

namespace Database\Seeders;

use App\Models\CmsModules;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CmsModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $contentModule = CmsModules::create([
            'name' => 'Content Management',
            'slug' => 'content-management',
            'category' => 'content management',
        ]);

        $contentModule->submodules()->createMany([
            ['name' => 'Static Pages', 'slug' => 'static-pages'],
            ['name' => 'Blog Manager', 'slug' => 'blog-manager'],
            ['name' => 'FAQ Manager', 'slug' => 'faq-manager'],
            ['name' => 'Product Pages', 'slug' => 'product-pages'],
            ['name' => 'Customize Builder', 'slug' => 'customize-builder'],

        ]);

        // Design & Layout
        $designModule = CmsModules::create([
            'name' => 'Design & Layout',
            'slug' => 'design-layout',
            'category' => 'design & layout',
        ]);

        $designModule->submodules()->createMany([
            ['name' => 'Global Design', 'slug' => 'global-design'],
            ['name' => 'Header & Footer', 'slug' => 'header-footer'],

        ]);

        // System
        $systemModule = CmsModules::create([
            'name' => 'System',
            'slug' => 'system',
            'category' => 'system',
        ]);

        $systemModule->submodules()->createMany([
            ['name' => 'Media Library', 'slug' => 'media-library'],
            ['name' => 'Form Submission', 'slug' => 'form-submission'],
            ['name' => 'Categories', 'slug' => 'categories'],
            ['name' => 'Preview & Publish', 'slug' => 'preview-publish'],
            ['name' => 'Permissions', 'slug' => 'permissions'],
            ['name' => 'Settings', 'slug' => 'settings'],


        ]);
    }

}
