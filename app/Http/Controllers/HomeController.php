<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\FileUploadHelper;
use App\Helpers\SectionValidation\SectionValidation;;

use App\Helpers\ValidationHelper;
use App\Models\BannerSection;
use App\Models\CmsPages;
use App\Models\CollectionItems;
use App\Models\CollectionSection;
use App\Models\DiamondIconSection;
use App\Models\DiamondShapes;
use App\Models\FooterCopyright;
use App\Models\FooterLinks;
use App\Models\FooterSections;
use App\Models\HeroSection;
use App\Models\LovedByItems;
use App\Models\LovedBySection;
use App\Models\Newsletter;
use App\Models\ServiceItems;
use App\Models\ServiceSection;
use App\Models\SocialSection;
use App\Models\TestimonialItems;
use App\Models\TestimonialSection;
use App\Models\WhyChooseSection;
use Exception;
use Faker\Core\File;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;



class HomeController extends Controller
{


    private function processSections(array $sections, string $side, $whyChoose): void
    {
        foreach ($sections as $index => $data) {
            $field = "{$side}_sections.{$index}.file";

            $uploaded = \App\Helpers\FileUploadHelper::handleFileUpload(request(), $field, "why-choose/{$side}");
            $filePath = $uploaded[0]['path'] ?? null;
            $fileType = $uploaded[0]['type'] ?? null;


            $whyChoose->{"why_choose_{$side}_sections"}()->create([
                ...$data,
                'file' => $filePath,
                'file_type' => $fileType,
            ]);
        }
    }



    // common normalize for home section order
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



