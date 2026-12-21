@props(['title' => 'الأقسام العملية', 'sections' => []])
<section class="card ops-card emp-hub" aria-labelledby="emp-hub-heading">
  <div class="emp-hub__head">
    <div>
      <h2 id="emp-hub-heading">{{ $title }}</h2>
      <p class="ops-help">المهام التي تتطلب قرارًا وإجراءً مباشرًا من الموظف فقط (بينما يتولى النظام المهام المؤتمتة آليًا).</p>
    </div>
    <span class="emp-hub__badge">{{ count($sections) }} أقسام للموظف</span>
  </div>

  <div class="emp-hub__grid">
    @foreach($sections as $section)
      <details class="emp-hub-card" data-emp-section="{{ $section['key'] }}">
        <summary class="emp-hub-card__summary">
          <div class="emp-hub-card__top">
            <span class="emp-hub-card__icon" aria-hidden="true">
              <x-icon :name="$section['icon'] ?? 'clipboard-list'" />
            </span>
            <div class="emp-hub-card__meta">
              @if(isset($section['count']) && $section['count'] !== null)
                <span class="emp-hub-card__stat">{{ $section['count'] }} {{ $section['count_label'] ?? '' }}</span>
              @endif
              <span class="emp-hub-card__chevron" aria-hidden="true"><x-icon name="chevron-down" /></span>
            </div>
          </div>
          <div class="emp-hub-card__copy">
            <strong>{{ $section['title'] }}</strong>
            <p>{{ $section['description'] }}</p>
          </div>
          <span class="emp-hub-card__footer">
            <span>{{ count($section['items']) }} {{ count($section['items']) === 1 ? 'مهمة متاحة' : 'مهام فرعية متاحة' }}</span>
            <span class="emp-hub-card__hint">عرض المهام</span>
          </span>
        </summary>

        <div class="emp-hub-card__body">
          <ul class="emp-hub-sublist">
            @foreach($section['items'] as $item)
              <li>
                <a class="emp-hub-sublink" href="{{ route($item['route']) }}">
                  <span class="emp-hub-sublink__text">
                    <strong>{{ $item['label'] }}</strong>
                    @if(!empty($item['description']))
                      <small>{{ $item['description'] }}</small>
                    @endif
                  </span>
                  <span class="emp-hub-sublink__arrow" aria-hidden="true"><x-icon name="arrow-left" /></span>
                </a>
              </li>
            @endforeach
          </ul>
        </div>
      </details>
    @endforeach
  </div>
</section>
