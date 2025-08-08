<?php

// Check if the 'apiSuccess' function is not already defined to avoid redeclaration errors
if (!function_exists('apiSuccess')) {
    
    /**
     * Return a standardized JSON response for successful API calls.
     *
     * @param string $message   - Custom success message.
     * @param mixed  $data      - Data to be returned (array or object).
     * @param int    $code      - HTTP status code (default is 200).
     * @return \Illuminate\Http\JsonResponse
     */
    function apiSuccess($message = '', $data = [], $code = 200) {
        return response()->json([
            'status'  => true,       // Indicates success
            'message' => $message,   // Optional success message
            'data'    => $data,      // Payload data
        ], $code);
    }
}

// Check if the 'apiError' function is not already defined to avoid redeclaration errors
if (!function_exists('apiError')) {
    /**
     * Return a standardized JSON response for failed API calls.
     *
     * @param string $message   - Error message.
     * @param mixed  $error     - Optional detailed error info (string, array, or exception message).
     * @param int    $code      - HTTP status code (default is 500).
     * @return \Illuminate\Http\JsonResponse
     */
    function apiError($message = '', $error = null, $code = 500) {
        $response = [
            'status'  => false,      // Indicates failure
            'message' => $message,   // Main error message
        ];

        if ($error) {
            $response['error'] = $error;  // Optional detailed error info
        }

        return response()->json($response, $code);
    }
}
