<div class="header-tools">
    <div class="lang-switch" role="group" aria-label="{{ __('app.lang.switch') }}">
        <a href="{{ route('locale.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'is-active' : '' }}">{{ __('app.lang.en') }}</a>
        <a href="{{ route('locale.switch', 'bn') }}" class="{{ app()->getLocale() === 'bn' ? 'is-active' : '' }}">{{ __('app.lang.bn') }}</a>
    </div>
    <button type="button"
            class="theme-toggle"
            data-theme-toggle
            data-light-label="{{ __('app.theme.light') }}"
            data-dark-label="{{ __('app.theme.dark') }}"
            title="{{ __('app.theme.toggle') }}">
        🌙 {{ __('app.theme.dark') }}
    </button>
</div>
