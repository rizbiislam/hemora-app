<button type="button" class="voice-fab" data-voice-fab aria-label="{{ __('app.voice.title') }}">
    <span aria-hidden="true">🎙</span> {{ __('app.voice.mic_btn') }}
</button>

<section class="voice-panel is-hidden" data-voice-panel role="dialog" aria-label="{{ __('app.voice.title') }}">
    <div class="voice-panel-head">
        <div>
            <p class="eyebrow" style="margin-bottom:2px;">{{ __('app.voice.title') }}</p>
            <small class="muted">{{ __('app.voice.subtitle') }}</small>
        </div>
        <button type="button" class="button button-quiet button-small" data-voice-close>✕</button>
    </div>
    <div class="voice-status" data-voice-status>{{ __('app.voice.help') }}</div>
    <button type="button" class="button button-primary button-small button-wide" data-voice-mic data-listening-label="{{ __('app.voice.listening') }}">
        🎙 {{ __('app.voice.listen') }}
    </button>
    <form class="voice-input-row" data-voice-form>
        <input type="text" data-voice-input placeholder="{{ __('app.voice.placeholder') }}" aria-label="Voice command text">
        <button type="submit" class="button button-secondary button-small">{{ __('app.voice.send') }}</button>
    </form>
</section>
