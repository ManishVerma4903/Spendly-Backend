<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RestructureBankAccountsToUserColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Drop foreign key in users table
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'default_bank_account_id')) {
                // Drop foreign key first
                $table->dropForeign(['default_bank_account_id']);
                $table->dropColumn('default_bank_account_id');
            }
            if (!Schema::hasColumn('users', 'bank_account_ids')) {
                $table->json('bank_account_ids')->nullable()->after('password');
            }
        });

        // 2. Drop foreign key in expenses table
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'bank_account_id')) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            }
        });

        // 3. Drop the table
        Schema::dropIfExists('bank_accounts');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bank_account_ids');
            $table->unsignedBigInteger('default_bank_account_id')->nullable();
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('bank_account_id')->nullable();
        });

        // Note: We can't easily recreate the table structure here in down() without repeating it all
    }
}
