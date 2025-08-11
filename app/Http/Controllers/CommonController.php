<?php

namespace App\Http\Controllers;

use App\Helpers\FileUploadHelper;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Branding;
use App\Models\CmsPages;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FooterCopyright;
use App\Models\FooterLinks;
use App\Models\FooterSections;
use App\Models\HeroSection;
use App\Models\Newsletter;
use App\Models\PaymentOption;
use App\Models\SocialItems;
use App\Models\SocialSection;
use App\Models\Store;
use Exception;
use Faker\Core\File;
use Faker\Provider\ar_EG\Payment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CommonController extends Controller
{
    // public function getCommonFooter($storeId)
    // {
    //     $cmsPages = CmsPages::with([
    //         'footerSection' => function ($q) {
    //             $q->with('links');
    //         },
    //         'FooterCopyright',
    //     ])
    //         ->where('store_id', $storeId)
    //         ->get();

    //     if ($cmsPages->isEmpty()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'No CMS footer data found for this store.',
    //         ], 404);
    //     }

    //     $footerData = [
    //         'footerSection' => $cmsPages->pluck('footerSection')->flatten()->map(function ($section) {
    //             $section['links'] = $section['links'] ?? [];
    //             return $section;
    //         })->values(),
    //         'FooterCopyright' => $cmsPages->pluck('FooterCopyright')->flatten()->values(),
    //     ];

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Footer sections fetched successfully.',
    //         'data' => $footerData,
    //     ], 200);
    // }
    // public function getCommonFooter($storeId)
    // {
    //     $cmsPages = CmsPages::with([
    //         'footerSection' => function ($q) {
    //             $q->with('links');
    //         },
    //         'FooterCopyright',
    //         'paymentOption'
    //     ])
    //         ->where('store_id', $storeId)
    //         ->get();

    //     if ($cmsPages->isEmpty()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'No CMS footer data found for this store.',
    //         ], 404);
    //     }

    //     // Get all footer sections and copyright
    //     $footerSections = $cmsPages->pluck('footerSection')->flatten()->values();
    //     $copyrightData = $cmsPages->pluck('FooterCopyright')->flatten()->first();
    //     $paymentOption = $cmsPages->pluck('paymentOption')->flatten()->first();

    //     // Extract first logo and copyright title
    //     $logo = optional($footerSections->first())->logo;
    //     $footerCopyrightTitle = optional($copyrightData)->title;

    //     // Build footer section array without logo/copyright inside each section
    //     $filteredSections = $footerSections->map(function ($section) {
    //         return [
    //             'id' => $section->id,
    //             'store_id' => $section->store_id,
    //             'title' => $section->title,
    //             'title_color' => $section->title_color,
    //             'display_order' => $section->display_order,
    //             'is_active' => $section->is_active,
    //             'created_at' => $section->created_at,
    //             'updated_at' => $section->updated_at,
    //             'links' => $section->links->map(function ($link) {
    //                 return [
    //                     'id' => $link->id,
    //                     'footer_section_id' => $link->footer_section_id,
    //                     'subtitle' => $link->subtitle,
    //                     'url' => $link->url,
    //                     'title_color' => $link->title_color,
    //                     'display_order' => $link->display_order,
    //                     'created_at' => $link->created_at,
    //                     'updated_at' => $link->updated_at,
    //                 ];
    //             }),
    //         ];
    //     });

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'Footer sections fetched successfully.',
    //         'data' => [
    //             'logo' => $logo,
    //             'footer_copyright_title' => $footerCopyrightTitle,
    //             'footerSection' => $filteredSections,
    //         ],
    //     ], 200);
    // }


    public function getCommonFooter($storeId)
    {
        $cmsPages = CmsPages::with([
            'footerSection' => function ($q) {
                $q->with('links');
            },
            'FooterCopyright',
            'paymentOption'
        ])
            ->where('store_id', $storeId)
            ->get();

        if ($cmsPages->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No CMS footer data found for this store.',
            ], 404);
        }

        // Get all footer sections and copyright
        $footerSections = $cmsPages->pluck('footerSection')->flatten()->values();
        $copyrightData = $cmsPages->pluck('FooterCopyright')->flatten()->first();
        $paymentOption = $cmsPages->pluck('paymentOption')->flatten()->first();

        // Extract first logo and copyright title
        $logo = optional($footerSections->first())->logo;
        $footerCopyrightTitle = optional($copyrightData)->title;

        // Build footer section array without logo/copyright inside each section
        $filteredSections = $footerSections->map(function ($section) {
            return [
                'id' => $section->id,
                'store_id' => $section->store_id,
                'title' => $section->title,
                'title_color' => $section->title_color,
                'display_order' => $section->display_order,
                'is_active' => $section->is_active,
                'created_at' => $section->created_at,
                'updated_at' => $section->updated_at,
                'links' => $section->links->map(function ($link) {
                    return [
                        'id' => $link->id,
                        'footer_section_id' => $link->footer_section_id,
                        'title' => $link->title,
                        'subtitle' => $link->subtitle,
                        'url' => $link->url,
                        'title_color' => $link->title_color,
                        'display_order' => $link->display_order,
                        'created_at' => $link->created_at,
                        'updated_at' => $link->updated_at,
                    ];
                }),
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Footer sections fetched successfully.',
            'data' => [
                'store_id' => $storeId,
                'logo' => $logo,
                'footer_copyright_title' => $footerCopyrightTitle,
                'footerSection' => $filteredSections,
                'paymentOption' => $paymentOption
            ],
        ], 200);
    }



    // Blog Manager with Hero Common Section

    public function getCommonBlogNHero(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'slug' => 'required|in:blog,cmspage',
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'nullable|integer|exists:cms_pages,id',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $slug = $request->input('slug');
            $storeId = $request->input('store_id');
            $cmsPageId = $request->input('cms_page_id');

            // ❌ Enforce additional validation logic
            if ($slug === 'cmspage' && !$cmsPageId) {
                return response()->json([
                    'status' => false,
                    'errors' => [
                        'cms_page_id' => ['cms_page_id is required when slug is "cmspage".']
                    ]
                ], 422);
            }

            if ($slug === 'blog' && $request->has('cms_page_id')) {
                return response()->json([
                    'status' => false,
                    'errors' => [
                        'cms_page_id' => ['cms_page_id must not be provided when slug is "blog".']
                    ]
                ], 422);
            }

            // Validate CMS page ownership (if provided)
            if ($slug === 'cmspage') {
                $cmsPageExists = CmsPages::where('id', $cmsPageId)->where('store_id', $storeId)->exists();
                if (!$cmsPageExists) {
                    return response()->json([
                        'status' => false,
                        'message' => 'CMS Page does not belong to the given store.',
                    ], 404);
                }
            }

            // Fetch Hero Section
            $heroQuery = HeroSection::where('store_id', $storeId);

            if ($slug === 'cmspage') {
                $heroQuery->where('cms_page_id', $cmsPageId);
            } else {
                $heroQuery->whereNull('cms_page_id');
            }

            $heroSection = $heroQuery->get();

            // Fetch Blog Categories + Blogs only if slug is blog
            $blogCategories = [];
            if ($slug === 'blog') {
                $blogCategories = BlogCategory::where('store_id', $storeId)
                    ->where('is_active', true)
                    ->with('blogs')
                    ->get();
            }

            return response()->json([
                'status' => true,
                'message' => 'Data fetched successfully.',
                'data' => [
                    'heroSection' => $heroSection,
                    'blogCategory' => $blogCategories,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Something went wrong.',
                'error' => $e->getMessage(),
            ], 500);
        }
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

    protected function normalizeFooterOrder($storeId)
    {
        $sections = FooterSections::where('store_id', $storeId)
            ->orderBy('display_order')
            ->get();

        foreach ($sections as $index => $section) {
            $section->display_order = $index;
            $section->save();
        }
    }

    // Newsletter Section

    public function storeNewsletter(Request $request)
    {
        try {
            $validated = validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'title' => 'nullable|string',
                'subtitle' => 'nullable|string',
                'email' => 'nullable|email',
                'description' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|url',
                'buttons.*.button_hover_color' => 'nullable|string',

            ]);

            if ($validated->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validated->errors(),
                ]);
            }
            $newsletter = Newsletter::create([
                'store_id' => $request->store_id,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'email' => $request->email,
                'description' => $request->description,
                'buttons' => $request->buttons,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Newsletter created successfully',
                'data' => $newsletter
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to create newsletter',
                'error' => $e->getMessage(),
            ]);
        }
    }


    public function updateNewsletter(Request $request, $newsletter_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'title' => 'nullable|string',
                'subtitle' => 'nullable|string',
                'email' => 'nullable|email',
                'description' => 'nullable|string',
                'buttons' => 'nullable|array',
                'buttons.*.button_text' => 'nullable|string',
                'buttons.*.button_color' => 'nullable|string',
                'buttons.*.button_text_color' => 'nullable|string',
                'buttons.*.button_border' => 'nullable|string',
                'buttons.*.button_url' => 'nullable|url',
                'buttons.*.button_hover_color' => 'nullable|string',

            ]);

            $newsletter = Newsletter::findOrFail($newsletter_id);
            $newsletter->update([
                'store_id' => $request->store_id,
                'title' => $request->title,
                'subtitle' => $request->subtitle,
                'email' => $request->email,
                'description' => $request->description,
                'buttons' => $request->buttons,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Newsletter and socials updated successfully',
                'data' => $newsletter
            ]);

            // return response()->json([
            //     'status' => true,
            //     'message' => 'Newsletter updated successfully',
            //     'data' => $newsletter,
            // ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'failed to update newsletter',
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function updateNewsletterStatus(Request $request, $newsletter_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_page_id' => 'required|exists:cms_pages,id'

            ]);

            $newsletter = Newsletter::where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->where('id', $newsletter_id)
                ->firstOrFail();

            $newsletter->is_active = $newsletter->is_active ? 0 : 1;
            $newsletter->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Newsletter section status updated successfully.',
                'data' => $newsletter,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update newsletter section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function getNewsletterById(Request $request, $newsletter_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',

            ]);

            $newsletter = Newsletter::where('store_id', $request->store_id)

                ->where('id', $newsletter_id)
                ->first();

            if (!$newsletter) {
                return response()->json([
                    'status' => false,
                    'message' => 'Newsletter section not found.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $newsletter,
                'message' => 'Newsletter section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve newsletter section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function getNewsletter(Request $request, $store_id)
    {
        try {
            // Validate that the store_id from the route exists
            $store = Store::findOrFail($store_id);

            // Retrieve newsletters associated with the store
            $newsletters = Newsletter::where('store_id', $store_id)->get();
            return response()->json([
                'status' => true,
                'data' =>  $newsletters,
                'message' => 'Newsletter sections and socials retrieved successfully.',
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Store not found.',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve newsletter sections.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    //Newsletter display_order

    public function newsletterOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['newsletter_id', 'direction'])) {
            $request->validate([
                'newsletter_id' => 'required|exists:newsletters,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(Newsletter::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = Newsletter::where('id', $request->newsletter_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = Newsletter::where('store_id', $request->store_id)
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
        $sections = Newsletter::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'email', 'title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }





    //SOCIAL SECTION

    public function storeSocials(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'title' => 'nullable|string',
                'display_order' => 'nullable|integer|min:0',
                'social_section_id' => 'nullable|exists:social_sections,id',
                'is_active' => 'nullable|boolean',
                'socials' => 'nullable|array',
                'socials.*.social_icon' => 'nullable|string',
                'socials.*.social_url' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $socialSection = null;

            // If updating existing section
            if ($request->filled('social_section_id')) {
                $socialSection = SocialSection::find($request->social_section_id);

                // Update only provided fields (do not overwrite with null)
                $updateData = [];
                if ($request->has('title')) $updateData['title'] = $request->title;
                if ($request->has('display_order')) $updateData['display_order'] = $request->display_order;
                if ($request->has('is_active')) $updateData['is_active'] = $request->is_active;

                if (!empty($updateData)) {
                    $socialSection->update($updateData);
                }
            } else {
                // Create new section
                $socialSection = SocialSection::create([
                    'store_id' => $request->store_id,
                    'title' => $request->title,
                    'display_order' => $request->display_order ?? 0,
                    'is_active' => $request->is_active ?? true,
                ]);
            }

            // Handle SocialItems
            if ($request->has('socials') && is_array($request->socials)) {
                foreach ($request->socials as $item) {
                    $iconPath = null;

                    if (!empty($item['social_icon'])) {
                        $iconPath = FileUploadHelper::uploadBase64File($item['social_icon'], 'socials');
                    }

                    SocialItems::create([
                        'social_section_id' => $socialSection->id,
                        'social_icon' => FileUploadHelper::getFileUrl($iconPath),
                        'social_url' => $item['social_url'] ?? null,
                        'is_active' => 1,
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => $request->filled('social_section_id')
                    ? 'Social section updated and items added.'
                    : 'Social section created successfully.',
                'data' => $socialSection->load('socialItems'),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Social section/store failed', ['error' => $e->getMessage()]);
            return response()->json(['status' => false, 'message' => 'Failed to store social section or items.'], 500);
        }
    }
    public function updateSocials(Request $request, $social_section_id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',

                'title' => 'nullable|string',
                'display_order' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean',
                'socials' => 'nullable|array',
                'socials.*.id' => 'nullable|exists:social_items,id',
                'socials.*.social_icon' => 'nullable|string', // Base64 format
                'socials.*.social_url' => 'nullable|string',
                'socials.*.is_active' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            $socialSection = SocialSection::where('store_id', $request->store_id)
                ->where('id', $social_section_id)
                ->firstOrFail();

            // Update social section fields
            $updateData = [];
            if ($request->has('title')) $updateData['title'] = $request->title;
            if ($request->has('display_order')) $updateData['display_order'] = $request->display_order;
            if ($request->has('is_active')) $updateData['is_active'] = $request->is_active;

            if (!empty($updateData)) {
                $socialSection->update($updateData);
            }

            // Handle SocialItems (update or create)
            if ($request->has('socials') && is_array($request->socials)) {
                foreach ($request->socials as $item) {
                    $iconPath = null;

                    if (!empty($item['social_icon'])) {
                        $iconPath = FileUploadHelper::uploadBase64File($item['social_icon'], 'socials');
                    }

                    $data = [
                        'social_section_id' => $socialSection->id,
                        'social_url' => $item['social_url'] ?? null,
                        'is_active' => $item['is_active'] ?? true,
                    ];

                    if ($iconPath) {
                        $data['social_icon'] = FileUploadHelper::getFileUrl($iconPath);
                    }

                    if (!empty($item['id'])) {
                        // Update existing item
                        $existingItem = SocialItems::where('id', $item['id'])
                            ->where('social_section_id', $socialSection->id)
                            ->first();

                        if ($existingItem) {
                            $existingItem->update($data);
                        }
                    }
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Social section and items updated successfully.',
                'data' => $socialSection->load('socialItems'),
            ], 200);
        } catch (\Exception $e) {
            Log::error('Update social section failed', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => false,
                'message' => 'Failed to update social section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getSocialById(Request $request, $social_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',

            ]);

            $social = SocialSection::where('store_id', $request->store_id)
                ->where('id', $social_section_id)
                ->with('socialItems')
                ->first();

            if (!$social) {
                return response()->json([
                    'status' => false,
                    'message' => 'Social section not found.',
                ], 404);
            }

            // Add public URL to social icon
            $social->social_icon = $social->social_icon
                ? FileUploadHelper::getFileUrl($social->social_icon)
                : null;

            return response()->json([
                'status' => true,
                'data' => $social,
                'message' => 'Social section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve social section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    //Social Section display_order

    public function socialOrder(Request $request)
    {
        // Base validation for both actions
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_page_id' => 'required|exists:cms_pages,id',
        ]);

        // If update action (POST + has direction + section_id)
        if ($request->isMethod('post') && $request->has(['social_section_id', 'direction'])) {
            $request->validate([
                'social_section_id' => 'required|exists:social_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize the display_order
            $this->normalizeOrder(SocialSection::class, $request->store_id, $request->cms_page_id);

            // Find current section
            $current = SocialSection::where('id', $request->social_section_id)
                ->where('store_id', $request->store_id)
                ->where('cms_page_id', $request->cms_page_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            // Find sibling to swap with
            $sibling = SocialSection::where('store_id', $request->store_id)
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
        $sections = SocialSection::where('store_id', $request->store_id)
            ->where('cms_page_id', $request->cms_page_id)
            ->orderBy('display_order')
            ->get(['id', 'social_icon', 'social_url', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }





    //Footer Section

    // public function storeFooter(Request $request)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $validated = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'title' => 'nullable|string',
    //             'title_color' => 'nullable|string',
    //             'logo' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4,webm,ogg,svg',
    //             'links' => 'nullable|array',
    //             'links.*.subtitle' => 'nullable|string',
    //             'links.*.url' => 'nullable|string',
    //             'links.*.title_color' => 'nullable|string',


    //         ]);
    //         if ($validated->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => $validated->errors(),
    //             ]);
    //         }

    //         $logo = null;
    //         if ($request->hasFile('logo')) {
    //             $logo = FileUploadHelper::uploadFile($request, 'logo', 'footer');
    //         }

    //         $footer = FooterSections::create([
    //             'store_id' => $request->store_id,
    //             'title' => $request->title,
    //             'title_color' => $request->title_color,
    //             'logo' => $logo
    //         ]);

    //         if ($request->has('links')) {
    //             foreach ($request->links as $index =>  $link) {
    //                 FooterLinks::create([
    //                     'footer_section_id' => $footer->id,
    //                     'subtitle' => $link['subtitle'] ?? null,
    //                     'url' => $link['url'] ?? null,
    //                     'title_color' => $link['title_color'] ?? null,
    //                     'display_order' => $index,

    //                 ]);
    //             }
    //         }
    //         DB::commit();
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Create Successfully',
    //             'data' => $footer->load('links')
    //         ], 200);
    //     } catch (Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to create',
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    // }

    public function storeFooter(Request $request)
    {
        DB::beginTransaction();
        try {
            $validated = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'title' => 'nullable|string',
                'title_color' => 'nullable|string',
                'logo' => 'nullable|string', // Accept base64 string
                'footer_copyright_title' => 'nullable|string',
                'links' => 'nullable|array',
                'links.*.subtitle' => 'nullable|string',
                'links.*.url' => 'nullable|string',
                'links.*.title_color' => 'nullable|string',
                'links.*.display_order' => 'nullable|string',

            ]);

            if ($validated->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validated->errors(),
                ]);
            }

            $logo = null;
            if ($request->filled('logo') && is_string($request->logo)) {
                $logoPath = FileUploadHelper::uploadBase64File($request->logo, 'footer');
                if ($logoPath) {
                    $logo = FileUploadHelper::getFileUrl($logoPath);
                }
            }

            $footer = FooterSections::create([
                'store_id' => $request->store_id,
                'title' => $request->title,
                'title_color' => $request->title_color,
                // 'logo' => $logo,
                // 'footer_copyright_title' => $request->footer_copyright_title
            ]);

            if ($request->has('links')) {
                foreach ($request->links as $index => $link) {
                    FooterLinks::create([
                        'footer_section_id' => $footer->id,
                        'title' => $footer->title,
                        'subtitle' => $link['subtitle'] ?? null,
                        'url' => $link['url'] ?? null,
                        'title_color' => $link['title_color'] ?? null,
                        'display_order' => $index,
                    ]);
                }
            }

            DB::commit();

            // return response()->json([
            //     'status' => true,
            //     'message' => 'Create Successfully',
            //     'data' => [
            //     'store_id' => $request->store_id,
            //         'id' => $footer->id,
            //         'logo' => $logo,
            //         'footer_copyright_title' => $request->footer_copyright_title,
            //         'footerSection' => [
            //             $footer->load('links')
            //         ]
            //     ]
            // ], 200);
            $footer->load('links');

            return response()->json([
                'status' => true,
                'message' => 'Create Successfully',
                'data' => [
                    'id' => $footer->id,
                    'store_id' => $footer->store_id,
                    'logo' => $logo,
                    'footer_copyright_title' => $request->footer_copyright_title,
                    'footerSection' => [
                        [
                            'title' => $footer->title,
                            'title_color' => $footer->title_color,
                            'display_order' => $footer->display_order,
                            'is_active' => $footer->is_active,
                            'created_at' => $footer->created_at,
                            'updated_at' => $footer->updated_at,
                            'links' => $footer->links
                        ]
                    ]
                ]
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Failed to create',
                'error' => $e->getMessage(),
            ]);
        }
    }

    // public function updateFooter(Request $request, $footer_section_id)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $validated = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'title' => 'nullable|string',
    //             'title_color' => 'nullable|string',
    //             'logo' => 'nullable|string', // base64 string
    //             'footer_copyright_title' => 'nullable|string',
    //             'links' => 'nullable|array',
    //             'links.*.id' => 'nullable|integer|exists:footer_links,id',
    //             'links.*.subtitle' => 'nullable|string',
    //             'links.*.url' => 'nullable|string',
    //             'links.*.title_color' => 'nullable|string',
    //         ]);

    //         if ($validated->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => $validated->errors(),
    //             ]);
    //         }

    //         $footer = FooterSections::findOrFail($footer_section_id);

    //         if ($request->filled('logo') && is_string($request->logo) && $request->logo !== $footer->logo) {
    //             FileUploadHelper::deleteFile($footer->logo);
    //             $logoPath = FileUploadHelper::uploadBase64File($request->logo, 'footer');
    //             if ($logoPath) {
    //                 $footer->logo = FileUploadHelper::getFileUrl($logoPath);
    //             }
    //         }


    //         // Update footer fields
    //         $footer->store_id = $request->store_id;
    //         $footer->title = $request->title;
    //         $footer->title_color = $request->title_color;
    //         $footer->footer_copyright_title = $request->footer_copyright_title;
    //         $footer->save();

    //         // Update links (individually)
    //         if ($request->has('links')) {
    //             $submittedIds = [];

    //             foreach ($request->links as $index => $linkData) {
    //                 if (isset($linkData['id'])) {
    //                     // Update existing link
    //                     $link = FooterLinks::where('footer_section_id', $footer->id)
    //                         ->where('id', $linkData['id'])
    //                         ->first();

    //                     if ($link) {

    //                         $link->subtitle = $linkData['subtitle'] ?? null;
    //                         $link->url = $linkData['url'] ?? null;
    //                         $link->title_color = $linkData['title_color'] ?? null;
    //                         $link->display_order = $index;
    //                         $link->save();
    //                         $submittedIds[] = $link->id;
    //                     }
    //                 } else {
    //                     // Create new link
    //                     $newLink = FooterLinks::create([
    //                         'footer_section_id' => $footer->id,
    //                         'title' => $footer->title,
    //                         'subtitle' => $linkData['subtitle'] ?? null,
    //                         'url' => $linkData['url'] ?? null,
    //                         'title_color' => $linkData['title_color'] ?? null,
    //                         'display_order' => $index,
    //                     ]);
    //                     $submittedIds[] = $newLink->id;
    //                 }
    //             }

    //             FooterLinks::where('footer_section_id', $footer->id)
    //                 ->whereNotIn('id', $submittedIds)
    //                 ->delete();
    //         }

    //         DB::commit();

    //         $footer->load('links');

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Footer updated successfully',
    //             'data' => [
    //                 'id' => $footer->id,
    //                 'store_id' => $footer->store_id,
    //                 'logo' => $footer->logo,
    //                 'footer_copyright_title' => $footer->footer_copyright_title,
    //                 'footerSection' => [
    //                     [
    //                         // 'id' => $footer->id,
    //                         // 'store_id' => $footer->store_id,
    //                         'title' => $footer->title,
    //                         'title_color' => $footer->title_color,
    //                         'display_order' => $footer->display_order,
    //                         'is_active' => $footer->is_active,
    //                         'created_at' => $footer->created_at,
    //                         'updated_at' => $footer->updated_at,
    //                         'links' => $footer->links
    //                     ]
    //                 ]
    //             ]
    //         ], 200);
    //     } catch (Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to update footer',
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    // }

    public function updateFooter(Request $request, $footer_section_id)
{
    DB::beginTransaction();
    try {
        $validated = Validator::make($request->all(), [
            'store_id' => 'required|exists:stores,id',
            'title' => 'nullable|string',
            'title_color' => 'nullable|string',
            'logo' => 'nullable|string', // base64 string
            'footer_copyright_title' => 'nullable|string',
            'links' => 'nullable|array',
            'links.*.id' => 'nullable|integer|exists:footer_links,id',
            'links.*.subtitle' => 'nullable|string',
            'links.*.url' => 'nullable|string',
            'links.*.title_color' => 'nullable|string',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validated->errors(),
            ]);
        }

        $footer = FooterSections::findOrFail($footer_section_id);

        // Handle logo update
        if ($request->filled('logo') && is_string($request->logo) && $request->logo !== $footer->logo) {
            FileUploadHelper::deleteFile($footer->logo);
            $logoPath = FileUploadHelper::uploadBase64File($request->logo, 'footer');
            if ($logoPath) {
                $footer->logo = FileUploadHelper::getFileUrl($logoPath);
            }
        }

        // Update footer fields
        $footer->store_id = $request->store_id;
        $footer->title = $request->title;
        $footer->title_color = $request->title_color;
        $footer->footer_copyright_title = $request->footer_copyright_title;
        $footer->save();

        // ✅ Bulk update all existing footer links to match updated section title
        FooterLinks::where('footer_section_id', $footer->id)
            ->update(['title' => $footer->title]);

        // Update links individually if provided
        if ($request->has('links')) {
            $submittedIds = [];

            foreach ($request->links as $index => $linkData) {
                if (isset($linkData['id'])) {
                    // Update existing link
                    $link = FooterLinks::where('footer_section_id', $footer->id)
                        ->where('id', $linkData['id'])
                        ->first();

                    if ($link) {
                        $link->subtitle = $linkData['subtitle'] ?? null;
                        $link->url = $linkData['url'] ?? null;
                        $link->title_color = $linkData['title_color'] ?? null;
                        $link->display_order = $index;
                        $link->save();
                        $submittedIds[] = $link->id;
                    }
                } else {
                    // Create new link with updated footer title
                    $newLink = FooterLinks::create([
                        'footer_section_id' => $footer->id,
                        'title' => $footer->title,
                        'subtitle' => $linkData['subtitle'] ?? null,
                        'url' => $linkData['url'] ?? null,
                        'title_color' => $linkData['title_color'] ?? null,
                        'display_order' => $index,
                    ]);
                    $submittedIds[] = $newLink->id;
                }
            }

            FooterLinks::where('footer_section_id', $footer->id)
                ->whereNotIn('id', $submittedIds)
                ->delete();
        }

        DB::commit();

        $footer->load('links');

        return response()->json([
            'status' => true,
            'message' => 'Footer updated successfully',
            'data' => [
                'id' => $footer->id,
                'store_id' => $footer->store_id,
                'logo' => $footer->logo,
                'footer_copyright_title' => $footer->footer_copyright_title,
                'footerSection' => [
                    [
                        'title' => $footer->title,
                        'title_color' => $footer->title_color,
                        'display_order' => $footer->display_order,
                        'is_active' => $footer->is_active,
                        'created_at' => $footer->created_at,
                        'updated_at' => $footer->updated_at,
                        'links' => $footer->links
                    ]
                ]
            ]
        ], 200);
    } catch (Exception $e) {
        DB::rollBack();
        return response()->json([
            'status' => false,
            'message' => 'Failed to update footer',
            'error' => $e->getMessage(),
        ]);
    }
}





    public function updateFooterStatus(Request $request, $footer_section_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $footer = FooterSections::where('store_id', $request->store_id)
                ->where('id', $footer_section_id)
                ->firstOrFail();

            $footer->is_active = $footer->is_active ? 0 : 1;
            $footer->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Footer section status updated successfully.',
                'data' => $footer,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update footer section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // public function getFooterById(Request $request, $footer_section_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $footerSections = FooterSections::with('links')
    //         ->where('store_id', $request->store_id)
    //         ->where('id', $footer_section_id)
    //         ->whereHas('links') // ensure it has at least one link
    //         ->first();



    //         if (!$footerSections) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Footer section not found.',
    //             ], 404);
    //         }

    //         // // Convert logo path to full URL
    //         // $footer->logo = $footer->logo
    //         //     ? FileUploadHelper::getFileUrl($footer->logo)
    //         //     : null;

    //         return response()->json([
    //             'status' => true,
    //             'data' => $footerSections,
    //             'message' => 'Footer section retrieved successfully.',
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to retrieve footer section.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    public function getFooterById(Request $request, $footer_section_id)
    {
        try {
            $validated = $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $footerSection = FooterSections::with('links')
                ->where('store_id', $validated['store_id'])
                ->where('id', $footer_section_id)
                ->whereHas('links') // ensure at least one link
                ->first();

            if (!$footerSection) {
                return response()->json([
                    'status' => false,
                    'message' => 'Footer section not found or has no links.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'message' => 'Footer updated successfully',
                'data' => [
                    'id' => $footerSection->id,
                    'store_id' => $footerSection->store_id,
                    'logo' => $footerSection->logo,
                    'footer_copyright_title' => $footerSection->footer_copyright_title,
                    'footerSection' => [
                        [
                            // 'id' => $footerSection->id,
                            // 'store_id' => $footerSection->store_id,
                            'title' => $footerSection->title,
                            'title_color' => $footerSection->title_color,
                            'display_order' => $footerSection->display_order,
                            'is_active' => $footerSection->is_active,
                            'created_at' => $footerSection->created_at,
                            'updated_at' => $footerSection->updated_at,
                            'links' => $footerSection->links
                        ]
                    ]
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve footer section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    //Footer  Section display_order
    public function footerOrder(Request $request)
    {
        $request->validate([
            'store_id' => 'required|exists:stores,id',
        ]);

        if ($request->isMethod('post') && $request->has(['footer_section_id', 'direction'])) {
            $request->validate([
                'footer_section_id' => 'required|exists:footer_sections,id',
                'direction' => 'required|in:up,down',
            ]);

            // Normalize first
            $this->normalizeFooterOrder($request->store_id);

            $current = FooterSections::where('id', $request->footer_section_id)
                ->where('store_id', $request->store_id)
                ->first();

            if (!$current) {
                return response()->json(['status' => false, 'message' => 'Section not found'], 404);
            }

            $sibling = FooterSections::where('store_id', $request->store_id)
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

        // GET case: list sections
        $sections = FooterSections::where('store_id', $request->store_id)
            ->orderBy('display_order')
            ->get(['id', 'title', 'display_order']);

        return response()->json([
            'status' => true,
            'data' => $sections,
        ]);
    }







    // // Footer Copyright Section
    // public function storefooterCopyright(Request $request)
    // {
    //     // dd($request->all());
    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'title' => 'nullable|string',

    //         ]);

    //         if ($validator->fails()) {
    //             return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
    //         }



    //         $footercopyright = FooterCopyright::create([
    //             'store_id' => $request->store_id,
    //             'title' => $request->title,


    //         ]);

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'footer copyright section created successfully.',
    //             'data' => $footercopyright,
    //         ], 201);
    //     } catch (\Exception $e) {
    //         return response()->json(['status' => false, 'message' => 'Failed to create footer copyright section.'], 500);
    //     }
    // }

    // public function getfooterCopyright(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $footercopyright = FooterCopyright::where('store_id', $request->store_id)
    //             ->get();

    //         if ($footercopyright->isEmpty()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'footer copyright sections not found.',
    //             ], 404);
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'footer copyright sections retrieved successfully.',
    //             'data' => $footercopyright,
    //         ], 200);
    //     } catch (Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to retrieve social sections.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    // public function updatefooterCopyright(Request $request, $footer_copyright_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //             'title' => 'nullable|string',

    //         ]);

    //         $footerCopyright = FooterCopyright::where('store_id', $request->store_id)

    //             ->where('id', $footer_copyright_id)
    //             ->firstOrFail();

    //         $updateData = [
    //             'store_id' => $request->store_id,
    //             'title' => $request->title,
    //         ];


    //         $footerCopyright->update($updateData);

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Footer copyright section updated successfully.',
    //             'data' => $footerCopyright,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to update footer copyright section.',
    //         ], 500);
    //     }
    // }

    // public function updatefooterCopyrightStatus(Request $request, $footer_copyright_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $footercopyright = FooterCopyright::where('store_id', $request->store_id)
    //             ->where('id', $footer_copyright_id)
    //             ->firstOrFail();

    //         $footercopyright->is_active = $footercopyright->is_active ? 0 : 1;
    //         $footercopyright->save();

    //         return response()->json([
    //             'is_active' => true,
    //             'message' => 'footer copyright section status updated successfully.',
    //             'data' => $footercopyright,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'is_active' => false,
    //             'message' => 'Failed to update footer copyright section status.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    public function storePaymentOption(Request $request)
    {
        $validated = $request->validate([
            'store_id'   => 'required|integer|exists:stores,id',
            'images'     => 'nullable|array',
            'images.*'   => 'nullable|string', // base64 image strings
            'is_active'  => 'sometimes|boolean',
        ]);

        $imagePaths = [];

        if ($request->has('images') && is_array($request->images)) {
            foreach ($request->images as $base64Image) {
                $path = FileUploadHelper::uploadBase64File($base64Image, 'paymentoptions/images');
                if ($path) {
                    $imagePaths[] = FileUploadHelper::getFileUrl($path);
                }
            }
        }

        $paymentOption = PaymentOption::create([
            'store_id'  => $validated['store_id'],
            'images'    => $imagePaths,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $paymentOption,
        ]);
    }
    public function getPaymentOptionById(Request $request, $payment_option_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $paymentOption = PaymentOption::where('store_id', $request->store_id)
                ->where('id', $payment_option_id)
                ->first();

            if (!$paymentOption) {
                return response()->json([
                    'status' => false,
                    'message' => 'Payment option section not found.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $paymentOption,
                'message' => 'Payment Option section retrieved successfully.',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to retrieve Payment Option section.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function updatePaymentOption(Request $request, $payment_option_id)
    {
        $validated = $request->validate([
            'store_id'   => 'required|integer|exists:stores,id',
            'images'     => 'nullable|array',
            'images.*'   => 'nullable|string', // base64 image strings
            'is_active'  => 'sometimes|boolean',
        ]);

        $paymentOption = PaymentOption::where('store_id', $validated['store_id'])
            ->where('id', $payment_option_id)
            ->first();

        if (!$paymentOption) {
            return response()->json([
                'status'  => false,
                'message' => 'Payment option not found for this store.',
            ], 404);
        }

        $imagePaths = $paymentOption->images ?? [];

        if ($request->has('images') && is_array($request->images)) {
            $imagePaths = []; // Overwrite existing images
            foreach ($request->images as $base64Image) {
                $path = FileUploadHelper::uploadBase64File($base64Image, 'paymentoptions/images');
                if ($path) {
                    $imagePaths[] = FileUploadHelper::getFileUrl($path);
                }
            }
        }

        $paymentOption->update([
            'images'    => $imagePaths,
            'is_active' => $validated['is_active'] ?? $paymentOption->is_active,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $paymentOption,
            'message' => 'Payment option updated successfully.',
        ]);
    }

    public function updatePaymentOptionStatus(Request $request, $payment_option_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',

            ]);

            $paymentOption = PaymentOption::where('store_id', $request->store_id)
                ->where('id', $payment_option_id)
                ->firstOrFail();

            $paymentOption->is_active = $paymentOption->is_active ? 0 : 1;
            $paymentOption->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Payment Option status updated successfully.',
                'data' => $paymentOption,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update Payment Option status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    // FAQ Category

    public function storeFaqCategory(Request $request)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'faq_category_id' => 'nullable|exists:faq_categories,id',
                'faq_category_title' => 'nullable|string',
                'headtitle' => 'nullable|string',
                'description' => 'nullable|string',
                'faqs' => 'nullable|array',
                'faq_category_slug' => 'nullable|string',
                'faqs.*.question' => 'required_with:faqs|string',
                'faqs.*.answer' => 'required_with:faqs|string',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $faqs = [];
            $faqCategory = null;

            if (!empty($request->faq_category_id)) {
                $faqCategory = FaqCategory::where('store_id', $request->store_id)
                    ->findOrFail($request->faq_category_id);
            } else {

                $faqCategory = FaqCategory::create([
                    'store_id' => $request->store_id,
                    'faq_category_title' => $request->faq_category_title,
                    'faq_category_slug' => Str::slug($request->faq_category_title),
                    'headtitle' => $request->headtitle,
                    'description' => $request->description
                ]);
            }

            if (!empty($request->faqs)) {
                foreach ($request->faqs as $faqData) {
                    $faq = Faq::create([
                        'faq_category_id' => $faqCategory->id,
                        'faq_category_slug' => $faqCategory->faq_category_slug,
                        'question' => $faqData['question'],
                        'answer' => $faqData['answer'],
                        'status' => $request->status ?? 0
                    ]);
                    $faqs[] = $faq;
                }
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => !empty($request->faq_category_id)
                    ? 'FAQs added to existing category successfully.'
                    : 'FAQ category created successfully.',
                'data' => [
                    'category' => $faqCategory,
                    'faqs' => $faqs,
                ]
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Operation failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getFaqCategoryById(Request $request, $faq_category_id)
    {
        try {
            $faqCategory = FaqCategory::with('faqs')
                ->where('store_id', $request->store_id)
                ->findOrFail($faq_category_id);

            return response()->json([
                'status' => true,
                'data' => $faqCategory,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Category Not Found failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateFaqCategory(Request $request, $faq_category_id)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'faq_category_title' => 'nullable|string',
                'headtitle' => 'nullable|string',
                'description' => 'nullable|string',
                'faqs' => 'nullable|array',
                'faqs.*.id' => 'required|exists:faqs,id',
                'faqs.*.question' => 'required_with:faqs|string',
                'faqs.*.answer' => 'required_with:faqs|string',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $faqCategory = FaqCategory::where('store_id', $request->store_id)
                ->findOrFail($faq_category_id);

            $faqCategory->update([
                'faq_category_title' => $request->faq_category_title,
                'faq_category_slug' => Str::slug($request->faq_category_title),
                'headtitle' => $request->headtitle,
                'description' => $request->description
            ]);

            $faqs = [];
            if (!empty($request->faqs)) {
                foreach ($request->faqs as $faqData) {
                    $faq = Faq::where('id', $faqData['id'])
                        ->where('faq_category_id', $faqCategory->id)
                        ->first();

                    if ($faq) {
                        $faq->update([
                            'question' => $faqData['question'],
                            'answer' => $faqData['answer'],
                            'status' => $request->status ?? 0
                        ]);
                        $faqs[] = $faq;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'FAQ category updated successfully.',
                'data' => [
                    'category' => $faqCategory,
                    'faqs' => $faqs,
                ]
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Operation failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateFAqCategoryStatus(Request $request, $faq_category_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $faqCategory = FaqCategory::where('store_id', $request->store_id)
                ->where('id', $faq_category_id)
                ->firstOrFail();

            $faqCategory->is_active = $faqCategory->is_active ? 0 : 1;
            $faqCategory->save();

            return response()->json([
                'is_active' => true,
                'message' => 'Faq category status updated successfully.',
                'data' => $faqCategory,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update faq category status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // // Blog Category

    // public function storeBlogCategory(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'blog_category_id' => 'nullable|exists:blog_categories,id',
    //             'blog_category_title' => 'required_without:blog_category_id|string',
    //             'description' => 'nullable|string',


    //             // Blog category JSON content
    //             'category' => 'nullable|array',
    //             'category.*.file' => 'nullable|string',
    //             'category.*.subtitle' => 'nullable|string',
    //             'category.*.sub_description' => 'nullable|string',
    //             'category.*.file_url' => 'nullable|string',

    //             // Blogs
    //             'blogs' => 'nullable|array',
    //             'blogs.*.blog_title' => 'required_with:blogs|string',
    //             'blogs.*.blog_description' => 'nullable|string',
    //             'blogs.*.images' => 'nullable|array',
    //             'blogs.*.images.*' => 'nullable|string',
    //             'blogs.*.status' => 'nullable|boolean',
    //         ]);

    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validator->errors()
    //             ], 422);
    //         }

    //         $blogs = [];

    //         // Create or Update Blog Category
    //         if ($request->filled('blog_category_id')) {
    //             $blogCategory = BlogCategory::where('store_id', $request->store_id)
    //                 ->findOrFail($request->blog_category_id);

    //             $blogCategory->update([
    //                 'blog_category_title' => $request->blog_category_title ?? $blogCategory->blog_category_title,
    //                 'description' => $request->description ?? $blogCategory->description,
    //             ]);
    //         } else {
    //             $blogCategory = BlogCategory::create([
    //                 'store_id' => $request->store_id,
    //                 'blog_category_title' => $request->blog_category_title,
    //                 'blog_category_slug' => Str::slug($request->blog_category_title),
    //                 'description' => $request->description,

    //             ]);
    //         }

    //         // Handle category JSON field
    //         if ($request->filled('category')) {
    //             $processedCategory = [];

    //             foreach ($request->category as $item) {
    //                 $fileUrl = null;

    //                 if (!empty($item['file'])) {
    //                     $filePath = FileUploadHelper::uploadBase64File($item['file'], 'blog-category');
    //                     $fileUrl = FileUploadHelper::getFileUrl($filePath);
    //                 }

    //                 $processedCategory[] = [
    //                     'file' => $fileUrl,
    //                     'subtitle' => $item['subtitle'] ?? '',
    //                     'sub_description' => $item['sub_description'] ?? '',
    //                     'file_url' => $item['file_url'] ?? ''
    //                 ];
    //             }

    //             $blogCategory->update([
    //                 'category' => $processedCategory, // This works if $casts['category'] = 'array'
    //             ]);
    //         }

    //         // Handle Blog Entries
    //         if (!empty($request->blogs)) {
    //             foreach ($request->blogs as $blogData) {
    //                 $imageUrls = [];

    //                 if (!empty($blogData['images'])) {
    //                     $subRequest = new Request(['images' => $blogData['images']]);
    //                     $uploadedFiles = FileUploadHelper::handleFileUpload($subRequest, 'images', 'blog');
    //                     $imageUrls = array_column($uploadedFiles, 'path');
    //                 }

    //                 $blog = Blog::create([
    //                     'blog_category_id' => $blogCategory->id,
    //                     'blog_category_slug' => $blogCategory->blog_category_slug,
    //                     'blog_title' => $blogData['blog_title'],
    //                     'blog_description' => $blogData['blog_description'],
    //                     'images' => $imageUrls,
    //                     'is_active' => $blogData['is_active'] ?? true,
    //                     'status' => $blogData['status'] ?? 0,

    //                 ]);

    //                 $blogs[] = $blog;
    //             }
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'status' => true,
    //             'message' => $request->filled('blog_category_id')
    //                 ? 'Blog category updated successfully.'
    //                 : 'Blog category created successfully.',
    //             'data' => [
    //                 'category' => $blogCategory->fresh(), // include latest changes
    //                 'blogs' => $blogs,
    //             ]
    //         ], 201);
    //         // return apiSuccess(
    //         //     $request->filled('blog_category_id')
    //         //         ? 'Blog category updated successfully.'
    //         //         : 'Blog category created successfully.',
    //         //     ['category' => $blogCategory->fresh(), 'blogs' => $blogs,],
    //         //     201
    //         // );
    //     } catch (\Exception $e) {
    //         DB::rollBack();

    //         return apiError('Failed to create blog category.', $e->getMessage(), 500);
    //     }
    // }


    // public function getBlogCategoryById(Request $request, $blog_category_id)
    // {
    //     try {
    //         $blogCategory = BlogCategory::with('blogs')
    //             ->where('store_id', $request->store_id)
    //             ->findOrFail($blog_category_id);

    //         return apiSuccess('Blog category fetched successfully.', $blogCategory, 200);
    //     } catch (Exception $e) {
    //         return apiError('Category Not Found failed.', $e->getMessage(), 500);
    //     }
    // }

    // // public function updateBlogCategory(Request $request, $blog_category_id)
    // // {
    // //     DB::beginTransaction();

    // //     try {
    // //         $validator = Validator::make($request->all(), [
    // //             'store_id' => 'required|exists:stores,id',
    // //             'blog_category_title' => 'nullable|string',
    // //             'description' => 'nullable|string',

    // //             'category' => 'nullable|array',
    // //             'category.*.file' => 'nullable|string',
    // //             'category.*.subtitle' => 'nullable|string',
    // //             'category.*.sub_description' => 'nullable|string',
    // //             'category.*.file_url' => 'nullable|string',

    // //             'blogs' => 'nullable|array',
    // //             'blogs.*.id' => 'nullable|exists:blogs,id',
    // //             'blogs.*.blog_title' => 'required_with:blogs|string',
    // //             'blogs.*.blog_description' => 'nullable|string',
    // //             'blogs.*.images' => 'nullable|array',
    // //             'blogs.*.images.*' => 'nullable|string', // base64 or URL
    // //         ]);

    // //         if ($validator->fails()) {
    // //             return response()->json([
    // //                 'status' => false,
    // //                 'errors' => $validator->errors()
    // //             ], 422);
    // //         }

    // //         // Fetch blog category
    // //         $blogCategory = BlogCategory::where('store_id', $request->store_id)
    // //             ->findOrFail($blog_category_id);

    // //         // Update main fields
    // //         $updateData = array_filter([
    // //             'blog_category_title' => $request->blog_category_title,
    // //             'description' => $request->description,
    // //             'blog_category_slug' => $request->blog_category_title ? Str::slug($request->blog_category_title) : null,
    // //         ]);

    // //         $blogCategory->update($updateData);

    // //         // Handle nested category (with file/file_url)
    // //         if ($request->filled('category')) {
    // //             $processedCategory = [];

    // //             foreach ($request->category as $item) {
    // //                 $fileUrl = $item['file_url'] ?? null;

    // //                 if (!empty($item['file']) && !str_starts_with($item['file'], 'http')) {
    // //                     $filePath = FileUploadHelper::uploadBase64File($item['file'], 'blog-category');
    // //                     $fileUrl = FileUploadHelper::getFileUrl($filePath);
    // //                 }

    // //                 $processedCategory[] = [
    // //                     'file' => $fileUrl,
    // //                     'file_url' => $item['file_url'] ?? '',
    // //                     'subtitle' => $item['subtitle'] ?? '',
    // //                     'sub_description' => $item['sub_description'] ?? '',
    // //                 ];
    // //             }

    // //             $blogCategory->update([
    // //                 'category' => $processedCategory,
    // //             ]);
    // //         }

    // //         // Handle blogs (update or create)
    // //         $blogs = [];

    // //         if (!empty($request->blogs)) {
    // //             foreach ($request->blogs as $blogData) {
    // //                 $blog = null;
    // //                 $imageUrls = [];

    // //                 // Upload only new base64 images
    // //                 if (!empty($blogData['images'])) {
    // //                     foreach ($blogData['images'] as $img) {
    // //                         if (!empty($img) && !str_starts_with($img, 'http')) {
    // //                             $filePath = FileUploadHelper::uploadBase64File($img, 'blog');
    // //                             $imageUrls[] = FileUploadHelper::getFileUrl($filePath);
    // //                         } else {
    // //                             $imageUrls[] = $img;
    // //                         }
    // //                     }
    // //                 }

    // //                 if (!empty($blogData['id'])) {
    // //                     $blog = Blog::where('blog_category_id', $blogCategory->id)
    // //                         ->findOrFail($blogData['id']);

    // //                     $blog->update([
    // //                         'blog_title' => $blogData['blog_title'],
    // //                         'blog_description' => $blogData['blog_description'] ?? $blog->blog_description,
    // //                         'images' => !empty($imageUrls) ? $imageUrls : $blog->images,
    // //                     ]);
    // //                 } else {
    // //                     $blog = Blog::create([
    // //                         'blog_category_id' => $blogCategory->id,
    // //                         'blog_title' => $blogData['blog_title'],
    // //                         'blog_description' => $blogData['blog_description'] ?? '',
    // //                         'images' => $imageUrls,
    // //                     ]);
    // //                 }

    // //                 $blogs[] = $blog;
    // //             }
    // //         }

    // //         DB::commit();

    // //         return response()->json([
    // //             'status' => true,
    // //             'message' => 'Blog category updated successfully.',
    // //             'data' => [
    // //                 'category' => $blogCategory->fresh(),
    // //                 'blogs' => $blogs,
    // //             ]
    // //         ]);
    // //     } catch (\Exception $e) {
    // //         DB::rollBack();

    // //         return response()->json([
    // //             'status' => false,
    // //             'message' => 'Update failed.',
    // //             'error' => $e->getMessage(),
    // //         ], 500);
    // //     }
    // // }


    // public function updateBlogCategory(Request $request, $blog_category_id)
    // {
    //     DB::beginTransaction();

    //     try {
    //         $validator = Validator::make($request->all(), [
    //             'store_id' => 'required|exists:stores,id',
    //             'blog_category_title' => 'nullable|string',
    //             'description' => 'nullable|string',

    //             'category' => 'nullable|array',
    //             'category.*.file' => 'nullable|string',
    //             'category.*.subtitle' => 'nullable|string',
    //             'category.*.sub_description' => 'nullable|string',
    //             'category.*.file_url' => 'nullable|string',

    //             'blogs' => 'nullable|array',
    //             'blogs.*.id' => 'required|exists:blogs,id',
    //             'blogs.*.blog_title' => 'required|string',
    //             'blogs.*.blog_description' => 'nullable|string',
    //             'blogs.*.images' => 'nullable|array',
    //             'blogs.*.images.*' => 'nullable|string',
    //             'blogs.*.blog_category_slug' => 'prohibited',
    //         ], [
    //             'blogs.*.blog_category_slug.prohibited' => 'You cannot update blog_category_slug manually.',
    //         ]);

    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validator->errors(),
    //             ], 422);
    //         }
    //         $blogCategory = BlogCategory::where('store_id', $request->store_id)
    //             ->findOrFail($blog_category_id);

    //         $updateData = [];

    //         if ($request->has('blog_category_title')) {
    //             $updateData['blog_category_title'] = $request->blog_category_title;
    //             $newSlug = Str::slug($request->blog_category_title);
    //             $updateData['blog_category_slug'] = $newSlug;

    //             // Update slug in related blogs
    //             Blog::where('blog_category_id', $blogCategory->id)
    //                 ->update(['blog_category_slug' => $newSlug]);
    //         }
    //         if ($request->has('description')) {
    //             $updateData['description'] = $request->description;
    //         }

    //         $blogCategory->update($updateData);

    //         if ($request->filled('category')) {
    //             $existingCategory = $blogCategory->category ?? [];

    //             $processedCategory = [];

    //             foreach ($request->category as $index => $item) {
    //                 $existing = $existingCategory[$index] ?? [];

    //                 $fileUrl = $item['file_url'] ?? $existing['file_url'] ?? null;

    //                 if (!empty($item['file']) && !str_starts_with($item['file'], 'http')) {
    //                     $filePath = FileUploadHelper::uploadBase64File($item['file'], 'blog-category');
    //                     $fileUrl = FileUploadHelper::getFileUrl($filePath);
    //                 }

    //                 $processedCategory[] = [
    //                     'file' => $fileUrl ?? '',
    //                     'file_url' => $item['file_url'] ?? '',
    //                     'subtitle' => $item['subtitle'] ?? ($existing['subtitle'] ?? ''),
    //                     'sub_description' => $item['sub_description'] ?? ($existing['sub_description'] ?? ''),
    //                 ];
    //             }

    //             $blogCategory->update(['category' => $processedCategory]);
    //         }
    //         $blogs = [];

    //         if (!empty($request->blogs)) {
    //             foreach ($request->blogs as $blogData) {
    //                 $blog = Blog::where('blog_category_id', $blogCategory->id)
    //                     ->findOrFail($blogData['id']);

    //                 $imageUrls = [];

    //                 if (array_key_exists('images', $blogData)) {
    //                     foreach ($blogData['images'] ?? [] as $img) {
    //                         if (!empty($img) && !str_starts_with($img, 'http')) {
    //                             $filePath = FileUploadHelper::uploadBase64File($img, 'blog');
    //                             $imageUrls[] = FileUploadHelper::getFileUrl($filePath);
    //                         } else {
    //                             $imageUrls[] = $img;
    //                         }
    //                     }
    //                 }

    //                 $updateBlogData = [
    //                     'blog_title' => $blogData['blog_title'],
    //                 ];

    //                 if (array_key_exists('blog_description', $blogData)) {
    //                     $updateBlogData['blog_description'] = $blogData['blog_description'];
    //                 }

    //                 if (array_key_exists('images', $blogData)) {
    //                     $updateBlogData['images'] = $imageUrls;
    //                 }

    //                 $blog->update($updateBlogData);
    //                 $blogs[] = $blog;
    //             }
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Blog category updated successfully.',
    //             'data' => [
    //                 'category' => $blogCategory->fresh(),
    //                 'blogs' => $blogs,
    //             ],
    //         ]);
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return apiError('Failed to update blog category.', $e->getMessage(), 500);
    //     }
    // }
    // public function updateBlogCategoryStatus(Request $request, $blog_category_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $blogCategory = BlogCategory::where('store_id', $request->store_id)
    //             ->where('id', $blog_category_id)
    //             ->firstOrFail();

    //         $blogCategory->is_active = $blogCategory->is_active ? 0 : 1;
    //         $blogCategory->save();

    //         return response()->json([
    //             'is_active' => true,
    //             'message' => 'Blog category status updated successfully.',
    //             'data' => $blogCategory,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'is_active' => false,
    //             'message' => 'Failed to update blog category status.',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    // public function getBlogsByCategorySlug($blog_category_slug)
    // {
    //     try {
    //         $category = BlogCategory::where('blog_category_slug', $blog_category_slug)->firstOrFail();

    //         $blogs = Blog::where('blog_category_id', $category->id)
    //             ->get()
    //             ->map(function ($blog) use ($category) {
    //                 return [
    //                     'id' => $blog->id,
    //                     'blog_title' => $blog->blog_title,
    //                     'blog_slug' => $blog->blog_slug,
    //                     'blog_description' => $blog->blog_description,
    //                     'images' => $blog->images,
    //                     'blog_category_slug' => $category->blog_category_slug,
    //                     'full_url' => url("/blog/{$category->blog_category_slug}/{$blog->blog_slug}"),
    //                 ];
    //             });

    //         return response()->json([
    //             'status' => true,
    //             'category' => $category,
    //             'blogs' => $blogs,
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Category not found or internal error.',
    //             'error' => $e->getMessage(),
    //         ], 404);
    //     }
    // }
    // public function getBlogCategory(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $blogCategories = BlogCategory::where('store_id', $request->store_id)->get();

    //         return apiSuccess('Blog categories fetched successfully.', $blogCategories);
    //     } catch (Exception $e) {
    //         return apiError('Failed to fetch blog categories.', $e->getMessage());
    //     }
    // }
    // public function getBlogs(Request $request)
    // {
    //     try { {
    //             $request->validate([
    //                 'blog_category_id' => 'required|exists:blog_categories,id',
    //             ]);
    //         }
    //         $blogs = Blog::where('blog_category_id', $request->blog_category_id)->get();
    //         return apiSuccess('Blogs fetched successfully.', $blogs);
    //     } catch (Exception $e) {
    //         return apiError('Failed to fetch blogs.', $e->getMessage());
    //     }
    // }

    // public function destroyBlogCategory(Request $request, $blog_category_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $blogCategory = BlogCategory::where('store_id', $request->store_id)
    //             ->where('id', $blog_category_id)
    //             ->firstOrFail();

    //         $blogCategory->delete();

    //         return apiSuccess('Blog category deleted successfully.');
    //     } catch (\Exception $e) {
    //         return apiError('Failed to delete blog category.', $e->getMessage());
    //     }
    // }
    // public function destroyBlog(Request $request, $blog_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $blog = Blog::where('store_id', $request->store_id)
    //             ->where('id', $blog_id)
    //             ->firstOrFail();

    //         $blog->delete();

    //         return apiSuccess('Blog deleted successfully.');
    //     } catch (\Exception $e) {
    //         return apiError('Failed to delete blog.', $e->getMessage());
    //     }
    // }
    // public function updateblogstatus(Request $request, $blog_id)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         $blog = Blog::where('store_id', $request->store_id)
    //             ->where('id', $blog_id)
    //             ->firstOrFail();

    //         $blog->status = !$blog->status;
    //         $blog->save();

    //         return apiSuccess('Blog status updated successfully.', $blog);
    //     } catch (\Exception $e) {
    //         return apiError('Failed to update blog status.', $e->getMessage());
    //     }
    // }


    public function storeBlogCategory(Request $request)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'blog_category_id' => 'nullable|exists:blog_categories,id',
                'blog_category_title' => 'required_without:blog_category_id|string',
                'description' => 'nullable|string',

                // Category JSON field
                'category' => 'nullable|array',
                'category.*.file' => 'nullable|string',
                'category.*.subtitle' => 'nullable|string',
                'category.*.sub_description' => 'nullable|string',
                'category.*.file_url' => 'nullable|string',

                // Blogs
                'blogs' => 'nullable|array',
                'blogs.*.blog_title' => 'required_with:blogs|string',
                'blogs.*.blog_description' => 'nullable|string',
                'blogs.*.images' => 'nullable|array',
                'blogs.*.images.*' => 'nullable|string',
                'blogs.*.status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            // Check slug uniqueness on create or update
            $slug = Str::slug($request->blog_category_title);

            $slugExistsQuery = BlogCategory::where('store_id', $request->store_id)
                ->where('blog_category_slug', $slug);

            if ($request->filled('blog_category_id')) {
                $slugExistsQuery->where('id', '!=', $request->blog_category_id);
            }

            if ($slugExistsQuery->exists()) {
                return response()->json([
                    'status' => false,
                    'errors' => ['blog_category_title' => ['Slug already exists for this store. Please choose another title.']]
                ], 422);
            }

            // Create or Update Blog Category
            if ($request->filled('blog_category_id')) {
                $blogCategory = BlogCategory::where('store_id', $request->store_id)
                    ->findOrFail($request->blog_category_id);

                $blogCategory->update([
                    'blog_category_title' => $request->blog_category_title ?? $blogCategory->blog_category_title,
                    'blog_category_slug' => $slug,
                    'description' => $request->description ?? $blogCategory->description,
                ]);

                // Also update slug in related blogs
                Blog::where('blog_category_id', $blogCategory->id)
                    ->update(['blog_category_slug' => $slug]);
            } else {
                $blogCategory = BlogCategory::create([
                    'store_id' => $request->store_id,
                    'blog_category_title' => $request->blog_category_title,
                    'blog_category_slug' => $slug,
                    'description' => $request->description,
                ]);
            }

            // Handle category JSON field (upload base64 files)
            if ($request->filled('category')) {
                $processedCategory = [];

                foreach ($request->category as $item) {
                    $fileUrl = null;

                    if (!empty($item['file']) && !str_starts_with($item['file'], 'http')) {
                        $filePath = FileUploadHelper::uploadBase64File($item['file'], 'blog-category');
                        $fileUrl = FileUploadHelper::getFileUrl($filePath);
                    } elseif (!empty($item['file_url'])) {
                        $fileUrl = $item['file_url'];
                    }

                    $processedCategory[] = [
                        'file' => $fileUrl ?? '',
                        'subtitle' => $item['subtitle'] ?? '',
                        'sub_description' => $item['sub_description'] ?? '',
                        'file_url' => $fileUrl ?? '',
                    ];
                }

                $blogCategory->update([
                    'category' => $processedCategory,
                ]);
            }

            $blogs = [];

            // Handle Blogs creation (avoid duplicates by blog_title and category)
            if (!empty($request->blogs)) {
                foreach ($request->blogs as $blogData) {
                    // Check duplicate by title and category
                    $existingBlog = Blog::where('blog_category_id', $blogCategory->id)
                        ->where('blog_title', $blogData['blog_title'])
                        ->first();

                    if ($existingBlog) {
                        // Skip duplicate blog
                        continue;
                    }

                    $imageUrls = [];

                    if (!empty($blogData['images'])) {
                        // Upload images (handle base64 and URLs)
                        foreach ($blogData['images'] as $img) {
                            if (!empty($img) && !str_starts_with($img, 'http')) {
                                $filePath = FileUploadHelper::uploadBase64File($img, 'blog');
                                $imageUrls[] = FileUploadHelper::getFileUrl($filePath);
                            } else {
                                $imageUrls[] = $img;
                            }
                        }
                    }

                    $blog = Blog::create([
                        'store_id' => $request->store_id, // set store_id on blog
                        'blog_category_id' => $blogCategory->id,
                        'blog_category_slug' => $slug,
                        'blog_title' => $blogData['blog_title'],
                        'blog_description' => $blogData['blog_description'] ?? '',
                        'images' => $imageUrls,
                        'is_active' => $blogData['status'] ?? true,
                        'status' => $blogData['status'] ?? 0,
                    ]);

                    $blogs[] = $blog;
                }
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => $request->filled('blog_category_id')
                    ? 'Blog category updated successfully.'
                    : 'Blog category created successfully.',
                'data' => [
                    'category' => $blogCategory->fresh(),
                    'blogs' => $blogs,
                ],
            ], $request->filled('blog_category_id') ? 200 : 201);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to create or update blog category.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Update Blog Category and Blogs
    public function updateBlogCategory(Request $request, $blog_category_id)
    {
        DB::beginTransaction();

        try {
            $validator = Validator::make($request->all(), [
                'store_id' => 'required|exists:stores,id',
                'blog_category_title' => 'nullable|string',
                'description' => 'nullable|string',

                'category' => 'nullable|array',
                'category.*.file' => 'nullable|string',
                'category.*.subtitle' => 'nullable|string',
                'category.*.sub_description' => 'nullable|string',
                'category.*.file_url' => 'nullable|string',

                'blogs' => 'nullable|array',
                'blogs.*.id' => 'required|exists:blogs,id',
                'blogs.*.blog_title' => 'required|string',
                'blogs.*.blog_description' => 'nullable|string',
                'blogs.*.images' => 'nullable|array',
                'blogs.*.images.*' => 'nullable|string',
                'blogs.*.blog_category_slug' => 'prohibited',
            ], [
                'blogs.*.blog_category_slug.prohibited' => 'You cannot update blog_category_slug manually.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            $blogCategory = BlogCategory::where('store_id', $request->store_id)
                ->findOrFail($blog_category_id);

            $updateData = [];

            if ($request->has('blog_category_title')) {
                $slug = Str::slug($request->blog_category_title);

                // Check slug uniqueness (exclude current category)
                $slugExists = BlogCategory::where('store_id', $request->store_id)
                    ->where('blog_category_slug', $slug)
                    ->where('id', '!=', $blogCategory->id)
                    ->exists();

                if ($slugExists) {
                    return response()->json([
                        'status' => false,
                        'errors' => ['blog_category_title' => ['Slug already exists for this store. Choose another title.']],
                    ], 422);
                }

                $updateData['blog_category_title'] = $request->blog_category_title;
                $updateData['blog_category_slug'] = $slug;

                // Update slug in related blogs
                Blog::where('blog_category_id', $blogCategory->id)
                    ->update(['blog_category_slug' => $slug]);
            }

            if ($request->has('description')) {
                $updateData['description'] = $request->description;
            }

            if (!empty($updateData)) {
                $blogCategory->update($updateData);
            }

            // Handle nested category array, update or upload files
            if ($request->filled('category')) {
                $existingCategory = $blogCategory->category ?? [];

                $processedCategory = [];

                foreach ($request->category as $index => $item) {
                    $existing = $existingCategory[$index] ?? [];

                    $fileUrl = $item['file_url'] ?? $existing['file_url'] ?? null;

                    if (!empty($item['file']) && !str_starts_with($item['file'], 'http')) {
                        $filePath = FileUploadHelper::uploadBase64File($item['file'], 'blog-category');
                        $fileUrl = FileUploadHelper::getFileUrl($filePath);
                    }

                    $processedCategory[] = [
                        'file' => $fileUrl ?? '',
                        'file_url' => $fileUrl ?? '',
                        'subtitle' => $item['subtitle'] ?? ($existing['subtitle'] ?? ''),
                        'sub_description' => $item['sub_description'] ?? ($existing['sub_description'] ?? ''),
                    ];
                }

                $blogCategory->update(['category' => $processedCategory]);
            }

            $blogs = [];

            if (!empty($request->blogs)) {
                foreach ($request->blogs as $blogData) {
                    $blog = Blog::where('blog_category_id', $blogCategory->id)
                        ->findOrFail($blogData['id']);

                    $imageUrls = [];

                    if (array_key_exists('images', $blogData)) {
                        foreach ($blogData['images'] as $img) {
                            if (!empty($img) && !str_starts_with($img, 'http')) {
                                $filePath = FileUploadHelper::uploadBase64File($img, 'blog');
                                $imageUrls[] = FileUploadHelper::getFileUrl($filePath);
                            } else {
                                $imageUrls[] = $img;
                            }
                        }
                    }

                    $updateBlogData = [
                        'blog_title' => $blogData['blog_title'],
                    ];

                    if (array_key_exists('blog_description', $blogData)) {
                        $updateBlogData['blog_description'] = $blogData['blog_description'];
                    }

                    if (array_key_exists('images', $blogData)) {
                        $updateBlogData['images'] = $imageUrls;
                    }

                    // Optionally update status if sent
                    if (array_key_exists('status', $blogData)) {
                        $updateBlogData['status'] = $blogData['status'];
                    }

                    $blog->update($updateBlogData);
                    $blogs[] = $blog;
                }
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Blog category updated successfully.',
                'data' => [
                    'category' => $blogCategory->fresh(),
                    'blogs' => $blogs,
                ],
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Failed to update blog category.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Toggle Blog Category Status
    public function updateBlogCategoryStatus(Request $request, $blog_category_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $blogCategory = BlogCategory::where('store_id', $request->store_id)
                ->where('id', $blog_category_id)
                ->firstOrFail();

            $blogCategory->is_active = !$blogCategory->is_active;
            $blogCategory->save();

            return response()->json([
                'is_active' => $blogCategory->is_active,
                'message' => 'Blog category status updated successfully.',
                'data' => $blogCategory,
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'is_active' => false,
                'message' => 'Failed to update blog category status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // Get Blogs By Category Slug
    public function getBlogsByCategorySlug($blog_category_slug)
    {
        try {
            $category = BlogCategory::where('blog_category_slug', $blog_category_slug)->firstOrFail();

            $blogs = Blog::where('blog_category_id', $category->id)
                ->get()
                ->map(function ($blog) use ($category) {
                    return [
                        'id' => $blog->id,
                        'blog_title' => $blog->blog_title,
                        'blog_slug' => $blog->blog_slug,
                        'blog_description' => $blog->blog_description,
                        'images' => $blog->images,
                        'blog_category_slug' => $category->blog_category_slug,
                        'full_url' => url("/blog/{$category->blog_category_slug}/{$blog->blog_slug}"),
                    ];
                });

            return response()->json([
                'status' => true,
                'category' => $category,
                'blogs' => $blogs,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Category not found or internal error.',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    // Get all blog categories by store_id
    public function getBlogCategory(Request $request)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $blogCategories = BlogCategory::where('store_id', $request->store_id)->get();

            return response()->json([
                'status' => true,
                'message' => 'Blog categories fetched successfully.',
                'data' => $blogCategories,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch blog categories.',
                'error' => $e->getMessage(),
            ]);
        }
    }

    // Get blogs by category ID
    // public function getBlogs(Request $request)
    // {
    //     try {
    //         $request->validate([
    //             'store_id' => 'required|exists:stores,id',
    //         ]);

    //         // Get category IDs for the store
    //         $categoryIds = BlogCategory::where('store_id', $request->store_id)
    //             ->pluck('id');

    //         // Get blogs that belong to those categories
    //         $blogs = Blog::whereIn('blog_category_id', $categoryIds)->get();

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'Blogs fetched successfully.',
    //             'data' => $blogs,
    //         ]);
    //     } catch (Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Failed to fetch blogs.',
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    // }
    public function getBlogs(Request $request)
    {
        try {
            $storeId = $request->input('store_id'); // works for query or body

            $categoryIds = BlogCategory::where('store_id', $storeId)
                ->pluck('id');

            $blogs = Blog::whereIn('blog_category_id', $categoryIds)->get();

            return response()->json([
                'status' => true,
                'message' => 'Blogs fetched successfully.',
                'data' => $blogs,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch blogs.',
                'error' => $e->getMessage(),
            ]);
        }
    }


    // Delete blog category
    public function destroyBlogCategory(Request $request, $blog_category_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $blogCategory = BlogCategory::where('store_id', $request->store_id)
                ->where('id', $blog_category_id)
                ->firstOrFail();

            $blogCategory->delete();

            return response()->json([
                'status' => true,
                'message' => 'Blog category deleted successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete blog category.',
                'error' => $e->getMessage(),
            ]);
        }
    }

    // Delete blog
    public function destroyBlog(Request $request, $blog_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $blog = Blog::where('store_id', $request->store_id)
                ->where('id', $blog_id)
                ->firstOrFail();

            $blog->delete();

            return response()->json([
                'status' => true,
                'message' => 'Blog deleted successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete blog.',
                'error' => $e->getMessage(),
            ]);
        }
    }

    // Toggle blog status
    public function updateBlogStatus(Request $request, $blog_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $blog = Blog::where('store_id', $request->store_id)
                ->where('id', $blog_id)
                ->firstOrFail();

            $blog->status = !$blog->status;
            $blog->save();

            return response()->json([
                'status' => true,
                'message' => 'Blog status updated successfully.',
                'data' => $blog,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update blog status.',
                'error' => $e->getMessage(),
            ]);
        }
    }


   // Global & Design

    public function updateBranding(Request $request, $branding_id)
    {
        try {
            Log::info('Update Branding Request:', $request->all());

            $branding = Branding::where('store_id', $branding_id)->first();

            if (!$branding) {
                return response()->json([
                    'status' => false,
                    'message' => 'Branding not found for this store.'
                ], 404);
            }

            $validated = $request->all();

            // Handle base64 logo
            if (!empty($validated['logo_path']) && is_string($validated['logo_path']) && str_starts_with($validated['logo_path'], 'data:')) {
                $relativePath = FileUploadHelper::uploadBase64File($validated['logo_path'], 'uploads/branding');
                $validated['logo_path'] = FileUploadHelper::getFileUrl($relativePath);
            } else {
                $validated['logo_path'] = FileUploadHelper::getFileUrl($branding->logo_path);
            }

            // Handle base64 favicon
            if (!empty($validated['favicon']) && is_string($validated['favicon']) && str_starts_with($validated['favicon'], 'data:')) {
                $relativePath = FileUploadHelper::uploadBase64File($validated['favicon'], 'uploads/branding');
                $validated['favicon'] = FileUploadHelper::getFileUrl($relativePath);
            } else {
                $validated['favicon'] = FileUploadHelper::getFileUrl($branding->favicon);
            }

            // Default values
            $validated['bg_color'] = $validated['bg_color'] ?? $branding->bg_color ?? '#ffffff';
            $validated['heading_font'] = $validated['heading_font'] ?? $branding->heading_font;
            $validated['body_font'] = $validated['body_font'] ?? $branding->body_font;

            $branding->update($validated);

            return response()->json([
                'status' => true,
                'message' => 'Branding information updated successfully.',
                'data' => $branding,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Branding update error:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating branding information.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
