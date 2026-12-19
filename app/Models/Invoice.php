<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'void' => 'Void'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'due_date' => 'date', 'subtotal' => 'float', 'total' => 'float', 'tax_percent' => 'float'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class); }

    public function recalculate(): void
    {
        $subtotal = (float) $this->items()->sum('amount');
        $this->update(['subtotal' => $subtotal, 'total' => round($subtotal * (1 + $this->tax_percent / 100), 2)]);
    }
}
