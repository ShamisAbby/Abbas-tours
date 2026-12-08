<?php

/* German validation messages for the public website (the admin dashboard uses English). */

return [
    'accepted' => 'Bitte bestätigen Sie dieses Feld.',
    'after' => 'Bitte wählen Sie ein späteres Datum.',
    'after_or_equal' => 'Das Datum darf nicht in der Vergangenheit liegen.',
    'array' => 'Die Auswahl ist ungültig.',
    'before_or_equal' => 'Bitte wählen Sie ein früheres Datum.',
    'between' => [
        'numeric' => 'Der Wert muss zwischen :min und :max liegen.',
        'string' => 'Bitte zwischen :min und :max Zeichen eingeben.',
        'array' => 'Bitte zwischen :min und :max Einträge wählen.',
    ],
    'boolean' => 'Die Auswahl ist ungültig.',
    'confirmed' => 'Die Bestätigung stimmt nicht überein.',
    'date' => 'Bitte geben Sie ein gültiges Datum ein.',
    'date_format' => 'Bitte geben Sie ein gültiges Datum ein.',
    'email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
    'exists' => 'Die Auswahl ist ungültig.',
    'in' => 'Die Auswahl ist ungültig.',
    'integer' => 'Bitte geben Sie eine ganze Zahl ein.',
    'max' => [
        'numeric' => 'Der Wert darf höchstens :max sein.',
        'string' => 'Bitte höchstens :max Zeichen eingeben.',
        'array' => 'Bitte höchstens :max Einträge wählen.',
    ],
    'min' => [
        'numeric' => 'Der Wert muss mindestens :min sein.',
        'string' => 'Bitte mindestens :min Zeichen eingeben.',
        'array' => 'Bitte mindestens :min Einträge wählen.',
    ],
    'numeric' => 'Bitte geben Sie eine Zahl ein.',
    'regex' => 'Das Format ist ungültig.',
    'required' => 'Dieses Feld ist erforderlich.',
    'required_if' => 'Dieses Feld ist erforderlich.',
    'string' => 'Bitte geben Sie einen Text ein.',
    'url' => 'Bitte geben Sie eine gültige URL ein.',
    'uuid' => 'Ungültige Anfrage.',

    // Custom rule messages used by the forms
    'custom' => [
        'phone' => ['regex' => 'Bitte geben Sie eine gültige Telefonnummer ein.'],
        'travel_date' => ['after_or_equal' => 'Das Reisedatum muss in der Zukunft liegen.'],
    ],
    'attributes' => [],
];
