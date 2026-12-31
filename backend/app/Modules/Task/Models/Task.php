<?php

declare(strict_types=1);

namespace App\Modules\Task\Models;

use App\Modules\Event\Models\Event;
use App\Modules\Task\Enums\TaskPriority;
use App\Modules\Task\Enums\TaskStatus;
use App\Modules\Task\Enums\TaskUrgency;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tache de preparation, visible des seuls organisateurs.
 *
 * @property string $id
 * @property string $event_id
 * @property string|null $assignee_id membre responsable
 * @property string $title
 * @property string|null $description
 * @property CarbonImmutable|null $due_on date sans heure, dans le calendrier du lieu
 * @property TaskStatus $status
 * @property TaskPriority $priority
 */
#[Fillable(['assignee_id', 'title', 'description', 'due_on', 'status', 'priority'])]
#[UseFactory(TaskFactory::class)]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, HasUuids;

    private const SOON_DAYS = 7;

    /**
     * Evenement concerne.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Urgence a cette date du calendrier du lieu, ou null si rien ne presse.
     */
    public function urgency(CarbonImmutable $today): ?TaskUrgency
    {
        if ($this->due_on === null || $this->status === TaskStatus::Done) {
            return null;
        }
        $due = $this->due_on->toDateString();

        return match (true) {
            $due < $today->toDateString() => TaskUrgency::Overdue,
            $due <= $today->addDays(self::SOON_DAYS)->toDateString() => TaskUrgency::Soon,
            default => null,
        };
    }

    /**
     * Conversions de types des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_on' => 'immutable_date', 'status' => TaskStatus::class, 'priority' => TaskPriority::class];
    }
}
