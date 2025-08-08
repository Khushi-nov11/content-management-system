<?php

use Illuminate\Support\Facades\Storage;

if (!function_exists('storePublicFile')) {
    function storePublicFile($file, $folder = 'uploads/templates')
    {
        // Store the file on the 'public' disk (i.e., storage/app/public)
        $path = $file->store($folder, 'public');

        // Return a publicly accessible URL via the storage link
        return asset('storage/' . $path);
    }
}



