<?php

namespace Database\Seeders;

use App\Services\MockCivilRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MockCivilDemoServiceSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        DB::transaction(function () {
            $people = DB::table('mock_civil_persons')->orderBy('id')->lockForUpdate()->get();
            $available = $people->whereNull('demo_service_code')->keyBy('id');
            $counts = $people->whereNotNull('demo_service_code')->countBy('demo_service_code');
            $codes = array_keys(MockCivilRegistry::SERVICE_FILTERS);
            $cards = DB::table('mock_identity_cards')->pluck('status', 'person_id');
            $documents = DB::table('mock_civil_documents')->get()->groupBy('person_id');
            $adultCutoff = today()->subYears(18)->toDateString();

            // Allocate the more constrained groups first, leaving general groups for last.
            $order = ['identity-renewal', 'identity-lost', 'passport-renewal', 'license-renewal',
                'identity-first-issue', 'license-first-issue', 'passport-first-issue', 'birth-certificate-first-issue'];
            foreach ($order as $code) {
                $extra = array_search($code, $codes, true) < $people->count() % count($codes);
                $target = intdiv($people->count(), count($codes)) + (int) $extra;
                $candidates = $available->sortByDesc(function ($person) use ($code, $cards, $documents, $adultCutoff) {
                    $card = $cards->get($person->id);
                    $adult = $person->birth_date <= $adultCutoff;
                    $held = $documents->get($person->id, collect());
                    $passport = $held->first(fn ($doc) => in_array($doc->document_type, ['passport', 'جواز سفر'], true));
                    $license = $held->first(fn ($doc) => in_array($doc->document_type, ['driving_license', 'رخصة قيادة'], true));

                    return match ($code) {
                        'identity-first-issue' => ($card === null ? 4 : 0) + (int) $adult,
                        'identity-renewal' => $card === 'expired' ? 5 : ($card === 'active' ? 3 : (int) $adult),
                        'identity-lost' => $card === 'lost' ? 5 : ($card === 'active' ? 3 : (int) $adult),
                        'passport-first-issue' => ($passport === null ? 4 : 0) + (int) $adult,
                        'passport-renewal' => $passport?->status === 'expired' ? 5 : ($passport ? 3 : (int) $adult),
                        'license-first-issue' => ($adult ? 4 : 0) + (int) ($license === null),
                        'license-renewal' => $license?->status === 'expired' ? 6 : ($license ? 5 : ($adult && $card ? 3 : (int) $adult)),
                        default => $adult ? 0 : 1,
                    };
                })->take(max(0, $target - $counts->get($code, 0)));
                $ids = $candidates->keys()->all();
                DB::table('mock_civil_persons')->whereIn('id', $ids)->update(['demo_service_code' => $code]);
                foreach ($ids as $id) {
                    $available->forget($id);
                }
            }
        });
    }
}
