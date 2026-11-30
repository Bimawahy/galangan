<?php

namespace App\Models;

use App\Models\Concerns\ScopesForUserBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use ScopesForUserBranch;

    protected $fillable = ['invoice_no', 'user_id', 'branch_id', 'customer_id', 'customer_name', 'vehicle_plate', 'payment_method', 'discount', 'total', 'paid', 'note'];

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
