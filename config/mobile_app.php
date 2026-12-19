<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Android app update policy
    |--------------------------------------------------------------------------
    |
    | The Android app checks this on launch. Raise latest_* when a new Play
    | Store build is published. Raise min_version_code when older builds can
    | no longer call the current APIs — those installs then get a forced
    | update prompt, and API requests that send X-App-Version-Code are
    | rejected with HTTP 426 until the user updates.
    |
    */

    'android' => [
        'latest_version_code' => (int) env('ANDROID_LATEST_VERSION_CODE', 12),
        'latest_version_name' => (string) env('ANDROID_LATEST_VERSION_NAME', '3.5'),
        'min_version_code' => (int) env('ANDROID_MIN_VERSION_CODE', 1),
        'force_update' => filter_var(env('ANDROID_FORCE_UPDATE', false), FILTER_VALIDATE_BOOLEAN),
        'treat_missing_version_as_outdated' => filter_var(
            env('ANDROID_TREAT_MISSING_VERSION_AS_OUTDATED', false),
            FILTER_VALIDATE_BOOLEAN
        ),
        'store_url' => (string) env(
            'ANDROID_STORE_URL',
            'https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho'
        ),
        'optional_message' => (string) env(
            'ANDROID_UPDATE_MESSAGE',
            'A new version of The Eternal Echo is available. Update to keep quizzes, duas, and other features working.'
        ),
        'force_message' => (string) env(
            'ANDROID_FORCE_UPDATE_MESSAGE',
            'This version of The Eternal Echo can no longer use the latest server features. Please update from the Play Store to continue.'
        ),
    ],

];
