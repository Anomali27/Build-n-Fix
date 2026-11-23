<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'request_number',
    'product_id',
    'branch_id',
    'supplier_id',
    'requested_by',
    'processed_by',
    'type',
    'status',
    'requested_qty',
    'approved_qty',
    'unit_cost',
    'total_cost',
    'notes',
    'owner_notes',
    'processed_at',
])]
class StockProcurement extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const TYPE_RESTOCK_REQUEST = 'restock_request';

    public const TYPE_DIRECT_PURCHASE = 'direct_purchase';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_qty' => 'integer',
            'approved_qty' => 'integer',
            'unit_cost' => 'integer',
            'total_cost' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * Product requested or purchased.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Destination branch for the stock.
     *
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Supplier fulfilling the purchase.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Admin or Owner who created the request/purchase.
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Owner who approved, rejected, or executed the purchase.
     *
     * @return BelongsTo<User, $this>
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Human-readable status label in Indonesian.
     *
     * @return Attribute<string, never>
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_COMPLETED => 'Selesai & Stok Masuk',
            self::STATUS_REJECTED => 'Ditolak Owner',
            default => 'Menunggu Persetujuan Owner',
        });
    }

    /**
     * Scope: only pending requests waiting for owner action.
     *
     * @param  Builder<StockProcurement>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope: only completed supplier purchases.
     *
     * @param  Builder<StockProcurement>  $query
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->where('status', self::STATUS_COMPLETED);
    }
}
