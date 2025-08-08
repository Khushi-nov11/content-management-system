<?php

namespace App\Http\Controllers;

use App\Helpers\FileUploadHelper;
use App\Models\BannerSection;
use App\Models\CmsPages;
use App\Models\ExploreSection;
use App\Models\HeroSection;
use App\Models\ServiceItems;
use App\Models\ServiceSection;
use App\Models\TestimonialItems;
use App\Models\TestimonialSection;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AboutUSController
{


    public function getAboutUsSection($storeId, $cmsPageId)
    {
        // 1. Fetch the CMS page with all relationships
        $cmsPage = CmsPages::with([
            'heroSection',
            'explore',
            'serviceSection' => function ($q) {
                $q->with('serviceItems');
            },
            'testimonialSection' => function ($q) {
                $q->with('Testimonialitems');
            },
            'bannerSection',
        ])
            ->where('store_id', $storeId)
            ->where('id', $cmsPageId)
            ->first();

        if (!$cmsPage) {
            return response()->json([
                'status' => false,
                'message' => 'No CMS page found.',
            ], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Home Page All Sections',
            'data' => $cmsPage,
        ], 200);
    }


    private function normalizeOrder(string $modelClass, $storeId, $cmsPageId): void
    {
        $sections = $modelClass::where('store_id', $storeId)
            ->where('cms_page_id', $cmsPageId)
            ->orderBy('display_order')
            ->get();

        foreach ($sections as $index => $section) {
            $section->update(['display_order' => $index]);
        }
    }


    // Hero Section

    public function storeHeroSection(Request $request)
    {
        try {
            $slug = $request->input('slug');

            // Base validation rules
            $baseRules = [
                'slug' => 'required|in:blog,cmspage',
                'store_id' => 'required|exists:stores,id',
                'section_title' => 'nullable|string',
                'title' => 'nullable|string',
                'subtitle' => 'nullable|string',
                'file' => 'nullable|array',
                'file.*' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|url',
                'buttons.*.button_hover_color' => 'nullable|string',
            ];

          
            if ($slug === 'cmspage') {
                $baseRules['cms_page_id'] = 'required|exists:cms_pages,id';
            }

            $validator = Validator::make($request->all(), $baseRules);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }


            if ($slug === 'blog' && $request->has('cms_page_id')) {
                return response()->json([
                    'status' => false,
                    'errors' => [
                        'cms_page_id' => ['cms_page_id must not be provided when slug is "blog".']
                    ]
                ], 422);
            }

            // ✅ Handle file upload
            $filePath = null;
            $fileType = null;

            if ($request->filled('file')) {
                $uploadedFiles = FileUploadHelper::handleFileUpload($request, 'file', 'hero/files', false);
                if (!empty($uploadedFiles) && isset($uploadedFiles[0]['path'])) {
                    $filePath = $uploadedFiles[0]['path'];
                    $fileType = $uploadedFiles[0]['type'];
                }
            }

            // ✅ Create Hero Section
            $heroSection = HeroSection::create([
                'store_id' => $request->store_id,
                'cms_page_id' => $slug === 'cmspage' ? $request->cms_page_id : null,
                'section_title' => $request->section_title,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'file' => $filePath,
                'file_type' => $fileType,
                'is_active' => $request->is_active ?? false,
                'display_order' => $request->display_order ?? 0,
                'buttons' => $request->buttons,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Hero section created successfully.',
                'data' => $heroSection,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create hero section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function updateHeroSectionStatus(Request $request, $hero_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',

            ]);

            $heroSection = HeroSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $hero_section_id)
                ->firstOrFail();

            $heroSection->is_active = $heroSection->is_active ? 0 : 1;
            $heroSection->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Hero section status updated successfully.',
                'data' => $heroSection,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Hero section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateHeroSection(Request $request, $hero_section_id)
    {
        try {
            $heroSection = HeroSection::findOrFail($hero_section_id);

            $slug = $request->input('slug');

            $rules = [
                'store_id' => 'required|exists:stores,id',
                'section_title' => 'nullable|string',
                'title' => 'nullable|string',
                'subtitle' => 'nullable|string',
                'file' => 'nullable|array',
                'file.*' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|url',
                'buttons.*.button_hover_color' => 'nullable|string',
                'slug' => 'nullable|in:blog,cmspage',
            ];

            // Add conditional rule for cms_page_id based on slug
            $rules['cms_page_id'] = [
                Rule::requiredIf($slug === 'cmspage'),
                Rule::prohibitedIf($slug === 'blog'),
                'nullable',
                'exists:cms_pages,id'
            ];

            $validator = Validator::make($request->all(), $rules, [
                'cms_page_id.required' => 'cms_page_id is required when slug is "cmspage".',
                'cms_page_id.prohibited' => 'cms_page_id must not be provided when slug is "blog".',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            // Handle file upload
            $fileArray = $heroSection->file;
            $fileType = $heroSection->file_type;

            if ($request->filled('file') && is_array($request->file)) {
                $uploadedFiles = FileUploadHelper::handleFileUpload($request, 'file', 'hero/files', false);

                if (!empty($uploadedFiles)) {
                    $fileArray = [];
                    foreach ($uploadedFiles as $file) {
                        if (isset($file['path'], $file['type'])) {
                            $fileArray[] = [
                                'path' => $file['path'],
                                'type' => $file['type'],
                            ];
                        }
                    }
                    $fileType = $uploadedFiles[0]['type'] ?? null;
                }
            }

            $heroSection->update([
                'store_id' => $request->store_id,
                'cms_page_id' => $slug === 'cmspage' ? $request->cms_page_id : null,
                'section_title' => $request->section_title,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'file' => $fileArray,
                'file_type' => $fileType,
                'is_active' => $request->is_active ?? $heroSection->is_active,
                'display_order' => $request->display_order ?? $heroSection->display_order ?? 0,
                'buttons' => $request->buttons,
            ]);

            // Normalize file output for frontend
            $heroSection->file = is_array($heroSection->file)
                ? ($heroSection->file[0]['path'] ?? null)
                : $heroSection->file;

            return response()->json([
                'status' => true,
                'message' => 'Hero section updated successfully.',
                'data' => $heroSection,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update hero section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function getHeroSectionById(Request $request, $hero_section_id)
    {
        $validator = Validator::make($request->all(), [
            'slug' => ['nullable', Rule::in(['blog', 'cmspage'])],
            'store_id' => ['required', 'exists:stores,id'],
            'cms_page_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('slug') === 'cmspage'),
                Rule::prohibitedIf(fn () => $request->input('slug') === 'blog'),
                'exists:cms_pages,id',
            ],
            'cms_page_slug' => ['nullable', 'string'], // Optional for both
        ], [
            'slug.in' => 'The slug must be either "blog" or "cmspage".',
            'cms_page_id.required' => 'cms_page_id is required when slug is "cmspage".',
            'cms_page_id.prohibited' => 'cms_page_id must not be provided when slug is "blog".',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $slug = $request->input('slug');

        $query = HeroSection::where('id', $hero_section_id)
            ->where('store_id', $request->store_id);

        if ($slug === 'cmspage') {
            $query->where('cms_page_id', $request->cms_page_id);
        } else {
            $query->whereNull('cms_page_id');
        }

        $heroSection = $query->first();

        if (!$heroSection) {
            return response()->json([
                'status' => false,
                'message' => 'Hero section not found.'
            ], 404);
        }

        // Normalize file field
        if (is_string($heroSection->file)) {
            $heroSection->file = [[
                'path' => $heroSection->file,
                'type' => $heroSection->file_type ?? pathinfo($heroSection->file, PATHINFO_EXTENSION),
            ]];
        } elseif (is_array($heroSection->file)) {
            $heroSection->file = collect($heroSection->file)->filter()->map(function ($item) {
                if (!is_array($item) || !isset($item['path'], $item['type'])) {
                    return null;
                }
                return [
                    'path' => $item['path'],
                    'type' => $item['type'],
                ];
            })->filter()->values();
        } else {
            $heroSection->file = [];
        }

        return response()->json([
            'status' => true,
            'data' => $heroSection
        ]);
    }




    // updateOrder And Get  For Hero Section

    public function heroOrder(Request $request)
    {
        // Common validation
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // Check if it's an update request
        if ($request->isMethod('post') && $request->has(['hero_section_id', 'direction'])) {
            $request->validate([
                'hero_section_id' => 'required|exists:hero_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize order
            $this->normalizeOrder(HeroSection::class, $request->store_id, $request->cms_page_id);


            // Get current section
            $current = HeroSection::where('id', $request->hero_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Get sibling to swap with
            $sibling = HeroSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', '!=', $current->id)
                ->when($request->direction === 'up', function ($query) use ($current) {
                    return $query->where('display_order', '<', $current->display_order)
                        ->orderBy('display_order', 'desc');
                })
                ->when($request->direction === 'down', function ($query) use ($current) {
                    return $query->where('display_order', '>', $current->display_order)
                        ->orderBy('display_order', 'asc');
                })
                ->first();

            if (!$sibling) {
                return response()->json(['status' => false, 'message' => 'No section to swap with.']);
            }

            // Swap display_order
            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];

            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Section Order updated successfully.']);
        }

        // Otherwise, treat it as a GET operation
        $sections = HeroSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'section_title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }
    // Exaplore Section
    public function storeExploreSection(Request $request)
    {
        try {
            $validated = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'file' => 'nullable',
                'title' => 'nullable|string',
                'description' => 'nullable|string',
                'quote' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_hover_color' => 'nullable|string',
                'display_order' => 'nullable|string|min:0'
            ]);

            if ($validated->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validated->errors(),
                ]);
            }

            $filePath = null;
            $fileType = null;

            if ($request->has('file')) {
                $input = $request->file;

                // Handle base64 file
                if (is_string($input) && preg_match('/^data:(.*?);base64,/', $input)) {
                    $filePath = FileUploadHelper::uploadBase64File($input, 'explore/files');
                    $fileType = pathinfo($filePath, PATHINFO_EXTENSION);
                }

                // Handle standard uploaded file
                if ($input instanceof \Illuminate\Http\UploadedFile && $input->isValid()) {
                    $tempRequest = new \Illuminate\Http\Request();
                    $tempRequest->files->set('file', $input);
                    $filePath = FileUploadHelper::uploadFile($tempRequest, 'file', 'explore/files');
                    $fileType = $input->getClientOriginalExtension();
                }
            }

            $explore = ExploreSection::create([
                'store_id' => $request->store_id,
                'cms_page_id' => $request->cms_page_id,
                'file' => $filePath ? FileUploadHelper::getFileUrl($filePath) : null,
                'file_type' => $fileType,
                'title' => $request->title,
                'description' => $request->description,
                'quote' => $request->quote,
                'buttons' => $request->buttons,
                'display_order' => $request->display_order ?? 0,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Explore Section created successfully.',
                'data' => $explore
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create Explore Section',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function updateExploreStatus(Request $request, $explore_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'

            ]);

            $explore = ExploreSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $explore_section_id)
                ->firstOrFail();

            $explore->is_active = $explore->is_active ? 0 : 1;
            $explore->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Explore section status updated successfully.',
                'data' => $explore,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Explore section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function updateExplore(Request $request, $explore_section_id)
    {
        try {
            $explore = ExploreSection::find($explore_section_id);

            if (!$explore) {
                return response()->json([
                    'status' => false,
                    'message' => 'Explore Section not found.'
                ], 404);
            }

            $validated = Validator::make($request->all(), [
                'store_id' => 'sometimes|exists:stores,id',
                'cms_page_id' => 'sometimes|exists:cms_pages,id',
                'file' => 'nullable',
                'title' => 'nullable|string',
                'description' => 'nullable|string',
                'quote' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_hover_color' => 'nullable|string',
                'display_order' => 'nullable|string|min:0'
            ]);

            if ($validated->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validated->errors(),
                ]);
            }

            // Default fallback to existing file values
            $filePath = $explore->file;
            $fileType = $explore->file_type;

            if ($request->has('file')) {
                $input = $request->file;

                // If file is null explicitly, do NOT change existing file
                if (!is_null($input)) {
                    // If base64 string
                    if (is_string($input) && preg_match('/^data:(.*?);base64,/', $input)) {
                        $uploadedPath = FileUploadHelper::uploadBase64File($input, 'explore/files');
                        $filePath = FileUploadHelper::getFileUrl($uploadedPath); // Full domain URL
                        $fileType = pathinfo($uploadedPath, PATHINFO_EXTENSION);
                    }

                    // If uploaded file
                    if ($input instanceof \Illuminate\Http\UploadedFile && $input->isValid()) {
                        $tempRequest = new \Illuminate\Http\Request();
                        $tempRequest->files->set('file', $input);
                        $uploadedPath = FileUploadHelper::uploadFile($tempRequest, 'file', 'explore/files');
                        $filePath = FileUploadHelper::getFileUrl($uploadedPath); // Full domain URL
                        $fileType = $input->getClientOriginalExtension();
                    }
                }
            }


            // $explore->update([

            //     'store_id' => $request->store_id ?? $explore->store_id,
            //     'cms_page_id' => $request->cms_page_id ?? $explore->cms_page_id,
            //     'file' => $filePath,
            //     'file_type' => $fileType,
            //     'title' => $request->title ?? $explore->title,
            //     'description' => $request->description ?? $explore->description,
            //     'quote' => $request->quote ?? $explore->quote,
            //     'buttons' => $request->buttons ?? $explore->buttons,
            //     'display_order' => $request->display_order ?? $explore->display_order,
            // ]);
            $explore->update([
                'store_id' => $request->has('store_id') ? $request->store_id : $explore->store_id,
                'cms_page_id' => $request->has('cms_page_id') ? $request->cms_page_id : $explore->cms_page_id,
                'file' => $filePath,
                'file_type' => $fileType,
                'title' => $request->has('title') ? $request->title : $explore->title,
                'description' => $request->has('description') ? $request->description : $explore->description,
                'quote' => $request->has('quote') ? $request->quote : $explore->quote,
                'buttons' => $request->has('buttons') ? $request->buttons : $explore->buttons,
                'display_order' => $request->has('display_order') ? $request->display_order : $explore->display_order,
            ]);




            return response()->json([
                'status' => true,
                'message' => 'Explore Section updated successfully.',
                'data' => $explore
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update Explore Section',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getExploreById(Request $request, $explore_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $explore = ExploreSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $explore_section_id)
                ->first();

            if (!$explore) {
                return response()->json([
                    'status' => false,
                    'message' => 'Explore section not found.',
                ], 404);
            }
            return response()->json([
                'status' => true,
                'data' => $explore,
                'message' => 'Explore section retrieved successfully.',
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve Explore section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Explore display_order
    public function ExploreOrder(Request $request)
    {

        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);


        if ($request->isMethod('post') && $request->has(['explore_section_id', 'direction'])) {
            $request->validate([
                'explore_section_id' => 'required|exists:explore_sections,id',
                'direction' => 'required|in:up,down',
            ]);


            $this->normalizeOrder(ExploreSection::class, $request->store_id, $request->cms_page_id);


            $current = ExploreSection::where('id', $request->explore_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }


            $sibling = ExploreSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', '!=', $current->id)
                ->when($request->direction === 'up', function ($query) use ($current) {
                    return $query->where('display_order', '<', $current->display_order)
                        ->orderBy('display_order', 'desc');
                })
                ->when($request->direction === 'down', function ($query) use ($current) {
                    return $query->where('display_order', '>', $current->display_order)
                        ->orderBy('display_order', 'asc');
                })
                ->first();

            if (!$sibling) {
                return response()->json(['status' => false, 'message' => 'No section to swap with.']);
            }

            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];

            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Display order updated successfully.']);
        }


        $sections = ExploreSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id',  'title', 'description',  'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }

    // Service Section

    public function storeServiceSection(Request $request)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'service_section_id' => 'nullable|exists:service_sections,id',
                'store_id' => 'required_without:service_section_id|exists:stores,id',
                'cms_page_id' => 'required_without:service_section_id|exists:cms_pages,id',
                'section_title' => 'nullable|string',
                'headtitle' => 'nullable|string',
                'description' => 'nullable|string',
                'display_order' => 'nullable|string|min:0',
                'service_items' => 'nullable|array',
                'service_items.*.title' => 'required_with:service_items|string',
                'service_items.*.service_description' => 'nullable|string',
                'service_items.*.image' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $section = $request->filled('service_section_id')
                ? ServiceSection::findOrFail($request->service_section_id)
                : ServiceSection::create([
                    'store_id' => $request->store_id,
                    'cms_page_id' => $request->cms_page_id,
                    'section_title' => $request->section_title,
                    'headtitle' => $request->headtitle,
                    'description' => $request->description,
                    'display_order' => $request->display_order ?? 0,
                    'is_active' => true,
                ]);

            if ($request->has('service_items')) {
                $itemsData = [];

                foreach ($request->service_items as $item) {
                    $imagePath = null;

                    if (!empty($item['image']) && str_starts_with($item['image'], 'data:')) {
                        $imagePath = FileUploadHelper::uploadBase64File($item['image'], 'service/images');
                    }

                    $itemsData[] = [
                        'service_section_id' => $section->id,
                        'title' => $item['title'],
                        'service_description' => $item['service_description'] ?? null,
                        'image' => FileUploadHelper::getFileUrl($imagePath) ?? $imagePath,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                ServiceItems::insert($itemsData);
            }

            DB::commit();
            $section->load('serviceItems');

            return response()->json([
                'status' => true,
                'message' => $request->filled('service_section_id')
                    ? 'Service items added to existing section.'
                    : 'Service section with items created successfully.',
                'data' => $section,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Operation failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function updateServiceStatus(Request $request, $service_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'

            ]);

            $services = ServiceSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $service_section_id)
                ->firstOrFail();

            $services->is_active = $services->is_active ? 0 : 1;
            $services->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Services section status updated successfully.',
                'data' => $services,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Services section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function updateServiceSection(Request $request, $service_section_id)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'section_title' => 'nullable|string',
                'headtitle' => 'nullable|string',
                'description' => 'nullable|string',
                'display_order' => 'nullable|string|min:0',

                'service_items' => 'nullable|array|min:1',
                'service_items.*.id' => 'required|exists:service_items,id',
                'service_items.*.title' => 'nullable|string',
                'service_items.*.service_description' => 'nullable|string',
                'service_items.*.image' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $section = ServiceSection::where('id', $service_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$section) {
                return response()->json([
                    'status' => false,
                    'message' => 'Service section not found for the given store and CMS page.',
                ], 404);
            }

            $section->update(array_filter([
                'section_title' => $request->section_title,
                'headtitle' => $request->headtitle,
                'description' => $request->description,
                'display_order' => $request->display_order,
            ]));

            if ($request->has('service_items')) {
                // foreach ($request->service_items as $item) {
                //     $existing = ServiceItems::where('id', $item['id'])
                //         ->where('service_section_id', $section->id)
                //         ->first();

                //     if ($existing) {
                //         $imagePath = $existing->image;

                //         if (!empty($item['image']) && str_starts_with($item['image'], 'data:')) {
                //             $imagePath = FileUploadHelper::uploadBase64File($item('image'), 'service/images');
                //         }

                //         $existing->update([
                //             'title' => $item['title'],
                //             'service_description' => $item['service_description'] ?? $existing->service_description,
                //             'image' => $item('image') ? FileUploadHelper::getFileUrl($imagePath) ?? null : $existing->image,
                //         ]);
                //     }
                // }
                foreach ($request->service_items as $item) {
                    $existing = ServiceItems::where('id', $item['id'])
                        ->where('service_section_id', $section->id)
                        ->first();

                    if ($existing) {
                        $imagePath = $existing->image;

                        if (!empty($item['image']) && str_starts_with($item['image'], 'data:')) {
                            $imagePath = FileUploadHelper::uploadBase64File($item['image'], 'service/images');
                        }

                        $existing->update([
                            'title' => $item['title'],
                            'service_description' => $item['service_description'] ?? $existing->service_description,
                            'image' => !empty($item['image']) && str_starts_with($item['image'], 'data:')
                                ? FileUploadHelper::getFileUrl($imagePath) ?? null
                                : $existing->image,

                        ]);
                    }
                }
            }

            DB::commit();

            $section->load('serviceItems');

            return response()->json([
                'status' => true,
                'message' => 'Service section and items updated successfully.',
                'data' => $section,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Update failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function getServiceSectionById(Request $request, $service_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $service = ServiceSection::where('id', $service_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->with('serviceItems')
                ->get();

            if ($service->isEmpty()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Service section not found.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $service,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve service section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function ServiceOrder(Request $request)
    {

        // dd($request->all());
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        if ($request->isMethod('post') && $request->has(['service_section_id', 'direction'])) {
            $request->validate([
                'service_section_id' => 'required|exists:service_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            $this->normalizeOrder(ServiceSection::class, $request->store_id, $request->cms_page_id);

            $current = ServiceSection::where('id', $request->service_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            $sibling = ServiceSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', '!=', $current->id)
                ->when($request->direction === 'up', function ($query) use ($current) {
                    return $query->where('display_order', '<', $current->display_order)
                        ->orderBy('display_order', 'desc');
                })
                ->when($request->direction === 'down', function ($query) use ($current) {
                    return $query->where('display_order', '>', $current->display_order)
                        ->orderBy('display_order', 'asc');
                })
                ->first();

            if (!$sibling) {
                return response()->json(['status' => false, 'message' => 'No section to swap with.']);
            }

            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];

            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Service section updated successfully.']);
        }

        $sections = ServiceSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'headtitle', 'description', 'section_title', 'title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }




    // Testimonal Section



    public function storeTestimonial(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'testimonial_section_id' => ['nullable', 'exists:testimonial_sections,id'],
                'store_id'       => 'required|exists:stores,id',
                'cms_page_id'    => 'required|exists:cms_pages,id',
                'title'          => ['required_without:testimonial_section_id', 'string', 'max:255'],
                'description'    => 'nullable|string',
                'display_order'  => 'nullable|string|min:0',
                'items'          => 'nullable|array',
                'items.*.author_name'     => 'nullable|string',
                'items.*.author_position' => 'nullable|string',
                'items.*.review'          => 'nullable|string',
                'items.*.image'           => 'nullable|string|sometimes',
                'items.*.display_order'   => 'nullable|string|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }


            if (!empty($request['testimonial_section_id'])) {
                $testimonial = TestimonialSection::findOrFail($request['testimonial_section_id']);
            } else {
                $testimonial = TestimonialSection::create([
                    'store_id'     => $request->store_id,
                    'cms_page_id'  => $request->cms_page_id,
                    'title'        => $request->title,
                    'description'  => $request->description ?? null,
                    'display_order' => $request->display_order ?? 0,
                    'is_active'    => $request->is_active ?? true,
                ]);
            }

            $items = [];

            if (!empty($request->items) && is_array($request->items)) {
                foreach ($request->items as $itemData) {
                    $uploadedFiles = [];

                    // Handle file upload
                    if (!empty($itemData['image'])) {
                        if ($itemData['image'] instanceof \Illuminate\Http\UploadedFile) {
                            $tempRequest = new Request(['image' => $itemData['image']]);
                            $uploadedFiles = FileUploadHelper::handleFileUpload(
                                $tempRequest,
                                'image',
                                'testimonial/images'
                            );
                        } elseif (is_string($itemData['image']) && preg_match('/^data:(.*?);base64,/', $itemData['image'])) {
                            $uploaded = FileUploadHelper::uploadBase64File($itemData['image'], 'testimonial/images');
                            if ($uploaded) {
                                $uploadedFiles[] = [
                                    'path' => $uploaded,
                                    'url'  => FileUploadHelper::getFileUrl($uploaded),
                                    'type' => pathinfo($uploaded, PATHINFO_EXTENSION),
                                    'mime' => explode(';', explode(':', $itemData['image'])[1])[0] ?? null,
                                ];
                            } else {
                                throw new \Exception("Base64 upload failed for item: " . ($itemData['author_name'] ?? 'unknown'));
                            }
                        }
                    }

                    $imagePaths = collect($uploadedFiles)->pluck('path')->toArray();
                    $imageTypes = collect($uploadedFiles)->pluck('type')->toArray();
                    $imageUrls  = collect($uploadedFiles)->pluck('url')->toArray();

                    $item = TestimonialItems::create([
                        'testimonial_section_id' => $testimonial->id,
                        'author_name'     => $itemData['author_name'] ?? null,
                        'author_position' => $itemData['author_position'] ?? null,
                        'image'           => $imageUrls[0] ?? null,
                        'review'          => $itemData['review'] ?? null,
                        'image_type'      => $imageTypes[0] ?? null,
                        'display_order'   => $itemData['display_order'] ?? 0,
                        'is_active'       => $itemData['is_active'] ?? true,
                    ]);

                    $items[] = [
                        'id'                    => $item->id,
                        'testimonial_section_id' => $item->testimonial_section_id,
                        'author_name'           => $item->author_name,
                        'author_position'       => $item->author_position,
                        'image_type'            => $item->image_type,
                        'image'                 => $item->image,
                        'review'                => $item->review,
                        'display_order'         => $item->display_order,
                    ];
                }
            }

            return response()->json([
                'status'  => true,
                'message' => 'Testimonial created successfully.',
                'data'    => [
                    'testimonial_section_id' => $testimonial->id,
                    'title'        => $testimonial->title,
                    'description'  => $testimonial->description,
                    'display_order' => $testimonial->display_order,
                    'is_active'    => $testimonial->is_active,
                    'items'        => $items,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateTestimonial(Request $request, $testimonial_section_id)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'store_id'      => 'required|exists:stores,id',
                'cms_page_id'   => 'required|exists:cms_pages,id',
                'title'         => ['nullable', 'string', 'max:255'],
                'description'   => 'nullable|string',
                'display_order' => 'nullable|string|min:0',

                'items' => 'required|array',
                'items.*.id' => 'required|exists:testimonial_items,id',
                'items.*.author_name' => 'nullable|string',
                'items.*.author_position' => 'nullable|string',
                'items.*.review' => 'nullable|string',
                'items.*.image' => 'nullable|string',
                'items.*.display_order' => 'nullable|string|min:0',
                'items.*.is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            // Defensive check for items array
            if (!is_array($request->items)) {
                return response()->json([
                    'status' => false,
                    'message' => '`items` must be a non-empty array.'
                ], 422);
            }

            // Update Testimonial Section
            $testimonialSection = TestimonialSection::findOrFail($testimonial_section_id);
            $testimonialSection->update([
                'store_id'      => $request->store_id,
                'cms_page_id'   => $request->cms_page_id,
                'title'         => $request->title,
                'description'   => $request->description,
                'display_order' => $request->display_order ?? 0,
            ]);

            $updatedItems = [];

            foreach ($request->items as $itemData) {
                $item = TestimonialItems::where('id', $itemData['id'])
                    ->where('testimonial_section_id', $testimonial_section_id)
                    ->firstOrFail();

                $uploadedFiles = [];

                if (!empty($itemData['image']) && is_string($itemData['image'])) {
                    if (preg_match('/^data:(.*?);base64,/', $itemData['image'])) {
                        $uploaded = FileUploadHelper::uploadBase64File($itemData['image'], 'testimonial/images');

                        if ($uploaded) {
                            // Delete old image (optional)
                            FileUploadHelper::deleteFile($item->image);

                            $uploadedFiles[] = [
                                'path' => $uploaded,
                                'url'  => FileUploadHelper::getFileUrl($uploaded),
                                'type' => pathinfo($uploaded, PATHINFO_EXTENSION),
                                'mime' => explode(';', explode(':', $itemData['image'])[1])[0] ?? null,
                            ];
                        } else {
                            throw new \Exception("Base64 upload failed for item: " . ($itemData['author_name'] ?? 'unknown'));
                        }
                    }
                }

                $newImageUrl = $uploadedFiles[0]['url'] ?? $item->image;
                $newImageType = $uploadedFiles[0]['type'] ?? $item->image_type;

                $item->update([
                    'author_name'     => $itemData['author_name'] ?? $item->author_name,
                    'author_position' => $itemData['author_position'] ?? $item->author_position,
                    'review'          => $itemData['review'] ?? $item->review,
                    'image'           => $newImageUrl,
                    'image_type'      => $newImageType,
                    'display_order'   => $itemData['display_order'] ?? $item->display_order,
                    'is_active'       => $itemData['is_active'] ?? $item->is_active,
                ]);

                $updatedItems[] = [
                    'id'              => $item->id,
                    'author_name'     => $item->author_name,
                    'author_position' => $item->author_position,
                    'review'          => $item->review,
                    'image'           => $item->image,
                    'image_type'      => $item->image_type,
                    'display_order'   => $item->display_order,
                ];
            }

            return response()->json([
                'status' => true,
                'message' => 'Testimonial section and items updated successfully.',
                'data' => [
                    'testimonial_section_id' => $testimonialSection->id,
                    'title'         => $testimonialSection->title,
                    'description'   => $testimonialSection->description,
                    'display_order' => $testimonialSection->display_order,
                    'store_id'      => $testimonialSection->store_id,
                    'cms_page_id'   => $testimonialSection->cms_page_id,
                    'items'         => $updatedItems,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }





    public function updateTestimonialStatus(Request $request, $testimonial_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'

            ]);

            $testimonial = TestimonialSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $testimonial_section_id)
                ->firstOrFail();

            // Toggle status between 'active' (1) and 'inactive' (0)
            $testimonial->is_active = $testimonial->is_active ? 0 : 1;
            $testimonial->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Testimonial  section status updated successfully.',
                'data' => $testimonial,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Testimonial section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function getTestimonialById(Request $request, $testimonial_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $testimonial = TestimonialSection::with('testimonialItems:id,testimonial_section_id,author_name,author_position,image,image_type,review,display_order,is_active')->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $testimonial_section_id)
                ->first();

            if (!$testimonial) {
                return response()->json([
                    'status' => false,
                    'message' => 'Testimonial section not found.',
                ], 404);
            }

            // Add public URL to image
            $testimonial->image = $testimonial->image
                ? FileUploadHelper::getFileUrl($testimonial->image)
                : null;

            return response()->json([
                'status' => true,
                'data' => $testimonial,
                'message' => 'Testimonial section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve testimonial section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    // Testimonial Order

    public function testimonialOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['testimonial_section_id', 'direction'])) {
            $request->validate([
                'testimonial_section_id' => 'required|exists:testimonial_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(TestimonialSection::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = TestimonialSection::where('id', $request->testimonial_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = TestimonialSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', '!=', $current->id)
                ->when($request->direction === 'up', function ($query) use ($current) {
                    return $query->where('display_order', '<', $current->display_order)
                        ->orderBy('display_order', 'desc');
                })
                ->when($request->direction === 'down', function ($query) use ($current) {
                    return $query->where('display_order', '>', $current->display_order)
                        ->orderBy('display_order', 'asc');
                })
                ->first();

            if (!$sibling) {
                return response()->json(['status' => false, 'message' => 'No section to swap with.']);
            }

            // Swap the display_order values
            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];

            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Order updated successfully.']);
        }

        // Otherwise, handle GET (listing)
        $sections = TestimonialSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }



    // BANNER SECTION

    public function storeBannerSection(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'file' => 'nullable|string',
                'bg_file' => 'nullable|string',
                'title' => 'nullable|string',
                'description' => 'nullable|string',
                'display_order' => 'nullable|integer|min:0',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_hover_color' => 'nullable|string',
                'is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first()
                ]);
            }

            // Updated regex to support image, video, and audio
            $isBase64 = fn($str) => preg_match('/^data:(image|video|audio)\/[a-zA-Z0-9\+\-\.]+;base64,/', $str);

            $filePath = null;
            if ($request->filled('file') && $isBase64($request->file)) {
                $filePath = FileUploadHelper::uploadBase64File($request->file, 'banner/files');
            }

            $bgFilePath = null;
            if ($request->filled('bg_file') && $isBase64($request->bg_file)) {
                $bgFilePath = FileUploadHelper::uploadBase64File($request->bg_file, 'banner/files');
            }

            $banner = BannerSection::create([
                'store_id' => $request->store_id,
                'cms_page_id' => $request->cms_page_id,
                'file' => FileUploadHelper::getFileUrl($filePath),
                'file_type' => $filePath ? pathinfo($filePath, PATHINFO_EXTENSION) : null,
                'bg_file' => FileUploadHelper::getFileUrl($bgFilePath),
                'bg_file_type' => $bgFilePath ? pathinfo($bgFilePath, PATHINFO_EXTENSION) : null,
                'title' => $request->title,
                'description' => $request->description,
                'buttons' => $request->buttons,
                'display_order' => $request->display_order ?? 0,
                'is_active' => filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Banner section created successfully',
                'data' => $banner
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function updatebannerStatus(Request $request, $banner_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'

            ]);

            $banner = BannerSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $banner_section_id)
                ->firstOrFail();

            $banner->is_active = $banner->is_active ? 0 : 1;
            $banner->save();

            return response()->json([
                'is_active' => true,
                'message' => 'banner  section status updated successfully.',
                'data' => $banner,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update banner section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateBanner(Request $request, $banner_section_id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'file' => 'nullable|string',
                'bg_file' => 'nullable|string',
                'title' => 'nullable|string',
                'description' => 'nullable|string',
                'display_order' => 'nullable|integer|min:0',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_hover_color' => 'nullable|string',
                'is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first()
                ]);
            }

            $banner = BannerSection::findOrFail($banner_section_id);

            // Update file if base64 provided, otherwise retain existing
            if ($request->filled('file') && preg_match('/^data:/', $request->file)) {
                FileUploadHelper::deleteFile($banner->file);
                $filePath = FileUploadHelper::uploadBase64File($request->file, 'banner/files');
                if ($filePath) {
                    $banner->file = FileUploadHelper::getFileUrl($filePath);
                    $banner->file_type = pathinfo($filePath, PATHINFO_EXTENSION);
                }
            }

            // Update bg_file if base64 provided, otherwise retain existing
            if ($request->filled('bg_file') && preg_match('/^data:/', $request->bg_file)) {
                FileUploadHelper::deleteFile($banner->bg_file);
                $bgFilePath = FileUploadHelper::uploadBase64File($request->bg_file, 'banner/files');
                if ($bgFilePath) {
                    $banner->bg_file = FileUploadHelper::getFileUrl($bgFilePath);
                    $banner->bg_file_type = pathinfo($bgFilePath, PATHINFO_EXTENSION);
                }
            }

            // Update other fields only if provided
            $banner->store_id = $request->store_id ?? $banner->store_id;
            $banner->cms_page_id = $request->cms_page_id ?? $banner->cms_page_id;
            $banner->title = $request->title ?? $banner->title;
            $banner->description = $request->description ?? $banner->description;
            $banner->buttons = $request->buttons ?? $banner->buttons;
            $banner->display_order = $request->display_order ?? $banner->display_order;
            $banner->is_active = $request->has('is_active') ? $request->boolean('is_active') : $banner->is_active;

            $banner->save();

            return response()->json([
                'status' => true,
                'message' => 'Banner section updated successfully',
                'data' => $banner
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }


    public function getBannerById(Request $request, $banner_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $banner = BannerSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $banner_section_id)
                ->first();

            if (!$banner) {
                return response()->json([
                    'status' => false,
                    'message' => 'Banner section not found.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $banner,
                'message' => 'Banner section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve banner section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Banner display_order
    public function bannerOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['banner_section_id', 'direction'])) {
            $request->validate([
                'banner_section_id' => 'required|exists:banner_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(BannerSection::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = BannerSection::where('id', $request->banner_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = BannerSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', '!=', $current->id)
                ->when($request->direction === 'up', function ($query) use ($current) {
                    return $query->where('display_order', '<', $current->display_order)
                        ->orderBy('display_order', 'desc');
                })
                ->when($request->direction === 'down', function ($query) use ($current) {
                    return $query->where('display_order', '>', $current->display_order)
                        ->orderBy('display_order', 'asc');
                })
                ->first();

            if (!$sibling) {
                return response()->json(['status' => false, 'message' => 'No section to swap with.']);
            }

            // Swap the display_order values
            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];

            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Display order updated successfully.']);
        }

        // Otherwise, handle GET (listing)
        $sections = BannerSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id',  'title', 'description',  'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }
}
