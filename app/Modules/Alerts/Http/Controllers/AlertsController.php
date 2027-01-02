<?php

namespace App\Modules\Alerts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Alerts\Http\Requests\CompleteAlertRuleRequest;
use App\Modules\Alerts\Http\Requests\StoreAlertRuleRequest;
use App\Modules\Alerts\Http\Requests\UpdateAlertRuleRequest;
use App\Modules\Alerts\Models\AlertRule;
use App\Modules\Alerts\Models\Notification;
use App\Modules\Alerts\Support\UpcomingAlerts;
use App\Modules\Vehicle\Models\Vehicle;
use App\Modules\Vehicle\Support\ItvSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AlertsController extends Controller
{
    public function index(Request $request): Response
    {
        $inApp = $request->user()->notifications()->inApp();

        return Inertia::render('Alerts/Index', [
            'alerts' => (clone $inApp)->latest()->paginate(10),
            'unread' => (clone $inApp)->unread()->count(),
            'upcoming' => UpcomingAlerts::for($request->user()),
        ]);
    }

    public function calendar(Request $request): HttpResponse
    {
        return response(UpcomingAlerts::calendar($request->user()), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="avisos-garageos.ics"',
        ]);
    }

    public function update(UpdateAlertRuleRequest $request, AlertRule $rule): RedirectResponse
    {
        $data = $request->validated();
        $removedDate = $rule->trigger_date !== null
            && array_key_exists('trigger_date', $data)
            && blank($data['trigger_date']);

        $rule->update($data);

        return back()->with('success', $removedDate
            ? 'Aviso guardado. Se ha quitado la fecha.'
            : 'Aviso guardado.');
    }

    public function store(StoreAlertRuleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($vehicle, $data) {
            if ($data['type'] !== 'custom') {
                $data['label'] = null;
                $vehicle->alertRules()->where('type', $data['type'])->delete();
            }

            $vehicle->alertRules()->create($data);
        });

        return back()->with('success', 'Aviso añadido.');
    }

    public function complete(CompleteAlertRuleRequest $request, AlertRule $rule): RedirectResponse
    {
        $nextDate = $request->validated()['next_date'] ?? null;

        if ($rule->type === 'itv' && blank($nextDate)) {
            $nextDate = ItvSchedule::nextAfter($rule->vehicle, today());

            if ($nextDate === null) {
                throw ValidationException::withMessages([
                    'next_date' => 'Indica la fecha de la próxima ITV.',
                ]);
            }
        }

        $rule->complete($nextDate);

        return back()->with('success', $rule->trigger_date
            ? 'Hecho. El siguiente, el '.$rule->trigger_date->format('d/m/Y').'.'
            : 'Hecho. Cuando sepas la próxima fecha, ponla en el aviso.');
    }

    public function destroy(AlertRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule->vehicle->garage);
        abort_unless(in_array($rule->type, AlertRule::EXTRA_TYPES, true), 422);

        $rule->delete();

        return back()->with('success', 'Aviso borrado.');
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->notifications()->inApp()->unread()->update(['read_at' => now()]);

        return back();
    }
}
