<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostEntry extends Model
{
    public const CATEGORIES = [
        'labor' => 'Main-d\'œuvre',
        'operating' => 'Frais d\'exploitation',
        'equipment' => 'Équipements et ressources',
        'idle_labor' => 'Main-d\'œuvre inactive',
        'equipment_downtime' => 'Arrêt d\'équipement',
        'emergency_delivery' => 'Livraison d\'urgence',
        'schedule_change' => 'Changement de planning',
        'subcontracting' => 'Sous-traitance',
        'lost_orders' => 'Pertes sur commandes perdues (estimé)',
        'reputation_loss' => 'Pertes de réputation (estimé)',
    ];

    public const NATURES = [
        'actual_expense' => 'Dépense financière réelle',
        'estimated_loss' => 'Perte économique estimée',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'nature',
        'amount',
        'incurred_date',
        'reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'incurred_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
