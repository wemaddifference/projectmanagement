<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\ProjectNotification;
use Illuminate\Console\Command;

class SendTaskReminders extends Command
{
    protected $signature = 'projecthub:remind';

    protected $description = 'Notify assignees about tasks due today or overdue';

    public function handle(): int
    {
        $count = 0;
        $tasks = Task::with(['assignees', 'project', 'status'])
            ->whereNotNull('due_date')->whereDate('due_date', '<=', today())
            ->whereHas('status', fn ($q) => $q->where('is_closed', false))
            ->whereHas('project', fn ($q) => $q->where('is_archived', false)->where('is_template', false))
            ->get();

        foreach ($tasks as $t) {
            $msg = $t->due_date->isToday()
                ? "{$t->key_label} {$t->name} is due today"
                : "{$t->key_label} {$t->name} is overdue (due {$t->due_date->format('M j')})";
            ProjectNotification::send($t->assignees, null, $msg, route('projects.tasks.show', [$t->project_id, $t->id]), 'clock');
            $count += $t->assignees->count();
        }
        $this->info("Sent {$count} reminders.");

        return self::SUCCESS;
    }
}
