<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

class EventController extends Controller
{
    private function data(Request $request): array
    {
        $this->requireStaff();
        $d = $request->validate([
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:3000', 'location' => 'nullable|string|max:200',
            'start_at' => 'required|date', 'end_at' => 'nullable|date|after_or_equal:start_at', 'all_day' => 'nullable|boolean',
            'color' => 'nullable|string|max:9', 'project_id' => 'nullable|integer', 'attendees' => 'nullable|array',
        ]);
        $user = $this->me();
        $d['project_id'] = ! empty($d['project_id'])
            ? Project::visibleTo($user)->where('projects.id', $d['project_id'])->value('projects.id')
            : null;
        $d['all_day'] = $request->boolean('all_day');
        $d['color'] = $d['color'] ?? '#7c5cff';

        return $d;
    }

    public function store(Request $request)
    {
        $d = $this->data($request);
        $attendees = User::where('portal_id', $this->me()->portal_id)->whereIn('id', $d['attendees'] ?? [])->pluck('id');
        unset($d['attendees']);
        $e = new Event($d);
        $e->portal_id = $this->me()->portal_id;
        $e->creator_id = $this->me()->id;
        $e->save();
        $e->attendees()->sync($attendees);

        return back()->with('success', 'Event created.');
    }

    public function update(Request $request, Event $event)
    {
        abort_unless($event->portal_id === $this->me()->portal_id, 404);
        $d = $this->data($request);
        $attendees = User::where('portal_id', $this->me()->portal_id)->whereIn('id', $d['attendees'] ?? [])->pluck('id');
        unset($d['attendees']);
        $event->update($d);
        $event->attendees()->sync($attendees);

        return back()->with('success', 'Event updated.');
    }

    public function destroy(Event $event)
    {
        abort_unless($event->portal_id === $this->me()->portal_id, 404);
        abort_unless($event->creator_id === $this->me()->id || $this->me()->isAdmin(), 403);
        $event->delete();

        return back()->with('success', 'Event deleted.');
    }
}
