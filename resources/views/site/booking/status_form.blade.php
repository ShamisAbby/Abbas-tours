@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => 'Buchungsstatus prüfen', 'eyebrow' => 'Ihre Buchung', 'intro' => 'Geben Sie Ihre Buchungsnummer und die E-Mail-Adresse ein, mit der Sie gebucht haben.'])
<section class="section section-tight">
  <div class="container narrow">
    <form class="card form-card" method="post" action="{!! url('buchung/status') !!}">
      @csrf
      <label class="field"><span>Buchungsnummer</span><input name="reference" required placeholder="BK-…" value="{{ old('reference') }}" autocomplete="off" style="text-transform:uppercase"><small class="field-error">{{ error_for('reference') }}</small></label>
      <label class="field"><span>E-Mail-Adresse</span><input type="email" name="email" required value="{{ old('email') }}" autocomplete="email"><small class="field-error">{{ error_for('email') }}</small></label>
      <button class="btn btn-primary btn-block">Status anzeigen</button>
    </form>
  </div>
</section>
@endsection
