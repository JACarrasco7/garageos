<?php

namespace App\Modules\Alerts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Http\Requests\UpdateAlertRuleRequest;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AlertsController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Alerts/Index', [
            'alerts' => $request->user()->notifications()->latest()->paginate(10),
            'unread' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    public function mobileIndex(Request $request): Response
    {
        return Inertia::render('Mobile/Alerts/Index', [
            'alerts' => $request->user()->notifications()->latest()->limit(50)->get(),
            'unread' => $request->user()->notifications()->unread()->count(),
        ]);
    }

    public function update(UpdateAlertRuleRequest $request, AlertRule $rule): RedirectResponse
    {
        $rule->update($request->validated());

        return back()->with('success', 'Aviso guardado.');
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->notifications()->unread()->update(['read_at' => now()]);

        return back();
    }
}
