<?php

namespace App\Http\Controllers;

use App\Models\CmsPages;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;


class CmsPageController extends Controller
{
    public function storeCmsPages(Request $request)
    {
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'cms_submodule_id' => 'required|exists:cms_sub_modules,id',
                'title' => 'required',
            ]);

            $page = CmsPages::create([
                'store_id' => $request->store_id,
                'cms_submodule_id' => $request->cms_submodule_id,
                'title' => $request->title,
                'slug' => Str::slug($request->title),

            ]);

            return response()->json([
                'status' => true,
                'message' => 'Page created successfully.',
                'data' => $page,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to create Page.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getCmsPages(Request $request)
    {
        $request->validate([
            'store_id' => 'required|exists:stores,id',
            'cms_submodule_id' => 'required|exists:cms_sub_modules,id',
        ]);

        $pages = CmsPages::where('store_id', $request->store_id)
            ->where('cms_submodule_id', $request->cms_submodule_id)
            ->get();

        return response()->json($pages);
    }


    public function updatePageStatus(Request $request, $cms_page_id)
    {
        try {
            $page = CmsPages::findOrFail($cms_page_id);

            // Toggle logic based on current string status
            $page->status = $page->status === 1 ? 0 : 1;
            $page->save();

            return response()->json([
                'status' => true,
                'message' => 'Page status updated successfully.',
                'data' => $page,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update Page status.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
