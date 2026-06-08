<?php

namespace Database\Seeders;

use App\Models\Bank;
use Illuminate\Database\Seeder;

class MasterBankSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $banks = [
            ['name' => 'State Bank of India'],
            ['name' => 'HDFC Bank'],
            ['name' => 'ICICI Bank'],
            ['name' => 'Axis Bank'],
            ['name' => 'Kotak Mahindra Bank'],
            ['name' => 'Punjab National Bank'],
            ['name' => 'Bank of Baroda'],
            ['name' => 'Canara Bank'],
            ['name' => 'Union Bank of India'],
            ['name' => 'IDBI Bank'],
            ['name' => 'IndusInd Bank'],
            ['name' => 'Yes Bank'],
            ['name' => 'Federal Bank'],
            ['name' => 'IDFC First Bank'],
            ['name' => 'South Indian Bank'],
            ['name' => 'Bandhan Bank'],
            ['name' => 'Indian Bank'],
            ['name' => 'Central Bank of India'],
            ['name' => 'UCO Bank'],
            ['name' => 'Bank of India'],
            ['name' => 'Bank of Maharashtra'],
            ['name' => 'Punjab & Sind Bank'],
            ['name' => 'Indian Overseas Bank'],
            ['name' => 'RBL Bank'],
            ['name' => 'Karur Vysya Bank'],
            ['name' => 'City Union Bank'],
            ['name' => 'Karnataka Bank'],
            ['name' => 'Dhanlaxmi Bank'],
            ['name' => 'Tamilnad Mercantile Bank'],
            ['name' => 'Catholic Syrian Bank'],
            ['name' => 'DCB Bank'],
            ['name' => 'AU Small Finance Bank'],
            ['name' => 'Equitas Small Finance Bank'],
            ['name' => 'Ujjivan Small Finance Bank'],
            ['name' => 'Jana Small Finance Bank'],
            ['name' => 'Capital Small Finance Bank'],
            ['name' => 'North East Small Finance Bank'],
            ['name' => 'Suryoday Small Finance Bank'],
            ['name' => 'Utkarsh Small Finance Bank'],
            ['name' => 'Fincare Small Finance Bank'],
            ['name' => 'Shivalik Small Finance Bank'],
            ['name' => 'Unity Small Finance Bank'],
            ['name' => 'Paytm Payments Bank'],
            ['name' => 'Airtel Payments Bank'],
            ['name' => 'India Post Payments Bank'],
            ['name' => 'Fino Payments Bank'],
            ['name' => 'NSDL Payments Bank'],
            ['name' => 'Jio Payments Bank'],
            ['name' => 'Standard Chartered Bank'],
            ['name' => 'HSBC Bank'],
            ['name' => 'Deutsche Bank'],
            ['name' => 'DBS Bank'],
        ];

        foreach ($banks as $bank) {
            Bank::firstOrCreate(['name' => $bank['name']], $bank);
        }
    }
}
