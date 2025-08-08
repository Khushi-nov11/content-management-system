<?php

namespace App\Helpers\SectionValidation;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SectionValidation
{
    /**
     * Validation rules for hero section create/update.
     */



     public static function extractButtons(Request $request): array
     {
         return collect($request->input('buttons', []))
             ->filter(fn($button) => is_array($button)) // prevent null or malformed entries
             ->map(function (array $button) {
                 return [
                     'button_text' => $button['button_text'] ?? null,
                     'button_color' => $button['button_color'] ?? null,
                     'button_text_color' => $button['button_text_color'] ?? null,
                     'button_border' => $button['button_border'] ?? null,
                     'button_url' => $button['button_url'] ?? null,
                     'button_hover_color' => $button['button_hover_color'] ?? null,
                 ];
             })
             ->values() // reset array keys
             ->toArray();
     }

    public static function heroValidation(Request $request, bool $isUpdate = false): array
    {
        $slug = $request->input('slug');

        $rules = [
            'slug' => $isUpdate ? ['nullable', Rule::in(['blog', 'cmspage'])] : ['required', Rule::in(['blog', 'cmspage'])],
            'store_id' => 'required|exists:stores,id',
            'section_title' => 'nullable|string',
            'title' => 'nullable|string',
            'subtitle' => 'nullable|string',
            'file' => 'nullable|array',
            'file.*' => 'nullable|string',
            'display_order' => 'nullable|string',
            'buttons' => 'nullable|array',
            'buttons.*.button_text' => 'nullable|string',
            'buttons.*.button_color' => 'nullable|string',
            'buttons.*.button_text_color' => 'nullable|string',
            'buttons.*.button_border' => 'nullable|string',
            'buttons.*.button_url' => 'nullable|url',
            'buttons.*.button_hover_color' => 'nullable|string',
        ];

        if ($slug === 'cmspage') {
            $rules['cms_page_id'] = 'required|exists:cms_pages,id';
        } elseif ($slug === 'blog') {
            $rules['cms_page_id'] = Rule::prohibitedIf(true);
        }

        return $rules;
    }


    public  static function collectionValidation(Request $request)
    {
        $rules = [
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
        ];

        return $rules;
    }




}
