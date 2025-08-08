<?php

namespace App\Http\Controllers;
use App\Models\CmsModules;
use Illuminate\Routing\Controller;

class CmsModuleController extends Controller
{


    public function getCmsModules()
    {
        return response()->json(CmsModules::all());
    }
}
