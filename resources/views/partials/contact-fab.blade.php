@php use App\Models\Setting; @endphp
<details class="contact-fab" data-fab>
    <summary class="contact-fab-toggle" aria-label="{{ Setting::get('fab_label', 'Заказать звонок') }}">
        <span class="contact-fab-icon contact-fab-icon-open">@include('partials.icon', ['name' => 'chat', 'size' => 24, 'stroke' => 2])</span>
        <span class="contact-fab-icon contact-fab-icon-close">@include('partials.icon', ['name' => 'close', 'size' => 22, 'stroke' => 2])</span>
        <span class="contact-fab-label">{{ Setting::get('fab_label', 'Заказать звонок') }}</span>
    </summary>
    <div class="contact-fab-menu" id="callback-dialog">
        <p class="contact-fab-title">{{ Setting::get('fab_title', 'Оставьте заявку') }}</p>
        @include('partials.callback-form', ['compact' => true])
    </div>
</details>
