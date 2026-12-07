<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\IdentityCardAttestation;
use App\Models\User;
use App\Services\IdentityAttestations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EmployeeNotificationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'read' => ['nullable', 'in:read,unread'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'passport_notice' => ['sometimes', 'uuid'],
        ]);
        $notifications = $request->user()->notifications()
            ->when(($filters['read'] ?? '') === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when(($filters['read'] ?? '') === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->latest('created_at')->latest('id')->paginate(20)->withQueryString();
        $unread = $request->user()->unreadNotifications()->count();

        $passportNotice = null;
        $passportApp = null;
        if (isset($filters['passport_notice'])) {
            $passportNotice = $request->user()->notifications()->findOrFail($filters['passport_notice']);
            if (isset($passportNotice->data['passport_application_id'])) {
                $passportApp = \App\Models\PassportApplication::with(['office', 'governorate'])->findOrFail($passportNotice->data['passport_application_id']);
                Gate::authorize('view', $passportApp);
            }
        }

        $view = $request->routeIs('admin.notifications.index') ? 'admin.notifications' : 'employee.notifications';

        return response()->view($view, compact('notifications', 'unread', 'passportNotice', 'passportApp'))->header('Cache-Control', 'no-store, private');
    }

    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $kind = $notification->data['kind'] ?? null;
        if (isset($notification->data['passport_application_id'])) {
            $passport = \App\Models\PassportApplication::findOrFail($notification->data['passport_application_id']);
            Gate::authorize('view', $passport);
            $notification->markAsRead();

            if ($kind === 'passport_submitted') {
                return redirect()->route('employee.passport.show', $passport);
            }
            return redirect()->route('employee.notifications.index', ['passport_notice' => $notification->id]);
        }
        if ($kind === 'lost_card_report') {
            abort_unless(app(\App\Services\LostCardWorkflow::class)->canOperate($request->user()), 403);
            $case = \App\Models\LostCardCase::findOrFail($notification->data['lost_card_case_id'] ?? 0);
            $notification->markAsRead();

            return redirect()->route('employee.lost-cards.show', $case);
        }
        if ($kind === 'neighborhood_attestation') {
            $attestation = IdentityCardAttestation::findOrFail($notification->data['attestation_id'] ?? 0);
            if (! app(IdentityAttestations::class)->canAttest($request->user()->fresh(), $attestation)) {
                $notification->markAsRead();

                return redirect()->route('employee.notifications.index')
                    ->with('status', 'تعذر فتح هذا الإشعار لأن التكليف أو صلاحيات حسابك تغيّرت. تم تعليم الإشعار كمقروء، وما زالت بيانات الطلب محمية.');
            }
            $notification->markAsRead();

            return redirect()->route('employee.neighborhood-attestations.show', $attestation);
        }
        if (in_array($kind, ['employee_account', 'employee_permission'], true)) {
            abort_unless((int) ($notification->data['target_user_id'] ?? $request->user()->id) === (int) $request->user()->id, 403);
            $notification->markAsRead();

            return $kind === 'employee_permission'
                ? redirect()->to(route('employee.dashboard').'#my-permissions')
                : redirect()->route('profile.edit');
        }
        if ($notification->request_id) {
            $application = CitizenServiceRequest::findOrFail($notification->request_id);
            Gate::authorize('track', $application);
            $notification->markAsRead();

            if (in_array($application->status, ['submitted', 'under_review', 'requires_correction'], true)
                && Gate::allows('viewReview', $application)) {
                return redirect()->route('employee.applications.review', $application->id);
            }
            return redirect()->route('employee.tracking.show', $application->id);
        }
        abort_unless(in_array($kind, ['activation_request', 'activation_permission'], true), 404);
        Gate::authorize('manageCitizenActivation', User::class);
        if ($kind === 'activation_request') {
            $citizen = User::findOrFail($notification->data['citizen_id'] ?? 0);
            Gate::authorize('activateCitizen', $citizen);
            $notification->markAsRead();

            return redirect()->route('employee.accounts.show', $citizen);
        }
        $notification->markAsRead();

        return redirect()->route('employee.accounts.index', ['submitted' => 1]);
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back()->with('status', 'تم تعليم الإشعار كمقروء.');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'تم تعليم إشعاراتك الحالية كمقروءة.');
    }
}
