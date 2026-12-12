<?php

namespace App\Services\Operations;

use App\Models\AppointmentSlot;
use App\Models\CitizenAppointment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class AppointmentBookings
{
    public function __construct(private LockedRequest $locks) {}

    public function existingForAcceptance(CitizenServiceRequest $request): ?CitizenAppointment
    {
        return $request->appointments()->where('active_request_key', $request->id)
            ->where('user_id', $request->user_id)->where('government_service_id', $request->government_service_id)
            ->whereIn('status', ['booked', 'confirmed'])
            ->whereHas('slot', fn ($query) => $query->where('government_service_id', $request->government_service_id)
                ->where('is_active', true)->where('ends_at', '>', now()))
            ->with('slot')->first();
    }

    public function reserveForAcceptance(User $actor, User $owner, GovernmentService $service, CitizenServiceRequest $request, array $context): void
    {
        if ($this->existingForAcceptance($request)) {
            return;
        }
        if ($request->appointments()->whereNotNull('active_request_key')->exists()) {
            $this->fail('يوجد موعد قائم لهذا الطلب.');
        }
        if (! empty($context['appointment_slot_id'])) {
            $slot = AppointmentSlot::whereKey($context['appointment_slot_id'])->lockForUpdate()->first();
        } else {
            $input = validator($context, ['visit_starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
                'visit_center' => ['required', 'string', 'max:150']])->validate();
            $start = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $input['visit_starts_at'], config('operations.timezone'))->utc();
            $end = $start->addMinutes(30);
            if (! $start->isFuture() || AppointmentSlot::where('government_service_id', $service->id)
                ->where('center', $input['visit_center'])->where('is_active', true)
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists()) {
                $this->fail('اختر وقتًا مستقبليًا متاحًا أو استخدم فترة الحجز المسجلة للمركز.');
            }
            $slot = (new AppointmentSlot)->forceFill(['government_service_id' => $service->id, 'center' => $input['visit_center'],
                'starts_at' => $start, 'ends_at' => $end, 'capacity' => 1, 'created_by' => $actor->id, 'is_active' => true]);
            $slot->save();
        }
        $this->reserve($actor, $owner, $service, $request, $slot);
    }

    public function book(User $actor, CitizenServiceRequest $request, int $slotId): CitizenAppointment
    {
        return $this->locks->run($actor, $request, 'operate', function ($actor, $owner, $service, $request) use ($slotId) {
            if (\App\Services\Identity\IdentityJourney::applies($request)) {
                app(\App\Services\Identity\IdentityJourney::class)->assertScheduling($actor, $request);
            }
            if ($request->appointments()->whereNotNull('active_request_key')->exists()) {
                $this->fail('يوجد موعد قائم لهذا الطلب. استخدم إعادة الجدولة.');
            }
            $slot = AppointmentSlot::whereKey($slotId)->lockForUpdate()->first();

            return $this->reserve($actor, $owner, $service, $request, $slot);
        });
    }

    private function reserve($actor, $owner, $service, $request, ?AppointmentSlot $slot): CitizenAppointment
    {
        if (! $service->is_active || ! $service->rules_approved || ! $slot || $slot->government_service_id !== $service->id || ! $slot->available()) {
            $this->fail('الموعد غير متاح أو ممتلئ أو لا يخص هذه الخدمة.');
        }
        $booking = (new CitizenAppointment)->forceFill(['user_id' => $owner->id, 'government_service_id' => $service->id, 'citizen_service_request_id' => $request->id, 'appointment_slot_id' => $slot->id, 'status' => 'booked', 'active_request_key' => $request->id, 'recorded_by' => $actor->id]);
        $booking->save();
        if (\App\Services\Identity\IdentityJourney::applies($request) && app(\App\Services\Identity\IdentityJourney::class)->paid($request)) {
            app(\App\Services\Identity\IdentityJourney::class)->notify($owner, $request, 'appointment:'.$booking->id,
                $request->service_code === 'identity-renewal' ? 'موعد استلام البطاقة المجددة' : 'موعد حضور لإصدار الهوية',
                'موعدك '.$slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i').' في '.$slot->center.'. أحضر أصول الوثائق.'
                .($request->service_code === 'identity-first-issue' ? ' تُستكمل محاكاة فحص الدم والتصوير والبصمة في المركز.' : ' أحضر أصل البطاقة السابقة.'));
        }
        $this->locks->invalidate($request);
        $this->locks->audit('appointment_booked', $booking->id, $request, $actor);

        return $booking;
    }

    public function change(User $actor, CitizenAppointment $booking, string $action, ?int $slotId = null): void
    {
        $this->locks->run($actor, $booking->application, 'operate', function ($actor, $owner, $service, $request) use ($booking, $action, $slotId) {
            if (\App\Services\Identity\IdentityJourney::applies($request)) {
                app(\App\Services\Identity\IdentityJourney::class)->assertScheduling($actor, $request);
                if ($request->identityCardForm->arrived_at) { throw ValidationException::withMessages(['appointment' => 'لا يمكن تغيير موعد بعد تسجيل الحضور.']); }
                if ($action === 'completed') { throw ValidationException::withMessages(['appointment' => 'اكتمال موعد الهوية يسجل بعد استيفاء أدلة الزيارة والاعتماد، ولا يسجل يدويًا قبل ذلك.']); }
            }
            // The service lock serializes all slots of this service; keep slot ordering stable too.
            $slots = AppointmentSlot::whereIn('id', array_filter([$booking->appointment_slot_id, $slotId]))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = CitizenAppointment::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $slot = $slots->get($current->appointment_slot_id);
            if (! in_array($current->status, ['booked', 'confirmed'], true) || ! $slot) {
                $this->fail('لا يمكن تعديل هذا الموعد بعد انتهاء حالته.');
            }
            if (in_array($action, ['cancel', 'reschedule'], true)) {
                if (! $slot->starts_at->isFuture() && ! ($action === 'reschedule' && $request->service_code === 'identity-first-issue'
                    && \App\Services\Identity\IdentityJourney::applies($request))) {
                    $this->fail('انتهى وقت الإلغاء أو إعادة الجدولة.');
                }
                $current->forceFill(['status' => 'cancelled', 'active_request_key' => null])->save();
                if ($action === 'reschedule') {
                    $this->reserve($actor, $owner, $service, $request, $slots->get($slotId));
                }
            } else {
                if ($actor->role !== 'employee') {
                    abort(403);
                }
                if (($action === 'confirmed' && ($current->status !== 'booked' || ! $slot->starts_at->isFuture()))
                    || (in_array($action, ['completed', 'no_show'], true) && $slot->starts_at->isFuture())
                    || ! in_array($action, ['confirmed', 'completed', 'no_show'], true)) {
                    $this->fail('الانتقال المطلوب لحالة الموعد غير مسموح.');
                }
                $current->forceFill(['status' => $action, 'active_request_key' => in_array($action, ['completed', 'no_show'], true) ? null : $request->id])->save();
            }
            $this->locks->invalidate($request);
            $this->locks->audit('appointment_'.$action, $current->id, $request, $actor);
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['appointment' => $message]);
    }
}
