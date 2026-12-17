{{-- Structural contact form. Delivery remains inert until approved (G-02). --}}
@php
    $d = $section->data ?? [];
@endphp

<section class="section" id="{{ $section->key }}">
  <div class="container split split--wide-left">
    <div>
      @if (!empty($d['eyebrow']))
        <span class="eyebrow">{{ $d['eyebrow'] }}</span>
      @endif
      @if ($section->title)
        <h2>{{ $section->title }}</h2>
      @endif

      <div class="notice notice--prototype" style="margin-bottom:var(--sp-5);">
        <p class="mb-0">{{ $d['notice'] ?? 'Prototype form — does not send anything. You can type and validate locally; on submission nothing leaves your browser. No data is delivered, stored or logged.' }}</p>
      </div>

      <form class="form-card" method="post" action="{{ route('contact.store', [], false) }}" data-prototype-form novalidate>
        @csrf
        <div class="form-grid">
          <div class="form-row--2">
            <div class="field">
              <label for="f-name">Name <span class="req" aria-hidden="true">*</span></label>
              <input id="f-name" name="name" type="text" required autocomplete="name" aria-required="true" aria-describedby="e-name">
              <span class="error" id="e-name">Please enter your name.</span>
            </div>
            <div class="field">
              <label for="f-email">Email <span class="req" aria-hidden="true">*</span></label>
              <input id="f-email" name="email" type="email" required autocomplete="email" aria-required="true" aria-describedby="e-email" placeholder="you@example.com">
              <span class="error" id="e-email">Please enter a valid email address.</span>
              <span class="hint">Used only to reply — in production, never for marketing lists.</span>
            </div>
          </div>
          <div class="field">
            <label for="f-route">Enquiry route <span class="req" aria-hidden="true">*</span></label>
            <select id="f-route" name="route" required aria-required="true" aria-describedby="e-route">
              <option value="">Choose a route…</option>
              <option value="general">General enquiries</option>
              <option value="partnership">Partnerships</option>
              <option value="technical">Technical</option>
            </select>
            <span class="error" id="e-route">Please choose an enquiry route.</span>
          </div>
          <div class="field">
            <label for="f-message">Message <span class="req" aria-hidden="true">*</span></label>
            <textarea id="f-message" name="message" required aria-required="true" aria-describedby="e-message" placeholder="Tell us what you need…"></textarea>
            <span class="error" id="e-message">Please enter a message of at least 10 characters.</span>
          </div>
        </div>
        <p class="form-privacy">{{ $d['privacy_line'] ?? 'Privacy: this prototype collects nothing. A production form would link its privacy notice here — the privacy policy must exist before any real submission is possible.' }}</p>
        <button class="btn btn--primary" type="submit">Send message</button>
        <div class="form-status" data-form-status role="status" aria-live="polite" tabindex="-1"></div>
      </form>
    </div>

    <div>
      @if (!empty($d['aside_title']) || !empty($d['aside_body']))
        <div class="notice" style="margin-bottom:var(--sp-5);">
          @if (!empty($d['aside_title']))
            <p><strong>{{ $d['aside_title'] }}</strong></p>
          @endif
          <p @if (empty($d['aside_title'])) class="mb-0" @endif>{{ $d['aside_body'] ?? '' }}</p>
        </div>
      @endif
      @if (!empty($d['aside2_title']) || !empty($d['aside2_body']))
        <div class="notice notice--draft">
          @if (!empty($d['aside2_title']))
            <p><strong>{{ $d['aside2_title'] }}</strong></p>
          @endif
          <p @if (empty($d['aside2_title'])) class="mb-0" @endif>{{ $d['aside2_body'] ?? '' }}</p>
        </div>
      @endif
    </div>
  </div>
</section>
