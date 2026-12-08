{{-- "Angebot anfordern" popup, available on every public page. The CSRF token is fetched
     only when the popup opens, so ordinary page views set no cookies. --}}
<div class="modal" x-show="quote.open" x-cloak role="dialog" aria-modal="true" aria-labelledby="quote-title" x-transition.opacity>
  <div class="modal-backdrop" @click="quote.open = false"></div>
  <div class="modal-panel" x-show="quote.open" x-transition.scale.95>
    <button type="button" class="modal-close" @click="quote.open = false" aria-label="Schließen">{!! icon('close') !!}</button>
    <template x-if="!quote.done">
      <form @submit.prevent="submitQuote($el)" novalidate>
        <p class="eyebrow">Unverbindlich & kostenlos</p>
        <h2 id="quote-title" class="modal-title">Angebot anfordern</h2>
        <p class="modal-intro">Erzählen Sie uns von Ihrer Wunschreise – wir melden uns mit einem persönlichen Angebot.</p>
        <div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="form-grid">
          <label class="field"><span>Name *</span><input name="name" required maxlength="150" autocomplete="name" :class="{ 'is-invalid': quote.errors.name }"><small class="field-error" x-text="quote.errors.name"></small></label>
          <label class="field"><span>E-Mail *</span><input name="email" type="email" required autocomplete="email" :class="{ 'is-invalid': quote.errors.email }"><small class="field-error" x-text="quote.errors.email"></small></label>
          <label class="field"><span>Telefon</span><input name="phone" type="tel" autocomplete="tel" :class="{ 'is-invalid': quote.errors.phone }"><small class="field-error" x-text="quote.errors.phone"></small></label>
          <label class="field"><span>Gewünschte Tour / Reiseziel *</span><input name="tour_interest" required maxlength="200" x-model="quote.interest" :class="{ 'is-invalid': quote.errors.tour_interest }"><small class="field-error" x-text="quote.errors.tour_interest"></small></label>
          <label class="field"><span>Reisedatum</span><input name="travel_date" type="date" :min="today" :class="{ 'is-invalid': quote.errors.travel_date }"><small class="field-error" x-text="quote.errors.travel_date"></small></label>
          <label class="field"><span>Personen *</span><input name="people" type="number" min="1" max="60" value="2" required :class="{ 'is-invalid': quote.errors.people }"><small class="field-error" x-text="quote.errors.people"></small></label>
          <label class="field field-full"><span>Weitere Informationen</span><textarea name="message" rows="3" maxlength="5000" placeholder="z. B. Unterkunft, Wünsche, Kinder, Budget …"></textarea></label>
          <label class="check field-full"><input type="checkbox" name="consent" value="1" required> <span>Ich stimme zu, dass meine Angaben zur Bearbeitung der Anfrage verwendet werden (<a href="{!! url('datenschutz') !!}" target="_blank">Datenschutz</a>). *</span></label>
          <small class="field-error field-full" x-text="quote.errors.consent"></small>
        </div>
        <p class="form-message is-error" x-show="quote.message" x-text="quote.message"></p>
        <button class="btn btn-primary btn-block" type="submit" :disabled="quote.sending"><span x-show="!quote.sending">Anfrage senden</span><span x-show="quote.sending">Wird gesendet …</span></button>
      </form>
    </template>
    <template x-if="quote.done">
      <div class="modal-done">
        <span class="done-icon">{!! icon('check') !!}</span>
        <h2 class="modal-title">Vielen Dank!</h2>
        <p x-text="quote.message"></p>
        <button type="button" class="btn btn-outline" @click="quote.open = false">Schließen</button>
      </div>
    </template>
  </div>
</div>
