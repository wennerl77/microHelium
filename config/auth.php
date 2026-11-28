<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option controls the default authentication "guard" and password
    | reset options for your application. You may change these defaults
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | here which uses session storage and the Eloquent user provider.
    |
    | All authentication drivers have a user provider. This defines how the
    | users are actually retrieved out of your database or other storage
    | mechanisms used by this application to persist your user's data.
    |
    | Supported: "session", "token"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'api' => [
            'driver' => 'token',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication drivers have a user provider. This defines how the
    | users are actually retrieved out of your database or other storage
    | mechanisms used by this application to persist your user's data.
    |
    | If you have multiple user tables or models you may configure multiple
    | sources which represent each model / table. These sources may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => Helium\User::class,
            'table' => 'users',
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | You may specify multiple password reset configurations if you have more
    | than one user table or model in the application and you want to have
    | separate password reset settings based on the specific user types.
    |
    | The expire time is the number of minutes that the reset token should be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_resets',
            'expire' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Admin Credentials
    |--------------------------------------------------------------------------
    |
    | Used by AdminSeeder to provision the initial administrator account.
    |
    */
    'admin' => [
        'username' => env('DEFAULT_ADMIN_USERNAME', 'admin'),
        'email' => env('DEFAULT_ADMIN_EMAIL', 'admin@microhelium.local'),
        'password' => env('DEFAULT_ADMIN_PASSWORD', 'admin123'),
        'fullname' => env('DEFAULT_ADMIN_NAME', 'Administrator'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Lab Staff Credentials (Labs 1, 2 e 3)
    |--------------------------------------------------------------------------
    |
    | Used by StaffLabSeeder and Lab::ensureDefaultsForSite() to provision
    | and pre-link one distinct staff account per lab.
    |
    */
    'staff_labs' => [
        1 => [
            'username' => env('STAFF_LAB1_USERNAME', 'staff_lab1'),
            'email' => env('STAFF_LAB1_EMAIL', 'staff.lab1@microhelium.local'),
            'fullname' => env('STAFF_LAB1_FULLNAME', 'Staff Lab 1 - IFMG Ouro Branco'),
            'password' => env('STAFF_LAB1_PASSWORD'),
        ],
        2 => [
            'username' => env('STAFF_LAB2_USERNAME', 'staff_lab2'),
            'email' => env('STAFF_LAB2_EMAIL', 'staff.lab2@microhelium.local'),
            'fullname' => env('STAFF_LAB2_FULLNAME', 'Staff Lab 2 - IFMG Ouro Branco'),
            'password' => env('STAFF_LAB2_PASSWORD'),
        ],
        3 => [
            'username' => env('STAFF_LAB3_USERNAME', 'staff_lab3'),
            'email' => env('STAFF_LAB3_EMAIL', 'staff.lab3@microhelium.local'),
            'fullname' => env('STAFF_LAB3_FULLNAME', 'Staff Lab 3 - IFMG Ouro Branco'),
            'password' => env('STAFF_LAB3_PASSWORD'),
        ],
    ],

];

