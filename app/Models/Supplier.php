<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'contact_person', 'phone', 'email', 'address', 'city', 'status', 'rating'])]
class Supplier extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'float',
        ];
    }

    /**
     * Products supplied by this supplier.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_supplier')
            ->withPivot('supply_price')
            ->withTimestamps();
    }

    /**
     * Purchase transactions fulfilled by this supplier.
     *
     * @return HasMany<StockProcurement, $this>
     */
    public function stockProcurements(): HasMany
    {
        return $this->hasMany(StockProcurement::class);
    }

    /**
     * Scope: only active suppliers.
     *
     * @param  Builder<Supplier>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /**
     * Scope: search suppliers by name, code, PIC, city, or supplied product name/SKU/brand/category.
     *
     * @param  Builder<Supplier>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $clean = trim((string) $term);
        if ($clean === '') {
            return;
        }

        $tokens = array_values(array_filter(preg_split('/\s+/', $clean) ?: []));

        $query->where(function (Builder $q) use ($clean, $tokens): void {
            $q->where('name', 'like', '%'.$clean.'%')
                ->orWhere('code', 'like', '%'.$clean.'%')
                ->orWhere('contact_person', 'like', '%'.$clean.'%')
                ->orWhere('city', 'like', '%'.$clean.'%')
                ->orWhereHas('products', function (Builder $prodQuery) use ($clean, $tokens): void {
                    $prodQuery->where(function (Builder $pq) use ($clean, $tokens): void {
                        $pq->where('products.name', 'like', '%'.$clean.'%')
                            ->orWhere('products.sku', 'like', '%'.$clean.'%')
                            ->orWhere('products.brand', 'like', '%'.$clean.'%')
                            ->orWhereHas('category', fn (Builder $cq) => $cq->where('categories.name', 'like', '%'.$clean.'%'));

                        if (count($tokens) > 1) {
                            $pq->orWhere(function (Builder $tokenQuery) use ($tokens): void {
                                foreach ($tokens as $tok) {
                                    $tokenQuery->orWhere('products.name', 'like', '%'.$tok.'%');
                                }
                            });
                        }
                    });
                });
        });
    }

    /**
     * Find a supplier by ID or code.
     */
    public static function findByIdentifier(string|int $identifier): ?self
    {
        return static::query()
            ->where(function (Builder $query) use ($identifier): void {
                if (is_numeric($identifier)) {
                    $query->where('id', (int) $identifier)
                        ->orWhere('code', (string) $identifier);

                    return;
                }

                $query->where('code', $identifier);
            })
            ->first();
    }
}
