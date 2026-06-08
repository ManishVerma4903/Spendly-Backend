<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class RecreateBankAccountsTableAndAddSoftDeletes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Recreate the bank_accounts table if it doesn't exist
        if (!Schema::hasTable('bank_accounts')) {
            Schema::create('bank_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->onDelete('cascade');
                $table->foreignId('bank_id')->nullable()->constrained('banks')->onDelete('set null');
                $table->string('account_name');
                $table->string('account_number')->nullable();
                $table->decimal('balance', 15, 2)->default(0);
                $table->string('account_type')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            // If the table exists, ensure we have the new columns
            Schema::table('bank_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('bank_accounts', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('account_type');
                }
                if (!Schema::hasColumn('bank_accounts', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        // 2. Add bank_account_id column to expenses table if it doesn't exist
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'bank_account_id')) {
                $table->foreignId('bank_account_id')->nullable()->after('bank_id')->constrained('bank_accounts')->onDelete('set null');
            }
        });

        // 3. Migrate existing JSON data from users.bank_account_ids back to bank_accounts table
        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $accounts = json_decode($user->bank_account_ids ?? '[]', true);
            if (is_array($accounts)) {
                foreach ($accounts as $account) {
                    if (is_numeric($account)) {
                        $bankAccountId = DB::table('bank_accounts')->insertGetId([
                            'user_id' => $user->id,
                            'bank_id' => (int) $account,
                            'account_name' => 'Legacy Account',
                            'balance' => 0,
                            'account_type' => 'Secondary',
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Update expenses associated with this legacy bank_id
                        DB::table('expenses')
                            ->where('user_id', $user->id)
                            ->where('bank_id', $account)
                            ->update(['bank_account_id' => $bankAccountId]);

                    } elseif (is_array($account)) {
                        $bankAccountId = DB::table('bank_accounts')->insertGetId([
                            'user_id' => $user->id,
                            'bank_id' => isset($account['bank_id']) ? (int) $account['bank_id'] : null,
                            'account_name' => $account['account_name'] ?? 'Legacy Account',
                            'balance' => $account['balance'] ?? 0,
                            'account_type' => $account['account_type'] ?? 'Secondary',
                            'is_active' => !($account['is_archived'] ?? false),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // Update expenses associated with this user and bank_id
                        if (isset($account['bank_id'])) {
                            DB::table('expenses')
                                ->where('user_id', $user->id)
                                ->where('bank_id', $account['bank_id'])
                                ->update(['bank_account_id' => $bankAccountId]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'bank_account_id')) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            }
        });

        Schema::dropIfExists('bank_accounts');
    }
}
