<?php
// Fail closed. All credentials and the personal allowlist are installed separately
// in an owner-only file outside the application and web root, never in Git.
$private = dirname(base_path()).'/.chatmuy/config.php';
$values = is_file($private) ? require $private : [];
if (!is_array($values)) $values=[];
return [
    'enabled' => ($values['enabled'] ?? false) === true,
    'external_processing_approved' => ($values['external_processing_approved'] ?? false) === true,
    'pilot_user_id' => $values['pilot_user_id'] ?? null,
    'model' => $values['model'] ?? 'gpt-6-luna',
    'api_key' => $values['api_key'] ?? null,
];