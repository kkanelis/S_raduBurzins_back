<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarReminderSettingsController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'calendar_reminders_enabled' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $user->calendar_reminders_enabled = $validated['calendar_reminders_enabled'];
        $user->save();

        return response()->json([
            'calendar_reminders_enabled' => $user->calendar_reminders_enabled,
        ]);
    }
}
