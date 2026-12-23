<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Services\ManagerNotifier;
use App\Support\Attribution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * «Перезвоните мне» (плавающая кнопка), заявка для юрлиц и «Сдать авто». Обязателен только телефон.
 */
class LeadController extends Controller
{
    public function store(StoreLeadRequest $request, ManagerNotifier $notifier): RedirectResponse|JsonResponse
    {
        if ($request->filled('website')) { // ловушка для ботов
            return $this->done($request);
        }

        $data = $request->validated();
        $details = $data['type'] === 'owner'
            ? array_filter(array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $data['details'] ?? []), fn ($v) => $v !== null && $v !== '')
            : [];

        $lead = Lead::query()->create([
            ...collect($data)->except(['pd_consent', 'details'])->all(),
            'details' => $details ?: null,
            'consent_at' => now(),
            'message' => isset($data['message']) ? trim(strip_tags($data['message'])) : null,
            'page' => mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null,
            'status' => 'new',
            'utm' => Attribution::fromRequest($request),
        ]);
        $notifier->leadCreated($lead);

        return $this->done($request);
    }

    private function done(Request $request): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back()->with('lead_sent', true)->withFragment('lead-form');
    }
}
