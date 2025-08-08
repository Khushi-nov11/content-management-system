<?php

namespace App\Http\Controllers;

use App\Helpers\FileUploadHelper;
use App\Models\Category;
use App\Models\CategoryHero;
use Illuminate\Http\Request;

class ProductPageController
{


    public function storeCategoryHero(Request $request)
    {
        try {
            $validated = $request->validate([
                'store_id'       => 'required|exists:stores,id',
                'category_id'    => 'required|exists:categories,id',
                'slug'           => 'nullable|string',
                'category_title' => 'nullable|string',
                'title'          => 'nullable|string',
                'description'    => 'nullable|string',
                'file'           => 'nullable|string',
                'buttons'        => 'nullable|array',
                'buttons.*.button_color'        => 'nullable|string',
                'buttons.*.button_text'         => 'nullable|string',
                'buttons.*.button_border'       => 'nullable|string',
                'buttons.*.button_url'          => 'nullable|string',
                'buttons.*.button_text_color'   => 'nullable|string',
                'buttons.*.button_hover_color'  => 'nullable|string',
                'is_active' => 'boolean',
            ]);

            $fileData = [];
            if (!empty($validated['file'])) {
                $files = FileUploadHelper::handleFileUpload($request, 'file', 'uploads/category-hero');

                if (!empty($files[0])) {
                    $fileData['file'] = $files[0]['path'];
                    $fileData['file_type'] = $files[0]['type'];
                }
            }


            $category = Category::findOrFail($validated['category_id']);

            $hero = CategoryHero::updateOrCreate(
                [
                    'store_id' => $validated['store_id'],
                    'category_id' => $validated['category_id'],
                ],
                [
                    'slug' => $category->slug,
                    'category_title' => $category->display_title ?? $category->name,
                    'title' => $validated['title'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'file' => $fileData['file'] ?? null,
                    'file_type' => $fileData['file_type'] ?? null,
                    'buttons' => $validated['buttons'] ?? null,
                    'is_active' => $validated['is_active'] ?? true,
                ]
            );

            return response()->json([
                'status' => true,
                'message' => 'Category Hero saved successfully.',
                'data' => $hero,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to save Category Hero.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getCategoryHero($store_id, $category_id)
    {
        try {
            $hero = CategoryHero::where('store_id', $store_id)
                ->where('category_id', $category_id)
                ->first();

            if (!$hero) {
                return response()->json([
                    'status' => false,
                    'message' => 'No hero section found for this category.',
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => $hero,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error fetching category hero.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function updateStatus(Request $request, $category_id)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
            ]);

            $hero = CategoryHero::where('store_id', $request->store_id)
                ->where('category_id', $category_id)
                ->firstOrFail();
            $hero->is_active = !$hero->is_active;
            $hero->save();

            return response()->json([
                'status' => true,
                'message' => $hero->is_active
                    ? 'Hero section activated.'
                    : 'Hero section deactivated.',
                'data' => $hero,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error updating hero section status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
