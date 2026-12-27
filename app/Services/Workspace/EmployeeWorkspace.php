<?php

namespace App\Services\Workspace;

use App\Models\NeighborhoodOfficial;
use App\Models\PassportOfficeEmployee;
use App\Models\User;
use App\Services\LostCardWorkflow;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Support\Str;

/** Uses only existing administrator-issued grants. Never grants a permission. */
class EmployeeWorkspace
{
    public const OPERATIONAL = ['can_review', 'can_approve', 'can_assign', 'can_issue', 'can_deliver', 'can_verify', 'can_manage_finance', 'can_manage_medical', 'can_manage_tests'];

    public function serviceIds(User $user, array $abilities = self::OPERATIONAL): array
    {
        if (! $user->is_active || $user->role !== 'employee') {
            return [];
        }
        $abilities = array_values(array_intersect($abilities, [...self::OPERATIONAL, 'can_activate']));
        if ($abilities === []) {
            return [];
        }

        return $user->reviewPermissions()->where(function ($query) use ($abilities) {
            foreach ($abilities as $ability) {
                if (in_array($ability, [...self::OPERATIONAL, 'can_activate'], true)) {
                    $query->orWhere($ability, true);
                }
            }
        })->pluck('government_service_id')->map(fn ($id) => (int) $id)->all();
    }

    public function modules(User $user): array
    {
        if (! $user->is_active || $user->role !== 'employee') {
            return [];
        }
        $grants = $user->reviewPermissions()->get();
        $has = fn (array $abilities) => $grants->contains(fn ($grant) => collect($abilities)->contains(fn ($ability) => (bool) $grant->{$ability}));
        $items = [['key' => 'dashboard', 'label' => 'ملخص عملي', 'route' => 'employee.dashboard', 'pattern' => 'employee.dashboard', 'description' => 'المهام المتاحة ونطاق خدماتك.']];
        $add = function ($key, $label, $route, $pattern, $description) use (&$items) {
            $items[] = compact('key', 'label', 'route', 'pattern', 'description');
        };
        if (NeighborhoodOfficial::authorized($user)) {
            $add('residence', 'شهادات السكن', 'employee.neighborhood-attestations.index', 'employee.neighborhood-attestations.*', 'طلبات المواطنين الموجهة إليك في حيك فقط.');
        }
        if ($user->can('manageCitizenActivation', User::class)) {
            $add('activation', 'تفعيل الحسابات', 'employee.accounts.index', 'employee.accounts.*', 'مراجعة الهوية والصور واتخاذ قرار التفعيل.');
        }
        if (MockCivilSystems::enabled() && PassportOfficeEmployee::where('user_id', $user->id)
            ->where('is_active', true)->where(fn ($query) => $query->where('can_review', true)->orWhere('can_approve', true)
            ->orWhere('can_issue', true)->orWhere('can_deliver', true)->orWhere('can_view_reports', true))->exists()) {
            $add('passport', 'طلبات الجوازات', 'employee.passport.index', 'employee.passport.*', 'طلبات إصدار الجوازات في مكاتبك المفوضة.');
        }
        if ($has(['can_review', 'can_approve', 'can_assign'])) {
            $add('review', 'مراجعة الطلبات', 'employee.applications.index', 'employee.applications.*', 'المراجعة والقرار وفق تفويضك لكل خدمة.');
        }
        if ($has(['can_review', 'can_approve', 'can_assign', 'can_issue', 'can_deliver'])) {
            $add('tracking', 'متابعة المعاملات', 'employee.tracking.index', 'employee.tracking.*', 'حالات الطلبات ضمن الخدمات المخولة لك.');
        }
        if ($has(self::OPERATIONAL)) {
            $add('citizens', 'ملفات المواطنين', 'employee.citizens.index', 'employee.citizens.*', 'البيانات المرتبطة بخدماتك المسموحة فقط.');
        }
        if ($has(['can_review', 'can_manage_finance', 'can_manage_medical', 'can_manage_tests'])) {
            $add('attachments', 'مراجعة المرفقات', 'employee.attachments.index', 'employee.attachments.*', 'الصور والمستندات الخاصة بخدمات المراجعة.');
            $add('appointments', 'المواعيد', 'employee.appointments.index', 'employee.appointments.*', 'الحجوزات والحضور ضمن خدماتك.');
            $add('slots', 'فترات الحجز', 'employee.appointment-slots.index', 'employee.appointment-slots.*', 'إتاحة الفترات والسعة لخدماتك.');
            $add('payments', 'الرسوم والمدفوعات', 'employee.payments.index', 'employee.payments.*', 'الرسوم والإيصالات المتعلقة بخدماتك.');
        }
        if ($has(['can_verify'])) {
            $add('verification', 'التحقق الإلكتروني', 'employee.verifications.index', 'employee.verifications.*', 'التحقق من الطلبات المخولة لك.');
        }
        if ($has(['can_issue'])) {
            $add('issuance', 'إصدار الوثائق', 'employee.issuance.index', 'employee.issuance.*', 'فحص جاهزية الطلبات وإصدار وثائقها الداخلية.');
        }
        if ($has(['can_deliver'])) {
            $add('delivery', 'تسليم الوثائق', 'employee.deliveries.index', 'employee.deliveries.*', 'تسجيل التسليم ومتابعة الاستلام.');
        }
        if ($user->report_scope === 'department') {
            $add('reports', 'تقارير القسم', 'employee.reports.index', 'employee.reports.*', 'المؤشرات ضمن نطاق القسم المفوض.');
        }

        return $items;
    }

