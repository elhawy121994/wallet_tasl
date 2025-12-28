<?php

namespace Database\Seeders;

use App\Application\UseCases\CreateUserUseCase;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $createUserUseCase = app(CreateUserUseCase::class);

        $users = [
            [
                'name' => 'Ahmed Ali',
                'email' => 'ahmed.ali@example.com',
                'username' => 'ahmed_ali',
                'password' => 'password',
            ],
            [
                'name' => 'Mohammed Hassan',
                'email' => 'mohammed.hassan@example.com',
                'username' => 'mohammed_hassan',
                'password' => 'password',
            ],
            [
                'name' => 'Sara Ahmed',
                'email' => 'sara.ahmed@example.com',
                'username' => 'sara_ahmed',
                'password' => 'password',
            ],
            [
                'name' => 'Omar Khaled',
                'email' => 'omar.khaled@example.com',
                'username' => 'omar_khaled',
                'password' => 'password',
            ],
            [
                'name' => 'Fatima Ali',
                'email' => 'fatima.ali@example.com',
                'username' => 'fatima_ali',
                'password' => 'password',
            ],
        ];

        foreach ($users as $userData) {
            try {
                $createUserUseCase->execute(
                    $userData['name'],
                    $userData['email'],
                    $userData['username'],
                    $userData['password']
                );
            } catch (\DomainException $e) {
                // User already exists, skip
                continue;
            }
        }
    }
}
