<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Audit_mr_model::class, function (Faker\Generator $faker) {
    $actions = [
        'login',
        'logout',
        'view_client',
        'view_report',
        'admin_settings',
        'filter_change',
        'export_csv',
        'module_enable',
    ];
    $roles = ['admin', 'manager', 'archiver', 'user'];

    return [
        'username' => $faker->randomElement(['demo', 'admin', 'operator']),
        'ip_address' => '10.0.' . $faker->numberBetween(0, 255) . '.' . $faker->numberBetween(2, 254),
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15',
        'timestamp' => $faker->dateTimeBetween('-90 days')->format('U'),
        'action' => $faker->randomElement($actions),
        'role' => $faker->randomElement($roles),
    ];
});