    /**
     * Groups the employee's authorized modules into 6 unified operational sections
     * without removing any route, function, or permission check.
     *
     * @param  array<int, array<string, string>>  $visibleModules
     * @param  array<string, int>  $counts
     * @return array<int, array<string, mixed>>
     */
    public function operationalSections(User $user, array $visibleModules, array $counts = []): array
    {
        $byKey = collect($visibleModules)
            ->filter(fn ($item) => ($item['key'] ?? '') !== 'dashboard')
            ->keyBy('key');

        if ($byKey->isEmpty()) {
            return [];
        }

        $pick = static function (array $keys) use ($byKey): array {
            $items = [];
            foreach ($keys as $key => $override) {
                $moduleKey = is_int($key) ? $override : $key;
                if (! $byKey->has($moduleKey)) {
                    continue;
                }
                $base = $byKey->get($moduleKey);
                if (is_array($override)) {
                    $base = array_merge($base, $override);
                }
                $items[] = $base;
            }

            return $items;
        };

        $definitions = [
            [
                'key' => 'requests',
                'title' => 'مراجعة الطلبات والقرارات',
                'icon' => 'clipboard-list',
                'description' => 'مراجعة الطلبات الواردة، اتخاذ قرار الموافقة أو الرفض أو الاستكمال، وتفعيل الحسابات.',
                'count' => $counts['requests'] ?? null,
                'count_label' => 'طلب نشط',
                'items' => $pick([
                    'review' => ['label' => 'مراجعة الطلبات واتخاذ القرار', 'description' => 'فحص الطلبات الواردة والموافقة عليها أو رفضها أو إعادتها للاستكمال.'],
                    'activation' => ['label' => 'تفعيل حسابات المواطنين', 'description' => 'مراجعة طلبات تفعيل الحسابات واعتمادها بشريًا.'],
                    'passport' => ['label' => 'مراجعة طلبات الجوازات', 'description' => 'اتخاذ قرارات طلبات الجوازات في مكاتبك المفوضة.'],
                    'residence' => ['label' => 'اعتماد شهادات السكن', 'description' => 'مراجعة واعتماد شهادات السكن الموجهة إليك.'],
                    'appointments' => ['label' => 'تأكيد حضور المواعيد', 'description' => 'تأكيد حضور المواطنين ومواعيدهم في المركز.'],
                    'citizens' => ['label' => 'ملفات المواطنين', 'description' => 'استعراض بيانات المواطنين المرتبطة بقرارات المراجعة.'],
                ]),
            ],
            [
                'key' => 'audit',
                'title' => 'تدقيق المرفقات والصور',
                'icon' => 'shield',
                'description' => 'فحص المرفقات والصور الشخصية واعتمادها أو طلب استبدالها.',
                'count' => $counts['audit'] ?? null,
                'count_label' => 'مرفق للمراجعة',
                'items' => $pick([
                    'attachments' => ['label' => 'مراجعة المرفقات والصور', 'description' => 'اعتماد أو رفض الصور والمستندات المرفقة من المواطنين.'],
                ]),
            ],
            [
                'key' => 'issuance',
                'title' => 'إصدار الوثائق',
                'icon' => 'file',
                'description' => 'تأكيد جاهزية الطلبات المعتمدة وإصدار الوثائق الرسمية.',
                'count' => $counts['issuance'] ?? null,
                'count_label' => 'جاهز للإصدار',
                'items' => $pick([
                    'issuance' => ['label' => 'تأكيد إصدار الوثائق', 'description' => 'فحص الجاهزية النهائية واعتماد إصدار الوثيقة.'],
                ]),
            ],
            [
                'key' => 'delivery',
                'title' => 'تسليم الوثائق',
                'icon' => 'briefcase',
                'description' => 'تسليم الوثائق الجاهزة للمستفيدين وتوثيق الاستلام الفعلي.',
                'count' => $counts['delivery'] ?? null,
                'count_label' => 'جاهز للتسليم',
                'items' => $pick([
                    'delivery' => ['label' => 'تسليم الوثائق وتوثيق الاستلام', 'description' => 'تسليم الوثيقة للمستفيد وتأكيد الاستلام.'],
                ]),
            ],
        ];

        return array_values(array_filter($definitions, fn (array $section) => $section['items'] !== []));
    }

    public function allowsRoute(User $user, string $route): bool
    {
        if (str_starts_with($route, 'employee.lost-cards.')) {
            return app(LostCardWorkflow::class)->canOperate($user);
        }
        if (str_starts_with($route, 'employee.demo-civil-registry.')) {
            return $user->canAccessDemoCivilRegistry();
        }
        if (in_array($route, ['employee.dashboard', 'employee.notifications.index', 'employee.notifications.open', 'employee.notifications.read', 'employee.notifications.read-all'], true)) {
            return $user->is_active;
        }
        // Detail routes nested beneath applications belong to their actual capability.
        $key = match (true) {
            str_starts_with($route, 'employee.identity-card.') => 'review',
            str_starts_with($route, 'employee.birth-certificates.') => 'review',
            str_starts_with($route, 'employee.verifications.') => 'verification',
            str_starts_with($route, 'employee.documents.') => null,
            in_array($route, ['employee.applications.operations', 'employee.applications.appointments.store', 'employee.applications.examinations.store', 'employee.applications.driving-tests.store', 'employee.applications.charges.store', 'employee.applications.payments.store'], true) => 'payments',
            default => null,
        };
        $items = $this->modules($user);
        if (str_starts_with($route, 'employee.documents.')) {
            return collect($items)->contains(fn ($item) => in_array($item['key'], ['issuance', 'delivery'], true));
        }
        if ($key) {
            return collect($items)->contains('key', $key);
        }

        return collect($items)->contains(fn ($item) => Str::is($item['pattern'], $route));
    }
}
