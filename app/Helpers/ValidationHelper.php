<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class ValidationHelper
{
    /**
     * Validate data with given rules and return response or null if valid.
     */
    public static function validate(array $data, array $rules, array $messages = [], array $customAttributes = [])
    {
        $validator = Validator::make($data, $rules, $messages, $customAttributes);

        if ($validator->fails()) {
            return [
                'status' => false,
                'errors' => $validator->errors(),
                'message' => 'Validation failed.'
            ];
        }

        return [
            'status' => true,
            'validated' => $validator->validated(),
        ];
    }

    /**
     * Quick method for request-based validation
     */
    public static function validateRequest(Request $request, array $rules, array $messages = [], array $customAttributes = [])
    {
        return self::validate($request->all(), $rules, $messages, $customAttributes);
    }
}
