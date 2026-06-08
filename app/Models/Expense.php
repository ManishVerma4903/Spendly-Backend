<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'total_amount',
        'user_share',
        'type',
        'transaction_type',
        'bank_id',
        'bank_account_id',
        'total_persons',
        'category',
        'payment_method',
        'expense_date',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'user_share' => 'decimal:2',
        'total_persons' => 'integer',
        'expense_date' => 'date',
        'bank_id' => 'integer',
        'bank_account_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function splits(): HasMany
    {
        return $this->hasMany(ExpenseSplit::class);
    }
}
