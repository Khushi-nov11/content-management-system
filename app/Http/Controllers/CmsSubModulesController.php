<?php

namespace App\Http\Controllers;

use App\Models\CmsSubModules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CmsSubModulesController extends Controller
{
    public function getCmsSubmodules($cms_modules_id)
    {
        $submodules = CmsSubModules::where('cms_modules_id', $cms_modules_id)->get();
        return response()->json($submodules);
    }
}