    public function getHomePageSections($storeId, $cmsPageId)
    {
        $cmsPage = CmsPages::with([
            'heroSection',
            'collectionSection.items',
            'diamondIconShape.shapes',
            'serviceSection.serviceItems',
            'whyChooseSection.why_choose_left_sections',
            'whyChooseSection.why_choose_right_sections',
            'testimonialSection.Testimonialitems',
            'bannerSection',
            'lovedBySection.LovedByItems',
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


    public function storeHeroSection(Request $request)
    {
        try {
            $validation = ValidationHelper::validateRequest(
                $request,
                SectionValidation::heroValidation($request)
            );

            if (!$validation['status']) {
                return apiError('Validation failed.', $validation['errors'], 422);
            }

            $validated = $validation['validated'];

            if ($validated['slug'] === 'blog' && $request->has('cms_page_id')) {
                return apiError('Invalid input.', [
                    'cms_page_id' => ['cms_page_id must not be provided when slug is "blog".']
                ], 422);
            }

            $uploadedFiles = FileUploadHelper::handleFileUpload($request, 'file', 'hero/files', false);
            $filePath = $uploadedFiles[0]['path'] ?? null;
            $fileType = $uploadedFiles[0]['type'] ?? null;

            $heroSection = HeroSection::create([
                'store_id'      => $validated['store_id'],
                'slug'          => $validated['slug'],
                'cms_page_id'   => $validated['slug'] === 'cmspage' ? $validated['cms_page_id'] : null,
                'section_title' => $validated['section_title'] ?? null,
                'title'         => $validated['title'] ?? null,
                'subtitle'      => $validated['subtitle'] ?? null,
                'file'          => $filePath,
                'file_type'     => $fileType,
                'is_active'     => $request->boolean('is_active', false),
                'display_order' => $validated['display_order'] ?? 0,
                'buttons'       => $validated['buttons'] ?? [],
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Hero section created successfully.',
            'data' => $heroSection
        ]);
        } catch (\Exception $e) {
            return apiError('Failed to create hero section.', $e->getMessage(), 500);
        }
    }
    public function updateHeroSectionStatus(Request $request, $hero_section_id)
    {
        try {
            $validation = ValidationHelper::validateRequest($request, [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);
            if (!$validation['status']) {
                return apiError('Validation failed', $validation['errors'], 422);
            }

            $validated = $validation['validated'];
            $heroSection = HeroSection::where([
                'store_id' => $request->store_id,
                'cms_page_id' => $request->cms_page_id,
                'id' => $hero_section_id,
            ])->firstOrFail();

            $heroSection->is_active = !$heroSection->is_active;
            $heroSection->save();

            return apiSuccess('Hero section status updated successfully.', $heroSection);
        } catch (\Exception $e) {
            return apiError('Failed to update Hero section status.', $e->getMessage(), 500);
        }
    }
    public function updateHeroSection(Request $request, $hero_section_id)
    {
        try {
            $heroSection = HeroSection::findOrFail($hero_section_id);

            if (!$request->has('slug') || empty($request->slug)) {
                return apiError('The slug field is required.', [], 422);
            }

            $allowedSlugs = ['blog', 'cmspage'];
            if (!in_array($request->slug, $allowedSlugs)) {
                return apiError("Invalid slug value. Allowed values are: " . implode(', ', $allowedSlugs), [], 422);
            }

            $rules = SectionValidation::heroValidation($request, true);
            $validation = ValidationHelper::validateRequest($request, $rules, [
                'cms_page_id.required' => 'cms_page_id is required when slug is "cmspage".',
                'cms_page_id.prohibited' => 'cms_page_id must not be provided when slug is "blog".',
            ]);

            if (!$validation['status']) {
                return apiError('Validation failed.', $validation['errors'], 422);
            }

            $data = $validation['validated'];
            $updateData = array_intersect_key($data, array_flip([
                'store_id',
                'section_title',
                'title',
                'subtitle',
                'is_active',
                'display_order',
                'slug'
            ]));

            $slug = $request->input('slug');
            $updateData['cms_page_id'] = $slug === 'cmspage' ? $request->cms_page_id : null;


            if ($request->has('file') && is_array($request->file)) {
                $uploadedFiles = FileUploadHelper::handleFileUpload($request, 'file', 'hero/files', false);
                if (!empty($uploadedFiles)) {
                    $updateData['file'] = array_map(fn($f) => ['path' => $f['path'], 'type' => $f['type']], $uploadedFiles);
                    $updateData['file_type'] = $uploadedFiles[0]['type'];
                }
            }

            $updateData['buttons'] = SectionValidation::extractButtons($request);


            $heroSection->update($updateData);

            return apiSuccess('Hero section updated successfully.', $heroSection);
        } catch (\Exception $e) {
            return apiError('Failed to update hero section.', $e->getMessage(), 500);
        }
    }
    public function getHeroSectionById(Request $request, $hero_section_id)
    {
        $validator = Validator::make($request->all(), [
            'slug' => ['nullable', Rule::in(['blog', 'cmspage'])],
            'store_id' => ['required', 'exists:stores,id'],
            'cms_page_id' => [
                'nullable',
                Rule::requiredIf(fn() => $request->input('slug') === 'cmspage'),
                Rule::prohibitedIf(fn() => $request->input('slug') === 'blog'),
                'exists:cms_pages,id',
            ],
            'cms_page_slug' => ['nullable', 'string'],
        ], [
            'slug.in' => 'The slug must be either "blog" or "cmspage".',
            'cms_page_id.required' => 'cms_page_id is required when slug is "cmspage".',
            'cms_page_id.prohibited' => 'cms_page_id must not be provided when slug is "blog".',
        ]);

        if ($validator->fails()) {
            return apiError('Validation failed.', $validator->errors(), 422);
        }

        $slug = $request->input('slug');
        $query = HeroSection::where('id', $hero_section_id)
            ->where('store_id', $request->store_id);

        $slug === 'cmspage'
            ? $query->where('cms_page_id', $request->cms_page_id)
            : $query->whereNull('cms_page_id');

        $heroSection = $query->first();

        if (!$heroSection) {
            return apiError('Hero section not found.', null, 404);
        }

        // Normalize file field
        $heroSection->file = collect(is_string($heroSection->file) ? [[
            'path' => $heroSection->file,
            'type' => $heroSection->file_type ?? pathinfo($heroSection->file, PATHINFO_EXTENSION),
        ]] : ($heroSection->file ?? []))->filter(fn($item) => isset($item['path'], $item['type']))->values();

        return apiSuccess('Hero section retrieved.', $heroSection);
    }

    public function storeCollectionSection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'collection_section_id'   => 'required_without:section_title|exists:collection_sections,id',
            'store_id'                => 'required|exists:stores,id',
            'cms_page_id'             => 'required|exists:cms_pages,id',
            'section_title'           => 'required_without:collection_section_id|string|nullable',

            'is_active'               => 'nullable|boolean',
            'items'                   => 'required|array|min:1',
            'items.*.title'           => 'nullable|string',
            'items.*.subtitle'        => 'nullable|string',
            'items.*.file'            => 'nullable',
            'items.*.file_url'        => 'nullable|string',
            'items.*.display_order'   => 'nullable|string|min:0',
        ]);

        // Ensure each item has either 'file' or 'file_url'
        $validator->after(function ($validator) use ($request) {
            foreach ($request->items as $index => $item) {
                if (empty($item['file']) && empty($item['file_url'])) {
                    $validator->errors()->add("items.$index.file", 'Each item must have either a file or file_url.');
                }
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Create or fetch the collection section
            if ($request->has('collection_section_id')) {
                $section = CollectionSection::findOrFail($request->collection_section_id);
            } else {
                $section = CollectionSection::create([
                    'store_id'      => $request->store_id,
                    'cms_page_id'   => $request->cms_page_id,
                    'section_title' => $request->section_title,
                    'display_order' => $request->display_order ?? 0,
                    'is_active'     => $request->is_active ?? true,
                ]);
            }

            $items = [];

            foreach ($request->items as $itemData) {
                $uploadedFiles = [];

                // Handle file upload
                if (!empty($itemData['file'])) {
                    if ($itemData['file'] instanceof \Illuminate\Http\UploadedFile) {
                        $tempRequest = new Request(['file' => $itemData['file']]);
                        $uploadedFiles = FileUploadHelper::handleFileUpload(
                            $tempRequest,
                            'file',
                            'collection/files'
                        );
                    } elseif (is_string($itemData['file']) && preg_match('/^data:(.*?);base64,/', $itemData['file'])) {
                        $uploaded = FileUploadHelper::uploadBase64File($itemData['file'], 'collection/files');
                        if ($uploaded) {
                            $uploadedFiles[] = [
                                'path' => $uploaded,
                                'url'  => FileUploadHelper::getFileUrl($uploaded),
                                'type' => pathinfo($uploaded, PATHINFO_EXTENSION),
                                'mime' => explode(';', explode(':', $itemData['file'])[1])[0] ?? null,
                            ];
                        } else {
                            throw new \Exception("Base64 upload failed for item: " . ($itemData['title'] ?? 'unknown'));
                        }
                    }
                }

                $filePaths = collect($uploadedFiles)->pluck('path')->toArray();
                $fileTypes = collect($uploadedFiles)->pluck('type')->toArray();
                $fileUrls  = collect($uploadedFiles)->pluck('url')->toArray();

                $item = CollectionItems::create([
                    'collection_section_id' => $section->id,
                    'title'         => $itemData['title'],
                    'subtitle'      => $itemData['subtitle'] ?? null,
                    'file'          => FileUploadHelper::getFileUrl($filePaths[0]) ?? null,
                    'file_type'     => $fileTypes[0] ?? null,
                    'file_url'      => $itemData['file_url'] ?? null,
                    'display_order' => $itemData['display_order'] ?? 0,
                ]);

                $items[] = [
                    'id'            => $item->id,
                    'title'         => $item->title,
                    'subtitle'      => $item->subtitle,
                    'file'          => $fileUrls[0] ?? null,
                    'file_type'     => $fileTypes[0] ?? null,
                    'file_url'      => $item->file_url,
                    'display_order' => $item->display_order,
                ];
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Collection items added successfully.',
                'data'    => [
                    'collection_section_id' => $section->id,
                    'items' => $items,
                ]
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error adding items to collection section', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong while adding the items.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }




    public function updateCollectionSectionStatus(Request $request, $collection_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $collectionSection = CollectionSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $collection_section_id)
                ->firstOrFail();

            // Toggle status between 'active' (1) and 'inactive' (0)
            $collectionSection->is_active = $collectionSection->is_active ? 0 : 1;
            $collectionSection->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Collection section status updated successfully.',
                'data' => $collectionSection,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Collection section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function updateCollectionSection(Request $request, $collection_section_id)
    {
        $validator = Validator::make($request->all(), [
            'store_id'              => 'required|exists:stores,id',
            'cms_page_id'           => 'required|exists:cms_pages,id',
            'section_title'         => 'nullable|string',
            'is_active'             => 'nullable|boolean',
            'display_order'         => 'nullable|string|min:0',

            'items'                 => 'nullable|array|min:1',
            'items.*.id'            => 'required|exists:collection_items,id',
            'items.*.title'         => 'nullable|string',
            'items.*.subtitle'      => 'nullable|string',
            'items.*.file'          => 'nullable',
            'items.*.file_url'      => 'nullable|string',
            'items.*.display_order' => 'nullable|string|min:0',
        ]);

        $validator->after(function ($validator) use ($request) {
            if ($request->filled('items')) {
                foreach ($request->items as $index => $item) {
                    if (empty($item['file']) && empty($item['file_url'])) {
                        $validator->errors()->add("items.$index", "Item #" . ($index + 1) . " must have either 'file' or 'file_url'.");
                    }
                }
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            $section = CollectionSection::findOrFail($collection_section_id);

            $updatableFields = ['store_id', 'cms_page_id', 'section_title', 'display_order', 'is_active'];

            foreach ($updatableFields as $field) {
                if ($request->filled($field) && $section->$field != $request->$field) {
                    $section->$field = $request->$field;
                }
            }

            $section->save();

            $updatedItems = [];

            if ($request->filled('items')) {
                foreach ($request->items as $itemData) {
                    $item = CollectionItems::where('id', $itemData['id'])
                        ->where('collection_section_id', $section->id)
                        ->firstOrFail();

                    $itemChanges = [];
                    $uploadedFiles = [];

                    // File upload handling
                    if (!empty($itemData['file'])) {
                        if ($itemData['file'] instanceof \Illuminate\Http\UploadedFile) {
                            $tempRequest = new Request(['file' => $itemData['file']]);
                            $uploadedFiles = FileUploadHelper::handleFileUpload($tempRequest, 'file', 'collection/files');
                        } elseif (is_string($itemData['file']) && preg_match('/^data:(.*?);base64,/', $itemData['file'])) {
                            $uploaded = FileUploadHelper::uploadBase64File($itemData['file'], 'collection/files');
                            if ($uploaded) {
                                $uploadedFiles[] = [
                                    'path' => $uploaded,
                                    'url'  => FileUploadHelper::getFileUrl($uploaded),
                                    'type' => pathinfo($uploaded, PATHINFO_EXTENSION),
                                    'mime' => explode(';', explode(':', $itemData['file'])[1])[0] ?? null,
                                ];
                            } else {
                                throw new \Exception("Base64 upload failed for item ID: {$itemData['id']}");
                            }
                        }
                    }

                    if (!empty($uploadedFiles)) {
                        $fileUrl = $uploadedFiles[0]['url'];
                        $fileType = $uploadedFiles[0]['type'];

                        if ($item->file !== $fileUrl) {
                            $item->file = $fileUrl;
                            $item->file_type = $fileType;
                            $itemChanges['file'] = $fileUrl;
                            $itemChanges['file_type'] = $fileType;
                        }
                    }

                    if (!empty($itemData['file_url']) && $item->file_url !== $itemData['file_url']) {
                        $item->file_url = $itemData['file_url'];
                        $itemChanges['file_url'] = $itemData['file_url'];
                    }

                    if (!empty($itemData['title']) && $item->title !== $itemData['title']) {
                        $item->title = $itemData['title'];
                        $itemChanges['title'] = $itemData['title'];
                    }

                    if (!empty($itemData['subtitle']) && $item->subtitle !== $itemData['subtitle']) {
                        $item->subtitle = $itemData['subtitle'];
                        $itemChanges['subtitle'] = $itemData['subtitle'];
                    }

                    if (isset($itemData['display_order']) && $item->display_order != $itemData['display_order']) {
                        $item->display_order = $itemData['display_order'];
                        $itemChanges['display_order'] = $itemData['display_order'];
                    }

                    if (!empty($itemChanges)) {
                        $item->save();
                    }

                    $updatedItems[] = [
                        'id'             => $item->id,
                        'title'          => $item->title,
                        'subtitle'       => $item->subtitle,
                        'file'           => $item->file,
                        'file_url'       => $item->file_url,
                        'file_type'      => $item->file_type,
                        'display_order'  => $item->display_order,
                        'updated_fields' => $itemChanges,
                    ];
                }
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Collection section and items updated successfully.',
                'data'    => [
                    'collection_section' => $section->fresh(),
                    'items'              => $updatedItems,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error updating collection section/items', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Something went wrong while updating.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getCollectionSectionById(Request $request, $collection_section_id)
    {
        try {
            $request->validate([
                'store_id'    => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $section = CollectionSection::where('id', $collection_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$section) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Collection section not found.',
                ], 404);
            }

            $items = CollectionItems::where('collection_section_id', $section->id)
                ->orderBy('display_order')
                ->get()
                ->map(function ($item) {
                    $filePath = is_array($item->file) ? ($item->file[0] ?? null) : $item->file;

                    return [
                        'id'            => $item->id,
                        'title'         => $item->title,
                        'subtitle'      => $item->subtitle,
                        'file'          => $filePath,
                        'file_type'     => $item->file_type,
                        'file_url'      => $item->file_url,
                        'display_order' => $item->display_order,
                    ];
                });



            $data = [
                'id'            => $section->id,
                'section_title' => $section->section_title,
                'store_id'      => (int) $section->store_id,
                'cms_page_id'   => (int) $section->cms_page_id,
                'display_order' => (int) $section->display_order,
                'is_active'     => (bool) $section->is_active,
                'items'         => $items,
            ];

            return response()->json([
                'status' => true,
                'data'   => $data,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get Collection Section Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status'  => false,
                'message' => 'Failed to retrieve collection section.',
                'error'   => 'Internal server error.',
            ], 500);
        }
    }

    // updateOrder and get For Collection Section

    public function collectionOrder(Request $request)
    {
        // Common validation for both GET and POST
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // Handle Update logic if extra parameters are present
        if ($request->isMethod('post') && $request->has(['collection_section_id', 'direction'])) {
            $request->validate([
                'collection_section_id' => 'required|exists:collection_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize to avoid gaps/duplicates
            $this->normalizeOrder(CollectionSection::class, $request->store_id, $request->cms_page_id);

            // Current section
            $current = CollectionSection::where('id', $request->collection_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find the sibling to swap with
            $sibling = CollectionSection::where('store_id', $request->store_id)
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

            // Swap orders
            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];
            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Collection order updated successfully.']);
        }

        // Otherwise, it's a GET action – return ordered sections
        $sections = CollectionSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'section_title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }


    // public function storeDiamondIconSection(Request $request)
    // {
    //     try {
    //         $validatedData = $request->validate([
    //             'diamond_icon_section_id' => ['nullable', 'required_without:section_title'],
    //             'store_id' => ['required', 'exists:stores,id'],
    //             'cms_page_id' => ['required', 'exists:cms_pages,id'],
    //             'section_title' => ['required_without:diamond_icon_section_id', 'string'],
    //             'title' => ['nullable', 'string'],
    //             'description' => ['nullable', 'string'],
    //             'buttons' => ['nullable', 'array'],
    //             'buttons.*.button_color' => ['nullable', 'string'],
    //             'buttons.*.button_text' => ['nullable', 'string'],
    //             'buttons.*.button_border' => ['nullable', 'string'],
    //             'buttons.*.button_url' => ['nullable', 'string'],
    //             'buttons.*.button_text_color' => ['nullable', 'string'],
    //             'buttons.*.button_hover_color' => ['nullable', 'string'],
    //             'shapes' => ['nullable', 'array'],
    //             'shapes.*.icon_image' => ['nullable', 'string'],
    //             'shapes.*.icon_title' => ['nullable', 'string'],
    //             'shapes.*.icon_url' => ['nullable', 'string'],
    //         ]);

    //         // Step 1: Create or retrieve the section
    //         if (!empty($validatedData['diamond_icon_section_id'])) {
    //             $section = DiamondIconSection::findOrFail($validatedData['diamond_icon_section_id']);
    //         } else {
    //             $section = DiamondIconSection::where('section_title', $validatedData['section_title'])
    //                 ->where('store_id', $validatedData['store_id'])
    //                 ->where('cms_page_id', $validatedData['cms_page_id'])
    //                 ->first();

    //             if (!$section) {
    //                 $section = new DiamondIconSection([
    //                     'store_id' => $validatedData['store_id'],
    //                     'cms_page_id' => $validatedData['cms_page_id'],
    //                     'section_title' => $validatedData['section_title'],
    //                 ]);
    //             }
    //         }

    //         // Always update section fields
    //         $section->title = $validatedData['title'] ?? $section->title;
    //         $section->description = $validatedData['description'] ?? $section->description;
    //         $section->buttons = $validatedData['buttons'] ?? $section->buttons;
    //         $section->save();

    //         // Ensure section was saved
    //         if (!$section || !$section->id) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Section creation or retrieval failed.',
    //             ], 500);
    //         }

    //         // Step 2: Clear old shapes if editing and shapes are sent
    //         if (!empty($validatedData['diamond_icon_section_id']) && $request->has('shapes')) {
    //             $section->shapes()->delete();
    //         }

    //         // Step 3: Create new shapes
    //         $shapes = [];
    //         if (!empty($request->shapes)) {
    //             foreach ($request->shapes as $shapeInput) {
    //                 $iconImagePath = null;

    //                 if (!empty($shapeInput['icon_image']) && preg_match('/^data:(image\/[a-zA-Z0-9\+\.-]+);base64,/', $shapeInput['icon_image'])) {
    //                     $iconImagePath = FileUploadHelper::uploadBase64File($shapeInput['icon_image'], 'diamond_shapes');

    //                     if (!$iconImagePath) {
    //                         Log::warning('Failed to upload icon image for shape.', ['shape' => $shapeInput]);
    //                     }
    //                 }

    //                 $shape = DiamondShapes::create([
    //                     'diamond_icon_section_id' => $section->id,
    //                     'icon_image' => FileUploadHelper::getFileUrl($iconImagePath),
    //                     'icon_title' => $shapeInput['icon_title'] ?? null,
    //                     'icon_url' => $shapeInput['icon_url'] ?? null,
    //                 ]);

    //                 $shapes[] = $shape;
    //             }
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => isset($validatedData['diamond_icon_section_id'])
    //                 ? 'Shapes added to existing diamond icon section.'
    //                 : 'Diamond icon section created or reused successfully.',
    //             'data' => [
    //                 'section' => $section->load('shapes'),
    //             ]
    //         ], 200);
    //     } catch (ValidationException $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Validation failed',
    //             'errors' => $e->errors(),
    //         ], 422);
    //     } catch (\Exception $e) {
    //         Log::error('Diamond shape icon store error: ' . $e->getMessage());
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'An error occurred while saving data.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    public function storeDiamondIconSection(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'diamond_icon_section_id' => ['nullable', 'required_without:section_title'],
                'store_id' => ['required', 'exists:stores,id'],
                'cms_page_id' => ['required', 'exists:cms_pages,id'],
                'section_title' => ['required_without:diamond_icon_section_id', 'string'],
                'title' => ['nullable', 'string'],
                'description' => ['nullable', 'string'],
                'buttons' => ['nullable', 'array'],
                'buttons.*.button_color' => ['nullable', 'string'],
                'buttons.*.button_text' => ['nullable', 'string'],
                'buttons.*.button_border' => ['nullable', 'string'],
                'buttons.*.button_url' => ['nullable', 'string'],
                'buttons.*.button_text_color' => ['nullable', 'string'],
                'buttons.*.button_hover_color' => ['nullable', 'string'],
                'shapes' => ['nullable', 'array'],
                'shapes.*.id' => ['nullable', 'integer'], // Add this to allow editing existing shapes
                'shapes.*.icon_image' => ['nullable', 'string'],
                'shapes.*.icon_title' => ['nullable', 'string'],
                'shapes.*.icon_url' => ['nullable', 'string'],
            ]);

            // Step 1: Create or retrieve the section
            if (!empty($validatedData['diamond_icon_section_id'])) {
                $section = DiamondIconSection::findOrFail($validatedData['diamond_icon_section_id']);
            } else {
                $section = DiamondIconSection::where('section_title', $validatedData['section_title'])
                    ->where('store_id', $validatedData['store_id'])
                    ->where('cms_page_id', $validatedData['cms_page_id'])
                    ->first();

                if (!$section) {
                    $section = new DiamondIconSection([
                        'store_id' => $validatedData['store_id'],
                        'cms_page_id' => $validatedData['cms_page_id'],
                        'section_title' => $validatedData['section_title'],
                    ]);
                }
            }

            $section->title = $validatedData['title'] ?? $section->title;
            $section->description = $validatedData['description'] ?? $section->description;
            $section->buttons = $validatedData['buttons'] ?? $section->buttons;
            $section->save();

            if (!$section || !$section->id) {
                return response()->json([
                    'status' => false,
                    'message' => 'Section creation or retrieval failed.',
                ], 500);
            }

            // Step 2: Shape sync — create/update and delete not-included shapes
            $newShapeIds = [];

            if (!empty($request->shapes)) {
                foreach ($request->shapes as $shapeInput) {
                    $iconImagePath = null;
                    $fileUrl = null;

                    // Base64 image upload
                    if (!empty($shapeInput['icon_image']) && preg_match('/^data:(image\/[a-zA-Z0-9\+\.-]+);base64,/', $shapeInput['icon_image'])) {
                        $iconImagePath = FileUploadHelper::uploadBase64File($shapeInput['icon_image'], 'diamond_shapes');

                        if ($iconImagePath) {
                            $fileUrl = FileUploadHelper::getFileUrl($iconImagePath);
                        } else {
                            Log::warning('Failed to upload icon image for shape.', ['shape' => $shapeInput]);
                        }
                    } elseif (filter_var($shapeInput['icon_image'], FILTER_VALIDATE_URL)) {
                        $fileUrl = $shapeInput['icon_image']; // Use existing URL
                    }

                    if (!empty($shapeInput['id'])) {
                        // Update existing shape
                        $shape = DiamondShapes::where('id', $shapeInput['id'])
                            ->where('diamond_icon_section_id', $section->id)
                            ->first();

                        if ($shape) {
                            $shape->update([
                                'icon_image' => $fileUrl ?? $shape->icon_image,
                                'icon_title' => $shapeInput['icon_title'] ?? $shape->icon_title,
                                'icon_url' => $shapeInput['icon_url'] ?? $shape->icon_url,
                            ]);
                            $newShapeIds[] = $shape->id;
                            continue;
                        }
                    }

                    // Create new shape
                    $shape = DiamondShapes::create([
                        'diamond_icon_section_id' => $section->id,
                        'icon_image' => $fileUrl,
                        'icon_title' => $shapeInput['icon_title'] ?? null,
                        'icon_url' => $shapeInput['icon_url'] ?? null,
                    ]);

                    $newShapeIds[] = $shape->id;
                }
            }

            // Step 3: Delete shapes that were previously saved but not sent in current request
            $existingShapeIds = DiamondShapes::where('diamond_icon_section_id', $section->id)->pluck('id')->toArray();
            $shapesToDelete = array_diff($existingShapeIds, $newShapeIds);

            if (!empty($shapesToDelete)) {
                DiamondShapes::whereIn('id', $shapesToDelete)->delete();
            }

            return response()->json([
                'status' => true,
                'message' => isset($validatedData['diamond_icon_section_id'])
                    ? 'Shapes updated in existing diamond icon section.'
                    : 'Diamond icon section created with shapes successfully.',
                'data' => [
                    'section' => $section->load('shapes'),
                ]
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Diamond shape icon store error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'An error occurred while saving data.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function updateDimondIconStatus(Request $request, $diamond_icon_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $diamondSection = DiamondIconSection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $diamond_icon_section_id)
                ->firstOrFail();


            $diamondSection->is_active = $diamondSection->is_active ? 0 : 1;
            $diamondSection->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Diamond Icon section status updated successfully.',
                'data' => $diamondSection,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Diamond Icon section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateDiamondIconSection(Request $request, $diamond_icon_section_id)
    {
        try {
            $validatedData = $request->validate([
                'store_id' => ['required', 'exists:stores,id'],
                'cms_page_id' => ['required', 'exists:cms_pages,id'],
                'section_title' => ['nullable', 'string', 'max:255'],
                'title' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'buttons' => ['nullable', 'array'],
                'buttons.*.button_color' => ['nullable', 'string'],
                'buttons.*.button_text' => ['nullable', 'string'],
                'buttons.*.button_border' => ['nullable', 'string'],
                'buttons.*.button_url' => ['nullable', 'string'],
                'buttons.*.button_text_color' => ['nullable', 'string'],
                'buttons.*.button_hover_color' => ['nullable', 'string'],
                'display_order' => ['nullable', 'string'],
                'is_active' => 'nullable|boolean',
                'shapes' => ['nullable', 'array'],
                'shapes.*.id' => ['nullable', 'exists:diamond_shapes,id'],
                'shapes.*.icon_image' => ['nullable', 'string'],
                'shapes.*.icon_title' => ['nullable', 'string'],
                'shapes.*.icon_url' => ['nullable', 'string'],
            ]);

            $section = DiamondIconSection::findOrFail($diamond_icon_section_id);

            // Update basic fields
            $section->store_id = $validatedData['store_id'];
            $section->cms_page_id = $validatedData['cms_page_id'];

            $updatableFields = [
                'section_title',
                'title',
                'description',
                'buttons',
                'display_order',
                'is_active',
            ];

            foreach ($updatableFields as $field) {
                if (array_key_exists($field, $validatedData)) {
                    $section->{$field} = $validatedData[$field];
                }
            }

            $section->save();

            $updatedShapes = [];

            if (!empty($validatedData['shapes'])) {
                foreach ($validatedData['shapes'] as $shapeInput) {
                    $shape = !empty($shapeInput['id'])
                        ? DiamondShapes::findOrFail($shapeInput['id'])
                        : new DiamondShapes();

                    $shape->diamond_icon_section_id = $section->id;

                    if (isset($shapeInput['icon_title'])) {
                        $shape->icon_title = preg_replace('/[\[\]]/', '', $shapeInput['icon_title']);
                    }

                    if (isset($shapeInput['icon_url'])) {
                        $shape->icon_url = $shapeInput['icon_url'];
                    }

                    // Handle base64 icon image upload
                    if (!empty($shapeInput['icon_image'])) {
                        if (str_starts_with($shapeInput['icon_image'], 'data:')) {
                            // Delete old image if it exists
                            if (!empty($shape->icon_image)) {
                                FileUploadHelper::deleteFile(FileUploadHelper::getFileUrl($shape->icon_image));
                            }

                            $storedPath = FileUploadHelper::uploadBase64File($shapeInput['icon_image'], 'diamond-icons');
                            if ($storedPath) {
                                $shape->icon_image = FileUploadHelper::getFileUrl($storedPath); // store full URL
                            }
                        }
                        // else {
                        //     // If it's a relative path, convert to full URL
                        //     $shape->icon_image = FileUploadHelper::getFileUrl($shapeInput['icon_image']);
                        // }
                    }

                    $shape->save();

                    $updatedShapes[] = $shape;
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Diamond icon section updated successfully.',
                'data' => [
                    'section' => $section,
                    'shapes' => $updatedShapes,
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Diamond shape icon update error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'An error occurred while updating data.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function getDiamondIconSectionById(Request $request, $diamond_icon_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $section = DiamondIconSection::where('id', $diamond_icon_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$section) {
                return response()->json([
                    'status' => false,
                    'message' => 'Diamond Icon section not found.',
                ], 404);
            }

            // Attach related shapes with image URLs
            $shapes = DiamondShapes::where('diamond_icon_section_id', $section->id)->get()->map(function ($shape) {
                $shape->icon_image = $shape->icon_image;
                return $shape;
            });

            $section->shapes = $shapes;
            // dd($section);
            return response()->json([
                'status' => true,
                'data' => $section,
                'message' => 'Diamond Icon section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve Diamond Icon section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // updateOrder For update Diamond Order Section
    public function DiamondOrder(Request $request)
    {
        // Common validation for both GET and POST
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // Handle Update logic if extra parameters are present
        if ($request->isMethod('post') && $request->has(['diamond_icon_section_id', 'direction'])) {
            $request->validate([
                'diamond_icon_section_id' => 'required|exists:diamond_icon_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize to avoid gaps/duplicates
            $this->normalizeOrder(DiamondIconSection::class, $request->store_id, $request->cms_page_id);

            // Current section
            $current = DiamondIconSection::where('id', $request->diamond_icon_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find the sibling to swap with
            $sibling = DiamondIconSection::where('store_id', $request->store_id)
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

            // Swap orders
            [$current->display_order, $sibling->display_order] = [$sibling->display_order, $current->display_order];
            $current->save();
            $sibling->save();

            return response()->json(['status' => true, 'message' => 'Collection order updated successfully.']);
        }

        // Otherwise, it's a GET action – return ordered sections
        $sections = DiamondIconSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'section_title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }

    // Why Choose Section

    // public function storeWhyChooseSection(Request $request)
    // {
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'cms_page_id' => 'required|exists:cms_pages,id',
    //             'section_title' => 'nullable|string',
    //             'title' => 'nullable|string',
    //             'display_order' => 'nullable|string|min:0',

    //             // Left sections
    //             'left_sections.' => 'nullable|array',
    //             'left_sections.*.section_title' => 'nullable|string',
    //             'left_sections.*.title' => 'nullable|string',
    //             'left_sections.*.subtitle' => 'nullable|string',
    //             'left_sections.*.description' => 'nullable|string',
    //             'left_sections.*.buttons' => 'nullable|array',
    //             'left_sections.*.buttons.*.button_text' => 'nullable|string',
    //             'left_sections.*.buttons.*.button_url' => 'nullable|url',
    //             'left_sections.*.buttons.*.button_color' => 'nullable|string',
    //             'left_sections.*.buttons.*.button_text_color' => 'nullable|string',
    //             'left_sections.*.buttons.*.button_border' => 'nullable|string',
    //             'left_sections.*.buttons.*.button_hover_color' => 'nullable|string',

    //             'left_sections.*.file' => 'nullable|string',

    //             // Right sections
    //             'right_sections' => 'nullable|array',
    //             'right_sections.*.section_title' => 'nullable|string',
    //             'right_sections.*.title' => 'nullable|string',
    //             'right_sections.*.subtitle' => 'nullable|string',
    //             'right_sections.*.description' => 'nullable|string',
    //             'right_sections.*.buttons' => 'nullable|array',
    //             'right_sections.*.buttons.*.button_text' => 'nullable|string',
    //             'right_sections.*.buttons.*.button_url' => 'nullable|url',
    //             'right_sections.*.buttons.*.button_color' => 'nullable|string',
    //             'right_sections.*.buttons.*.button_text_color' => 'nullable|string',
    //             'right_sections.*.buttons.*.button_border' => 'nullable|string',
    //             'right_sections.*.buttons.*.button_hover_color' => 'nullable|string',
    //             'right_sections.*.file' => 'nullable|string',
    //         ]);

    //         if ($validator->fails()) {
    //             return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
    //         }

    //         $whyChoose = WhyChooseSection::create([
    //             'store_id' => $request->store_id,
    //             'cms_page_id' => $request->cms_page_id,
    //             'section_title' => $request->section_title,
    //             'title' => $request->title,
    //             'display_order' => $request->display_order ?? 0,
    //             'is_active' => $request->is_active ?? true,
    //         ]);

    //         if ($request->has('left_sections')) {
    //             $this->processSections($request->left_sections, 'left', $whyChoose);
    //         }

    //         if ($request->has('right_sections')) {
    //             $this->processSections($request->right_sections, 'right', $whyChoose);
    //         }

    //         // Optionally load relationships with full URLs
    //         $whyChoose->load(['why_choose_left_sections', 'why_choose_right_sections']);

    //         if ($whyChoose->why_choose_left_sections) {
    //             foreach ($whyChoose->why_choose_left_sections as $left) {
    //                 $left->file = $left->file ? FileUploadHelper::getFileUrl($left->file) : null;
    //             }
    //         }

    //         if ($whyChoose->why_choose_right_sections) {
    //             foreach ($whyChoose->why_choose_right_sections as $right) {
    //                 $right->file = $right->file ? FileUploadHelper::getFileUrl($right->file) : null;
    //             }
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Why Choose section created successfully.',
    //             'data' => $whyChoose,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to create Why Choose section.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    public function storeWhyChooseSection(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'why_choose_section_id' => 'nullable|exists:why_choose_sections,id', // New
                'store_id' => 'required_without:why_choose_section_id|exists:stores,id',
                'cms_page_id' => 'required_without:why_choose_section_id|exists:cms_pages,id',
                'section_title' => 'nullable|string',
                'title' => 'nullable|string',
                'display_order' => 'nullable|string|min:0',

                // Left Sections
                'left_sections' => 'nullable|array',
                'left_sections.*.section_title' => 'nullable|string',
                'left_sections.*.title' => 'nullable|string',
                'left_sections.*.subtitle' => 'nullable|string',
                'left_sections.*.description' => 'nullable|string',
                'left_sections.*.buttons' => 'nullable|array',
                'left_sections.*.buttons.*.button_text' => 'nullable|string',
                'left_sections.*.buttons.*.button_url' => 'nullable|url',
                'left_sections.*.buttons.*.button_color' => 'nullable|string',
                'left_sections.*.buttons.*.button_text_color' => 'nullable|string',
                'left_sections.*.buttons.*.button_border' => 'nullable|string',
                'left_sections.*.buttons.*.button_hover_color' => 'nullable|string',
                'left_sections.*.file' => 'nullable|string',

                // Right Sections
                'right_sections' => 'nullable|array',
                'right_sections.*.section_title' => 'nullable|string',
                'right_sections.*.title' => 'nullable|string',
                'right_sections.*.subtitle' => 'nullable|string',
                'right_sections.*.description' => 'nullable|string',
                'right_sections.*.buttons' => 'nullable|array',
                'right_sections.*.buttons.*.button_text' => 'nullable|string',
                'right_sections.*.buttons.*.button_url' => 'nullable|url',
                'right_sections.*.buttons.*.button_color' => 'nullable|string',
                'right_sections.*.buttons.*.button_text_color' => 'nullable|string',
                'right_sections.*.buttons.*.button_border' => 'nullable|string',
                'right_sections.*.buttons.*.button_hover_color' => 'nullable|string',
                'right_sections.*.file' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            // If why_choose_section_id is provided, fetch existing section
            if ($request->has('why_choose_section_id')) {
                $whyChoose = WhyChooseSection::findOrFail($request->why_choose_section_id);
            } else {
                // Create new WhyChooseSection
                $whyChoose = WhyChooseSection::create([
                    'store_id' => $request->store_id,
                    'cms_page_id' => $request->cms_page_id,
                    'section_title' => $request->section_title,
                    'title' => $request->title,
                    'display_order' => $request->display_order ?? 0,
                    'is_active' => $request->is_active ?? true,
                ]);
            }

            // Add Left Sections
            if ($request->has('left_sections')) {
                $this->processSections($request->left_sections, 'left', $whyChoose);
            }

            // Add Right Sections
            if ($request->has('right_sections')) {
                $this->processSections($request->right_sections, 'right', $whyChoose);
            }

            // Load relationships and update file URLs
            $whyChoose->load(['why_choose_left_sections', 'why_choose_right_sections']);

            foreach ($whyChoose->why_choose_left_sections as $left) {
                $left->file = $left->file ? $left->file : null;
            }

            foreach ($whyChoose->why_choose_right_sections as $right) {
                $right->file = $right->file ? $right->file : null;
            }

            return response()->json([
                'status' => true,
                'message' => $request->why_choose_section_id
                    ? 'Sections added to existing Why Choose section.'
                    : 'Why Choose section created successfully.',
                'data' => $whyChoose,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to store Why Choose section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function getWhyChooseSection(Request $request, $why_choose_section_id)
    {
        try {
            // Validate store and CMS page IDs
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            // Query with constraints
            $whyChoose = WhyChooseSection::where('id', $why_choose_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->with(['why_choose_left_sections', 'why_choose_right_sections'])
                ->first();





            if (!$whyChoose) {
                return response()->json([
                    'status' => false,
                    'message' => 'Why Choose section not found.',
                ], 404);
            }


            return response()->json([
                'status' => true,
                'data' => $whyChoose,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve Why Choose section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function updateWhyChooseStatus(Request $request, $why_choose_section_id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $whyChoose = WhyChooseSection::where('id', $why_choose_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$whyChoose) {
                return response()->json([
                    'status' => false,
                    'message' => 'Why Choose section not found.',
                ], 404);
            }

            $whyChoose->is_active = !$whyChoose->is_active;
            $whyChoose->save();

            return response()->json([
                'status' => true,
                'message' => 'Why Choose section status updated successfully.',
                'data' => $whyChoose,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update Why Choose section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateWhyChooseSection(Request $request, $why_choose_section_id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'section_title' => 'nullable|string',
                'title' => 'nullable|string',
                'display_order' => 'nullable|string|min:0',
                'is_active' => 'nullable|boolean',

                'left_sections' => 'nullable|array',
                'left_sections.*.id' => 'required|exists:why_choose_left_sections,id',
                'left_sections.*.section_title' => 'nullable|string',
                'left_sections.*.title' => 'nullable|string',
                'left_sections.*.subtitle' => 'nullable|string',
                'left_sections.*.description' => 'nullable|string',
                'left_sections.*.buttons' => 'nullable|array',
                'left_sections.*.file' => 'nullable|string',

                'right_sections' => 'nullable|array',
                'right_sections.*.id' => 'required|exists:why_choose_right_sections,id',
                'right_sections.*.section_title' => 'nullable|string',
                'right_sections.*.title' => 'nullable|string',
                'right_sections.*.subtitle' => 'nullable|string',
                'right_sections.*.description' => 'nullable|string',
                'right_sections.*.buttons' => 'nullable|array',
                'right_sections.*.file' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $whyChoose = WhyChooseSection::findOrFail($why_choose_section_id);

            $whyChoose->update(array_filter([
                'section_title' => $request->section_title,
                'title' => $request->title,
                'display_order' => $request->display_order,
                'is_active' => $request->is_active,
            ]));

            // Process LEFT sections (update only)
            foreach ($request->input('why_choose_left_sections', []) as $data) {

                $section = $whyChoose->why_choose_left_sections()->where('id', $data['id'])->first();

                if (!$section) continue;
                if (!empty($data['file']) && str_starts_with($data['file'], 'data:')) {
                    $filePath = FileUploadHelper::uploadBase64File($data['file'], 'why-choose/left');
                    if ($filePath) {
                        $data['file'] = FileUploadHelper::getFileUrl($filePath);
                        $data['file_type'] = pathinfo($filePath, PATHINFO_EXTENSION);
                    }
                } else {
                    unset($data['file']);
                }


                $section->update($data); // or fill()->save() if you prefer
            }


            // Process RIGHT sections (update only)
            foreach ($request->input('why_choose_right_sections', []) as $data) {
                $section = $whyChoose->why_choose_right_sections()->where('id', $data['id'])->first();

                if (!$section) continue;

                if (!empty($data['file']) && str_starts_with($data['file'], 'data:')) {
                    $filePath = FileUploadHelper::uploadBase64File($data['file'], 'why-choose/right');
                    if ($filePath) {
                        $data['file'] = FileUploadHelper::getFileUrl($filePath);
                        $data['file_type'] = pathinfo($filePath, PATHINFO_EXTENSION);
                    }
                } else {
                    unset($data['file']);
                }

                $section->update($data);
            }

            $whyChoose->load(['why_choose_left_sections', 'why_choose_right_sections']);

            return response()->json([
                'status' => true,
                'message' => 'Why Choose section updated successfully.',
                'data' => $whyChoose,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update Why Choose section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function whyChooseOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['why_choose_section_id', 'direction'])) {
            $request->validate([
                'why_choose_section_id' => 'required|exists:why_choose_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(WhyChooseSection::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = WhyChooseSection::where('id', $request->why_choose_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = WhyChooseSection::where('store_id', $request->store_id)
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

            return response()->json(['status' => true, 'message' => 'Why Choose section order updated successfully.']);
        }

        // Otherwise, handle GET (listing)
        $sections = WhyChooseSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'section_title', 'display_order']);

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
            ], 200);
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
                'display_order' => 'nullable|integer|min:0',

                'service_items' => 'nullable|array|min:1',
                'service_items.*.id' => 'required|exists:service_items,id',
                'service_items.*.title' => 'required|string',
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
            ], 200);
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

    // Loved By Section


    public function storeLovedBy(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'loved_by_section_id' => 'nullable|exists:loved_by_sections,id',
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',


                'title' => 'required_without:loved_by_section_id|string|nullable',
                'subtitle' => 'required_without:loved_by_section_id|string|nullable',
                'description' => 'required_without:loved_by_section_id|string|nullable',
                'display_order' => 'nullable|string|min:0',
                'items' => 'required|array|min:1',
                'items.*.file' => 'required|string',
                'items.*.file_url' => 'nullable|string',

            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }


            if ($request->filled('loved_by_section_id')) {
                $section = LovedBySection::find($request->loved_by_section_id);
            } else {
                $section = LovedBySection::create([
                    'store_id' => $request->store_id,
                    'cms_page_id' => $request->cms_page_id,
                    'title' => $request->title,
                    'subtitle' => $request->subtitle,
                    'description' => $request->description,
                    'display_order' => $request->display_order ?? 0,
                    'is_active' => $request->is_active ?? true,
                ]);
            }


            foreach ($request->items as $item) {
                $filePath = FileUploadHelper::uploadBase64File($item['file'], 'lovedby');
                if (!$filePath) {
                    continue;
                }

                $fileType = pathinfo($filePath, PATHINFO_EXTENSION);

                LovedByItems::create([
                    'loved_by_section_id' => $section->id,
                    'file' => FileUploadHelper::getFileUrl($filePath),
                    'file_type' => $fileType,
                    'file_url' => $item['file_url'] ?? null,
                    'is_active' => $item['is_active'] ?? true,
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => $request->filled('loved_by_section_id')
                    ? 'Items added to existing Loved By section.'
                    : 'Loved By section created successfully.',
                'data' => $section->load('LovedByItems'),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to process Loved By section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateLovedBy(Request $request, $loved_by_section_id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
                'title' => 'nullable|string',
                'subtitle' => 'nullable|string',
                'description' => 'nullable|string',
                'display_order' => 'nullable|string|min:0',
                'items' => 'nullable|array',
                'items.*.id' => 'required|exists:loved_by_items,id',
                'items.*.file' => 'nullable|string',
                'items.*.file_url' => 'nullable|string',

            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $section = LovedBySection::findOrFail($loved_by_section_id);

            // ✅ Update section
            $section->update([
                'store_id' => $request->store_id,
                'cms_page_id' => $request->cms_page_id,
                'title' => $request->title ?? $section->title,
                'subtitle' => $request->subtitle ?? $section->subtitle,
                'description' => $request->description ?? $section->description,
                'display_order' => $request->display_order ?? $section->display_order ?? 0,
                'is_active' => $request->is_active ?? $section->is_active ?? true,
            ]);

            // ✅ Update only existing items
            if ($request->filled('items')) {
                foreach ($request->items as $item) {
                    $existingItem = LovedByItems::where('id', $item['id'])
                        ->where('loved_by_section_id', $section->id)
                        ->first();

                    if ($existingItem) {
                        $filePath = $existingItem->file;
                        $fileType = $existingItem->file_type;

                        if (!empty($item['file'])) {
                            $filePathRaw = FileUploadHelper::uploadBase64File($item['file'], 'lovedby');
                            if ($filePathRaw) {
                                $fileType = pathinfo($filePathRaw, PATHINFO_EXTENSION);
                                $filePath = FileUploadHelper::getFileUrl($filePathRaw);
                            }
                        }

                        $existingItem->update([
                            'file' => $filePath,
                            'file_type' => $fileType,
                            'file_url' => $item['file_url'] ?? $existingItem->file_url,
                            'is_active' => $item['is_active'] ?? $existingItem->is_active,
                        ]);
                    }
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Loved By section updated successfully.',
                'data' => $section->load('LovedByItems'),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update Loved By section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateLovedByStatus(Request $request, $lovedBy_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'
            ]);

            $lovedBy = LovedBySection::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $lovedBy_id)
                ->firstOrFail();

            $lovedBy->is_active = $lovedBy->is_active ? 0 : 1;
            $lovedBy->save();

            return response()->json([
                'is_active' => true,
                'message' => 'LovedBy Section status updated successfully.',
                'data' => $lovedBy,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update LovedBy Sectionstatus.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function getLovedByById(Request $request, $lovedBy_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id',
            ]);

            $lovedBy = LovedBySection::with('LovedByItems') // Load related items
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $lovedBy_id)
                ->first();

            if (!$lovedBy) {
                return response()->json([
                    'status' => false,
                    'message' => 'Loved By section not found.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $lovedBy,
                'message' => 'Loved By section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve Loved By section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Loved By display_order
    public function LovedByOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['lovedBy_id', 'direction'])) {
            $request->validate([
                'lovedBy_id' => 'required|exists:loved_by_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(LovedBySection::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = LovedBySection::where('id', $request->lovedBy_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = LovedBySection::where('store_id', $request->store_id)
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
        $sections = LovedBySection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'description', 'title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }
}
