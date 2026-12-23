@php
    use App\Models\Setting;
    $prefixId = $compact ? 'cb' : 'contact';
@endphp
@if(!$compact && session('lead_sent'))
    <p class="review-thanks" role="status">{{ Setting::get('lead_thanks') ?: 'Спасибо! Свяжемся с вами в ближайшее время.' }}</p>
@else
    <form method="post" action="{{ route('lead.store') }}" class="field-group"
          @if($compact) data-callback-form data-thanks="{{ Setting::get('lead_thanks') }}" @endif>
        @csrf
        <input type="hidden" name="type" value="callback">
        <div>
            <label class="field-label" for="{{ $prefixId }}-phone">{{ Setting::get('callback_label') ?: 'Ваш телефон' }}</label>
            <input class="field" id="{{ $prefixId }}-phone" type="tel" name="phone" required
                   value="{{ old('type') === 'callback' ? old('phone') : '' }}" placeholder="+7 (___) ___-__-__"
                   autocomplete="tel" inputmode="tel" data-phone-mask aria-describedby="{{ $prefixId }}-error">
            <p class="field-error" id="{{ $prefixId }}-error" data-field-error aria-live="polite">@if(old('type') === 'callback')@error('phone'){{ $message }}@enderror @endif</p>
        </div>
        @unless($compact)
            <div>
                <label class="field-label" for="contact-message">{{ Setting::get('callback_message_label') ?: 'Ваш вопрос (необязательно)' }}</label>
                <textarea class="field" name="message" rows="3" maxlength="2000" id="contact-message">{{ old('message') }}</textarea>
                @error('message')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        @endunless
        <div class="hp" aria-hidden="true"><label>Сайт <input name="website" tabindex="-1" autocomplete="off"></label></div>
        @include('partials.pd-consent', ['id' => $prefixId.'-consent'])
        <button class="btn btn-primary" type="submit" data-submit data-busy-text="Отправляем…">{{ Setting::get('fab_label') ?: 'Заказать звонок' }}</button>
        @if($compact)<p class="field-error" data-callback-msg role="alert"></p>@endif
    </form>
@endif
