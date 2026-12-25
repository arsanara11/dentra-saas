<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DentalRecord extends Model
{
    use BelongsToTenant;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'doctor_id',
        'appointment_id',
        'queue_id',
        'examined_at',
        'status',
        'completed_at',
        'chief_complaint',
        'diagnosis',
        'treatment',
        'prescription',
        'clinical_notes',
        'next_visit_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'examined_at' => 'datetime',
            'completed_at' => 'datetime',
            'next_visit_at' => 'date',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(Queue::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DentalRecordItem::class)->orderBy('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(DentalRecordRevision::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isLockedToQueue(): bool
    {
        return $this->queue_id !== null;
    }

    public function getItemsTotalAttribute(): float
    {
        return round(
            (float) $this->items->sum(fn (DentalRecordItem $item) => (float) $item->unit_price * (int) $item->quantity),
            2
        );
    }
}
