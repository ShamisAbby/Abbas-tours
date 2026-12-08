<?php

/* Short English messages for the admin dashboard; anything not listed falls back to Laravel's defaults. */

return [
    'required' => 'This field is required.',
    'email' => 'Please enter a valid email address.',
    'max' => [
        'numeric' => 'Must not be greater than :max.',
        'string' => 'Maximum :max characters.',
        'array' => 'Maximum :max items.',
        'file' => 'Must not be larger than :max kilobytes.',
    ],
    'min' => [
        'numeric' => 'Must be at least :min.',
        'string' => 'Minimum :min characters.',
        'array' => 'At least :min items.',
        'file' => 'Must be at least :min kilobytes.',
    ],
    'integer' => 'Please enter a whole number.',
    'numeric' => 'Please enter a number.',
    'in' => 'Invalid selection.',
    'url' => 'Please enter a valid URL.',
    'confirmed' => 'The confirmation does not match.',
    'unique' => 'This value is already in use.',
    'regex' => 'The format is invalid.',
    'date' => 'Please enter a valid date.',
    'custom' => [
        'slug' => ['regex' => 'Only lowercase letters, numbers and hyphens are allowed.'],
    ],
];
