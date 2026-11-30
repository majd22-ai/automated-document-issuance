<section class="identity-workflow" data-ops-fingerprint-fragment>
    <p class="workflow-warning">ابحث برقم الطلب أو مرجع الاستمارة.</p>
    @include('operations.messages')
    <form method="get" action="{{ route('identity-workflow.reception', [], false) }}" class="workflow-panel" data-fingerprint-search>
        <label for="fingerprint-reference">مرجع الطلب أو الاستمارة</label>
        <div class="workflow-actions">
            <input id="fingerprint-reference" name="reference" maxlength="100" value="{{ $reference }}" placeholder="APP-2026-XXXXX">
            <button class="btn btn-primary" type="submit">بحث</button>
        </div>
    </form>

    @if($form)
        <section class="workflow-panel">
            <h4>{{ data_get($form->data, 'applicant_name') ?? $form->citizen?->name }}</h4>
            <p><bdi>{{ $form->application?->reference ?? $form->reference }}</bdi> · {{ $form->statusLabel() }}</p>
            @if($simpleVisit)
                @if($form->application->issuedDocument)
                    <div class="workflow-issued-box" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 1.15rem; margin-block: 1rem; color: #0f172a;">
                        <div style="display: flex; align-items: center; gap: 0.65rem; margin-bottom: 0.75rem;">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0; color: #1e293b;">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            <div>
                                <h4 style="margin: 0; color: #0f172a; font-size: 1.05rem; font-weight: 700;">تم إصدار البطاقة الشخصية بنجاح</h4>
                                <p style="margin: 0.2rem 0 0; font-size: 0.85rem; color: #475569;">
                                    رقم الوثيقة المصدرة: 
                                    <strong style="font-family: monospace; direction: ltr; display: inline-block; font-size: 0.95rem; background: #fff; padding: 0.1rem 0.4rem; border-radius: 4px; border: 1px solid #cbd5e1; color: #0f172a;">{{ $form->application->issuedDocument->document_number }}</strong>
                                </p>
                            </div>
                        </div>
                        <div class="workflow-actions" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.85rem;">
                            <a class="btn btn-primary" href="{{ route('identity-workflow.simulated-card.show', $form) }}" target="_blank" rel="noopener" style="font-size: 0.88rem; padding: 0.5rem 0.85rem; display: inline-flex; align-items: center;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align: middle; margin-inline-end: 0.4rem;">
                                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                                    <line x1="7" y1="8" x2="11" y2="8"/>
                                    <line x1="7" y1="12" x2="17" y2="12"/>
                                    <line x1="7" y1="16" x2="13" y2="16"/>
                                </svg>
                                <span>عرض الوثيقة (البطاقة والنموذج)</span>
                            </a>
                            <a class="btn btn-outline" href="{{ route('identity-workflow.print', $form) }}" target="_blank" rel="noopener" style="font-size: 0.88rem; padding: 0.5rem 0.85rem; display: inline-flex; align-items: center;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align: middle; margin-inline-end: 0.4rem;">
                                    <path d="M6 9V2h12v7"/>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                                    <rect x="6" y="14" width="12" height="8"/>
                                </svg>
                                <span>طباعة الوثيقة</span>
                            </a>
                            @if(\Illuminate\Support\Facades\Route::has('employee.applications.document-preview'))
                                <a class="btn btn-outline" href="{{ route('employee.applications.document-preview', $form->application) }}" target="_blank" rel="noopener" style="font-size: 0.88rem; padding: 0.5rem 0.85rem; display: inline-flex; align-items: center;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align: middle; margin-inline-end: 0.4rem;">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <span>معاينة الوثيقة</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <form method="post" action="{{ route('identity-workflow.simulated-card.issue', $form, false) }}" data-fingerprint-action data-simple-identity-visit>
                        @csrf
                        <input type="hidden" name="version" value="{{ $form->version }}">
                        <input type="hidden" name="operation_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <fieldset class="identity-visit-checks">
                            <legend>تأكيد إجراءات الزيارة التجريبية</legend>
                            @foreach(['arrival' => 'تم حضور المواطن إلى المصلحة', 'blood' => 'تم إجراء فحص الدم والمطابقة', 'fingers' => 'تم تسجيل بصمة أصابع المواطن', 'face' => 'تم تسجيل بصمات وجه المواطن'] as $key => $label)
                                <label><input type="checkbox" name="visit[{{ $key }}]" value="1" required> {{ $label }}</label>
                            @endforeach
                        </fieldset>
                        <button type="submit" class="btn btn-primary">موافق</button>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                @endif
            @else
            @if($reasons)
                <ul class="workflow-warning" role="status">
                    @foreach($reasons as $reason)<li>{{ $reason }}</li>@endforeach
                </ul>
            @endif
            @if($form->arrived_at)
                <p>سُجّل الحضور في <bdi>{{ $form->arrived_at->format('Y-m-d H:i') }}</bdi> بمرجع <bdi>{{ $form->arrival_reference }}</bdi>.</p>
            @endif
            <div class="workflow-actions">
                @if($canRecord)
                    <button type="button" class="btn btn-outline" data-ops-load-device="{{ route('identity-workflow.device', $form, false) }}">الانتقال لجهاز البصمة</button>
                @endif
                @can('administer', $form)
                    <a class="btn btn-outline" href="{{ route('identity-workflow.administration.show', $form) }}" target="_blank" rel="noopener">إدارة الطلب</a>
                @endcan
            </div>

            @if(!$form->arrived_at && in_array($form->status, ['pending_fingerprint_attendance', 'fingerprint_failed'], true))
                <details>
                    <summary>تسجيل حضور المواطن</summary>
                    <form method="post" action="{{ route('identity-workflow.arrival', $form, false) }}" data-fingerprint-action>
                        @csrf
                        <input type="hidden" name="version" value="{{ $form->version }}">
                        <p><label><input type="checkbox" name="identity_checked" value="1" required> تحققت من هوية المواطن وتطابق بياناته مع الطلب</label></p>
                        <p><label><input type="checkbox" name="documents_checked" value="1" required> تحققت من اكتمال المستندات المطلوبة وصلاحيتها</label></p>
                        <label for="arrival-evidence">رقم وثيقة الإثبات أو وصل الحضور</label>
                        <input id="arrival-evidence" name="evidence_reference" maxlength="150" required>
                        <p><button class="btn btn-primary" type="submit" @disabled(count($reasons))>تأكيد تسجيل الحضور</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            @endif

            @if($form->attestation?->status === 'approved' && $form->attestation?->authority_type === 'neighborhood' && $form->attestation?->security_required && $form->attestation?->security_status !== 'recorded_manually')
                <details>
                    <summary>تسجيل الإجراء الأمني</summary>
                    @if($fingerprintReasons)
                        <ul class="workflow-warning">
                            @foreach($fingerprintReasons as $reason)<li>{{ $reason }}</li>@endforeach
                        </ul>
                    @endif
                    <form method="post" action="{{ route('identity-workflow.security', $form, false) }}" data-fingerprint-action>
                        @csrf
                        <input type="hidden" name="version" value="{{ $form->version }}">
                        <p><label><input type="checkbox" name="paper_checked" value="1" required> تحققت من الوثيقة الأمنية وصلاحيتها وتوقيعاتها</label></p>
                        <label for="security-evidence">رقم مرجع الوثيقة الأمنية</label>
                        <input id="security-evidence" name="evidence_reference" maxlength="150" required>
                        <p><button class="btn btn-primary" type="submit">حفظ الإجراء الأمني</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            @endif

            @if($form->status === 'returned_to_staff')
                <details>
                    <summary>إعادة الطلب إلى قائمة الانتظار</summary>
                    <form method="post" action="{{ route('identity-workflow.administration.requeue', $form, false) }}" data-fingerprint-action>
                        @csrf
                        <input type="hidden" name="version" value="{{ $form->version }}">
                        <label for="requeue-note">ملاحظات إعادة الإدراج</label>
                        <textarea id="requeue-note" name="note" maxlength="1500" required></textarea>
                        <p><button class="btn btn-primary" type="submit">إعادة الطلب</button></p>
                        <p data-fingerprint-action-status role="status"></p>
                    </form>
                </details>
            @endif
            @endif
        </section>
    @elseif($reference !== '')
        <p class="workflow-warning" role="status">لم يُعثر على طلب بهذا المرجع ضمن صلاحياتك.</p>
    @endif

    <section class="workflow-panel">
        <h4>الطلبات الحالية</h4>
        <div class="ops-table-wrap">
            <table class="table" aria-label="طلبات استقبال البصمة">
                <thead><tr><th scope="col">المرجع</th><th scope="col">مقدّم الطلب</th><th scope="col">الحالة</th><th scope="col">الإجراء</th></tr></thead>
                <tbody>
                    @forelse($forms as $item)
                        <tr>
                            <td><bdi>{{ $item->application?->reference ?? $item->reference }}</bdi></td>
                            <td>{{ data_get($item->data, 'applicant_name') ?? $item->citizen?->name }}</td>
                            <td>{{ $item->statusLabel() }}</td>
                            <td><a href="{{ route('identity-workflow.reception', ['reference' => $item->reference], false) }}" aria-label="عرض الطلب {{ $item->reference }}">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4">لا توجد طلبات حالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $forms->links() }}
    </section>
</section>
