<?php

namespace App\Http\Controllers;

use App\Enums\PassportApplicationStatus;
use App\Models\CitizenServiceRequest;
use App\Models\LostCardCase;
use App\Models\PassportApplication;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Postal\PostalCollections;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CitizenNotificationController extends Controller
{
    private function paidForVisit(CitizenServiceRequest $application): bool
    {
        return DocumentRenewal::applies($application)
            ? $application->charge?->status === 'paid' && (bool) $application->charge->postalCollection
            : app(IdentityJourney::class)->paid($application);
    }

    private function isVisitNotice($notification): bool
    {
        return in_array($notification->data['kind'] ?? null, ['identity_first_issue_paid', 'renewal_paid'], true)
            || in_array($notification->data['title'] ?? null, ['تم دفع رسوم إصدار بطاقة شخصية', 'تم قبول طلبك وتأكيد السداد'], true);
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['read' => ['nullable', 'in:read,unread'], 'page' => ['sometimes', 'integer', 'min:1'],
            'visit' => ['sometimes', 'uuid'], 'card' => ['sometimes', 'uuid', 'prohibits:visit'],
            'passport_visit' => ['sometimes', 'uuid', 'prohibits:visit,card']]);
        $notifications = $request->user()->notifications()->when(($filters['read'] ?? null) === 'read', fn ($q) => $q->whereNotNull('read_at'))->when(($filters['read'] ?? null) === 'unread', fn ($q) => $q->whereNull('read_at'))->latest('created_at')->latest('id')->paginate(20)->withQueryString();
        $unread = $request->user()->unreadNotifications()->count();
        $firstIssueRequestIds = $request->user()->serviceRequests()->where('service_code', 'identity-first-issue')
            ->whereIn('id', $notifications->getCollection()->pluck('request_id')->filter()->unique())->pluck('id')->flip();
        $passportRequestIds = $request->user()->serviceRequests()->where('service_code', 'passport-first-issue')
            ->whereIn('id', $notifications->getCollection()->pluck('request_id')->filter()->unique())->pluck('id')->flip();

        $visit = null;
        $visitApplication = null;
        $issuedCard = null;
        $issuedCardVisit = null;
        $passportVisit = null;
        if (isset($filters['passport_visit'])) {
            $notice = $request->user()->notifications()->findOrFail($filters['passport_visit']);
            abort_unless(isset($notice->data['passport_application_id']), 404);
            $passportVisit = PassportApplication::with(['office.governorate', 'activeAppointment', 'serviceRequest.charge'])
                ->findOrFail($notice->data['passport_application_id']);
            Gate::authorize('view', $passportVisit);
        }
        if (isset($filters['card'])) {
            $notice = $request->user()->notifications()->findOrFail($filters['card']);
            abort_unless(in_array($notice->data['kind'] ?? null, ['identity_first_issue_issued', 'lost_card_issued'], true) && $notice->document_id, 404);
            $issuedCard = $request->user()->documents()->findOrFail($notice->document_id);
            Gate::authorize('view', $issuedCard);
            if ($issuedCard->citizen_service_request_id) {
                $issuedCardVisit = CitizenServiceRequest::find($issuedCard->citizen_service_request_id)
                    ?->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])
                    ->with('slot')->latest('id')->first()?->slot;
            }
        }
        if (isset($filters['visit'])) {
            $notice = $request->user()->notifications()->findOrFail($filters['visit']);
            abort_unless($notice->request_id && $this->isVisitNotice($notice), 404);
            $visitApplication = $request->user()->serviceRequests()->whereIn('service_code', ['identity-first-issue', 'identity-renewal', 'identity-lost', ...DocumentRenewal::CODES])->findOrFail($notice->request_id);
            abort_unless(in_array($visitApplication->status, ['accepted', 'approved', 'processing', 'completed'], true)
                && $this->paidForVisit($visitApplication), 404);
            $visit = $visitApplication->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])
                ->with('slot')->latest('id')->first()?->slot;
        }

        $citizen = $request->user();
        $activationRequest = $citizen->role === 'citizen' ? $citizen->activationRequest : null;
        $isLocalMockActivation = $citizen->role === 'citizen'
            && MockCivilSystems::enabled()
            && str_ends_with((string) $citizen->activation_source, '_local_mock');

        return response()->view('citizen.notifications.index', compact(
            'notifications',
            'unread',
            'visit',
            'visitApplication',
            'firstIssueRequestIds',
            'passportRequestIds',
            'issuedCard',
            'issuedCardVisit',
            'passportVisit',
            'citizen',
            'activationRequest',
            'isLocalMockActivation'
        ))->header('Cache-Control', 'no-store, private');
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

    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        if (isset($notification->data['passport_application_id'])) {
            $passport = PassportApplication::findOrFail($notification->data['passport_application_id']);
            Gate::authorize('view', $passport);
            $notification->markAsRead();

            $parameters = ['passport' => $passport];
            if (($notification->data['kind'] ?? null) === 'passport_paid' && $passport->paid_at && $passport->activeAppointment) {
                return redirect()->route('citizen.notifications.index', ['passport_visit' => $notification->id]);
            }
            if (($notification->data['kind'] ?? null) === 'passport_invoice'
                && $passport->statusEnum() === PassportApplicationStatus::AwaitingPayment) {
                $parameters['invoice'] = 1;
            }

            return redirect()->route('citizen.passport.show', $parameters);
        }
        if (($notification->data['kind'] ?? null) === 'lost_card_ready') {
            $case = LostCardCase::where('user_id', $request->user()->id)->findOrFail($notification->data['lost_card_case_id'] ?? 0);
            $notification->markAsRead();

            return redirect()->route('citizen.lost-cards.show', $case);
        }
        if (($notification->data['kind'] ?? '') === 'request_activity' && isset($notification->data['identity_form_id'])) {
            $form = $request->user()->identityCardForms()->findOrFail($notification->data['identity_form_id']);
            abort_if($notification->request_id && $form->citizen_service_request_id !== $notification->request_id, 404);
            $notification->markAsRead();

            return redirect()->route('citizen.identity-card.show', [
                'form' => $form,
                'step' => $form->attestation?->status === 'approved' ? 7 : 6,
            ]);
        }
        if (in_array($notification->data['kind'] ?? '', ['employee_account', 'employee_permission'], true) && ! $notification->request_id && ! $notification->document_id) {
            abort_unless((int) ($notification->data['target_user_id'] ?? $request->user()->id) === (int) $request->user()->id, 403);
            $notification->markAsRead();

            return redirect()->route('profile.edit');
        }
        if (($notification->data['kind'] ?? '') === 'attachment_update' && ! $notification->request_id && ! $notification->document_id) {
            $attachment = $request->user()->attachments()->findOrFail($notification->data['attachment_id'] ?? 0);
            Gate::authorize('view', $attachment);
            $notification->markAsRead();

            return redirect()->route('citizen.services.attachments.index', $attachment->government_service_id);
        }
        if (($notification->data['kind'] ?? null) === 'account_status' && ! $notification->request_id && ! $notification->document_id) {
            $notification->markAsRead();

            return redirect()->route('citizen.account.status');
        }
        $application = $notification->request_id ? $request->user()->serviceRequests()->findOrFail($notification->request_id) : null;
        $document = $notification->document_id ? $request->user()->documents()->findOrFail($notification->document_id) : null;
        if ($application) {
            Gate::authorize('track', $application);
            if ((in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($application))
                && $this->isVisitNotice($notification) && $this->paidForVisit($application)) {
                $notification->markAsRead();

                return redirect()->route('citizen.notifications.index', ['visit' => $notification->id]);
            }
            if ((in_array($application->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($application))
                && ($notification->data['kind'] ?? null) === 'renewal_invoice'
                && $application->charge?->status === 'due' && PostalCollections::citizenSimulationEnabled()) {
                $notification->markAsRead();

                return redirect()->route('citizen.demo-postal.show', ['invoice' => $application->charge->invoice_number]);
            }
            if (DocumentRenewal::applies($application)) {
                if ($this->isVisitNotice($notification) && $this->paidForVisit($application)) {
                    $notification->markAsRead();

                    return redirect()->route('citizen.notifications.index', ['visit' => $notification->id]);
                }
                if (($notification->data['kind'] ?? null) === 'renewal_invoice' && $application->charge?->status === 'due') {
                    $notification->markAsRead();

                    return redirect()->route('citizen.demo-postal.show', ['invoice' => $application->charge->invoice_number]);
                }
            }
            if ($application->service_code === 'identity-first-issue' && IdentityJourney::applies($application)) {
                if ($this->isVisitNotice($notification) && in_array($application->status, ['accepted', 'approved', 'processing', 'completed'], true)
                    && app(IdentityJourney::class)->paid($application)) {
                    $notification->markAsRead();

                    return redirect()->route('citizen.notifications.index', ['visit' => $notification->id]);
                }
                if (($notification->data['kind'] ?? null) === 'identity_first_issue_invoice' && $application->charge?->status === 'due'
                    && PostalCollections::citizenSimulationEnabled()) {
                    $notification->markAsRead();

                    return redirect()->route('citizen.demo-postal.show', ['invoice' => $application->charge->invoice_number]);
                }
                if ($application->status === 'requires_correction' && ! $document) {
                    $notification->markAsRead();

                    return redirect()->route('citizen.identity-card.show', $application->identityCardForm);
                }
            }
        }
        if ($document) {
            Gate::authorize('view', $document);
            abort_if($application && $document->citizen_service_request_id !== $application->id, 404);
            if (($notification->data['kind'] ?? null) === 'identity_first_issue_issued') {
                $notification->markAsRead();

                return redirect()->route('citizen.notifications.index', ['card' => $notification->id]);
            }
        }
        abort_unless($document || $application, 404);
        $notification->markAsRead();

        return $document ? redirect()->route('citizen.documents.show', $document->id) : redirect()->route('citizen.applications.show', $application->id);
    }
}
