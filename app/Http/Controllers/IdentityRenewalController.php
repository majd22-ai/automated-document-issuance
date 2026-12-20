<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveIdentityCardForm;
use App\Models\IdentityCardForm;
use App\Models\User;
use App\Services\Attachments\ManageAttachments;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\IdentityCardForms;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\DocumentDataPreparer;
use App\Services\Pdf\Templates\IdentityCardPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class IdentityRenewalController extends Controller
{
    public function start(Request $request, IdentityRenewals $renewals)
    {
        return redirect()->route('citizen.identity-renewal.show', $renewals->create($request->user()));
    }

    private function owner(Request $request, IdentityCardForm $form): void
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'citizen' && $form->user_id === $request->user()->id && ($form->isRenewal() || $form->isLostReplacement()), 403);
    }

    public function show(Request $request, IdentityCardForm $form, IdentityRenewals $renewals, IdentityCardForms $forms)
    {
        $this->owner($request, $form);
        if ($form->isLostReplacement() && $form->lostCardCase) {
            return redirect()->route('citizen.lost-cards.form', $form->lostCardCase);
        }
        $previous = $renewals->previous($form);
        $copy = $renewals->cardCopy($form);
        $back = $renewals->cardCopy($form, back: true);
        $requiresBack = $renewals->requiresCardBack($form);
        $reviewToken = (string) Str::uuid();
        $request->session()->put('identity_card_reviews.'.$reviewToken, ['fingerprint' => $forms->reviewFingerprint($request->user(), $form), 'expires_at' => now()->addMinutes(30)->timestamp]);

        return response()->view('citizen.identity-card.renewal', compact('form', 'previous', 'copy', 'back', 'requiresBack', 'reviewToken'))->header('Cache-Control', 'no-store, private');
    }

    public function pickupForm(
        Request $request,
        IdentityCardForm $form,
        IdentityJourney $journey,
        DocumentDataPreparer $preparer,
        PdfRenderer $renderer,
        IdentityCardPdf $template
    ) {
        $this->owner($request, $form);
        abort_unless(! $request->query->has('signature') || $request->hasValidSignature(), 403);
        $application = $form->application;
        abort_unless($application && IdentityJourney::applies($application)
            && in_array($application->status, ['accepted', 'approved', 'processing', 'completed'], true)
            && $journey->paid($application), 404);
        Gate::authorize('track', $application);
        $visit = $application->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->where('user_id', $application->user_id)->where('government_service_id', $application->government_service_id)
            ->with('slot')->latest('id')->first()?->slot;
        abort_unless($visit && $visit->government_service_id === $application->government_service_id, 404);

        $data = $preparer->prepareIdentityPreviewFromRequest($application);
        $data['qr_code'] = null;
        $html = view($template->view(), $data)->render();
        $bytes = $renderer->render($html, $template);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="renewal-pickup-'.$application->reference.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function save(Request $request, IdentityCardForm $form, IdentityRenewals $renewals, IdentityCardForms $forms, ManageAttachments $attachments)
    {
        $this->owner($request, $form);
        if ($form->isLostReplacement()) {
            abort(409, 'استخدم مسار بدل فاقد المخصص.');
        }
        $input = $request->validate([
            'version' => ['required', 'integer'],
            'action' => ['required', 'in:lookup,save'],
            'national_id' => ['required_if:action,lookup', 'nullable', 'string', 'max:30'],
            'data' => ['missing'],
            'previous_document_id' => ['missing'],
            'photo' => ['nullable', 'image', 'max:'.config('identity_card.photo.max_kb'), 'dimensions:min_width=600,min_height=600'],
            'previous_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'previous_card_back' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], SaveIdentityCardForm::validationMessages());

        DB::transaction(function () use ($request, $form, $input, $renewals, $forms, $attachments) {
            $citizen = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $form = IdentityCardForm::whereKey($form->id)->lockForUpdate()->firstOrFail();
            $this->owner($request, $form);
            abort_unless((int) $input['version'] === $form->version && (! $form->submitted_at || $form->correctionIsOpen()), 409);

            if ($input['action'] === 'lookup') {
                abort_if($form->submitted_at, 409);
                $renewals->lookup($form, $citizen, $input['national_id']);

                return;
            }

            $renewals->assertPrevious($form);
            if ($form->current_step < 4) {
                $form->forceFill(['current_step' => 4])->save();
            }
            if ($request->hasFile('previous_card')) {
                $attachments->store($citizen, $form->service, $form->application, 'renewal_previous_card', $request->file('previous_card'));
            }
            if ($request->hasFile('previous_card_back')) {
                $attachments->store($citizen, $form->service, $form->application, 'renewal_previous_card_back', $request->file('previous_card_back'));
            }
            if (! $form->submitted_at) {
                $form->forceFill(['data' => array_replace($form->data ?? [], ['renewal_card_sides' => true])])->save();
            }
            $form = $forms->save($citizen, $form, ['version' => $form->version, 'step' => 4, 'action' => 'save'], $request->file('photo'));
            $form->forceFill(['current_step' => 7])->save();
        });

        return redirect()->route('citizen.identity-renewal.show', $form)->with('status',
            $input['action'] === 'lookup' ? 'تم التحقق من الرقم الوطني. أرفق مستندات التجديد.'
                : 'حُفظت المرفقات. راجعها ثم أكد تقديم طلب التجديد.');
    }
}
