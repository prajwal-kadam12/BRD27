<?php
/**
 * Helper function to convert snake_case keys to camelCase
 * Required for frontend compatibility
 */
function toCamelCase($array) {
    if (!is_array($array)) {
        return $array;
    }
    
    $result = [];
    foreach ($array as $key => $value) {
        // Convert snake_case to camelCase
        $camelKey = lcfirst(str_replace('_', '', ucwords($key, '_')));
        
        // Recursively handle nested arrays
        $result[$camelKey] = is_array($value) ? toCamelCase($value) : $value;
    }
    return $result;
}

/**
 * Convert array of snake_case arrays to camelCase
 */
function toCamelCaseArray($array) {
    if (!is_array($array)) {
        return $array;
    }
    
    $result = [];
    foreach ($array as $item) {
        $result[] = toCamelCase($item);
    }
    return $result;
}

/**
 * Send JSON response with camelCase conversion
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    
    // Convert to camelCase before encoding
    $camelData = is_array($data) && isset($data[0]) 
        ? toCamelCaseArray($data) 
        : toCamelCase($data);
    
    echo json_encode($camelData);
    exit();
}
?>
