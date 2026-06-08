<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\BankAccount;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    public function run()
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
            ]);
        }

        $user->bankAccounts()->createMany([
            [
                'account_name' => 'HDFC Bank',
                'account_number' => 'XXXX1234',
                'balance' => 50000.00,
                'account_type' => 'Savings',
            ],
            [
                'account_name' => 'Cash Wallet',
                'balance' => 1200.50,
                'account_type' => 'Cash',
            ],
            [
                'account_name' => 'SBI Credit Card',
                'balance' => 0.00,
                'account_type' => 'Credit',
            ],
        ]);

        // Set the first one as default
        $user->update(['default_bank_account_id' => $user->bankAccounts()->first()->id]);
    }
}
