<?php
require_once __DIR__ . '/../../includes/auth.php';

$email = 'john.doe.' . rand(10000, 99999) . '@example.com';
$data = [
    'name' => 'John Doe',
    'email' => $email,
    'password' => 'Test1234',
    'confirm_password' => 'Test1234',
    'company' => 'Acme Corp',
    'phone' => '1234567890',
    'address' => '123 Main St'
];

$result = registerClient($data);
print_r($result);
