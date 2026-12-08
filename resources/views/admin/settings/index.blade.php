@extends('admin.layout')

@section('content')
@php
$tabs = ['company' => 'Company', 'notifications' => 'Notifications', 'email' => 'Email / SMTP', 'seo' => 'SEO & booking'];
@endphp
<nav class="tabs">@foreach ($tabs as $k => $l)<a href="{!! url('admin/settings?tab=' . $k) !!}" class="{!! $tab === $k ? 'is-active' : '' !!}">{!! $l !!}</a>@endforeach</nav>

@if ($tab === 'company')
<form method="post" action="{!! url('admin/settings') !!}">
  @csrf<input type="hidden" name="tab" value="company">
  <div class="split">
    <div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Company details <span class="muted small">(shown on the website, in emails and on PDF confirmations)</span></h2>
        <div class="form-grid">
          {!! f_text('company_name', 'Company name', $v['company_name'], ['required' => true]) !!}
          {!! f_text('company_tagline', 'Tagline (German)', $v['company_tagline']) !!}
          {!! f_text('company_email', 'Contact email', $v['company_email'], ['type' => 'email']) !!}
          {!! f_text('company_phone', 'Phone number', $v['company_phone'], ['placeholder' => '+255 …']) !!}
          {!! f_text('whatsapp_number', 'WhatsApp number', $v['whatsapp_number'], ['placeholder' => '+255 …'], 'WhatsApp buttons appear once this is set') !!}
          {!! f_text('company_registration', 'Registration / licence line', $v['company_registration'], [], 'shown in the PDF footer') !!}
        </div>
        {!! f_textarea('company_address', 'Address', $v['company_address'], 3) !!}
        {!! f_textarea('company_description', 'Short company description (German, footer)', $v['company_description'], 3) !!}
        {!! f_textarea('company_license', 'Licences & memberships (internal reference)', $v['company_license'], 2) !!}
      </div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Social media & map</h2>
        <div class="form-grid">
          {!! f_text('social_facebook', 'Facebook URL', $v['social_facebook'], ['type' => 'url']) !!}
          {!! f_text('social_instagram', 'Instagram URL', $v['social_instagram'], ['type' => 'url']) !!}
          {!! f_text('social_tiktok', 'TikTok URL', $v['social_tiktok'], ['type' => 'url']) !!}
          {!! f_text('social_youtube', 'YouTube URL', $v['social_youtube'], ['type' => 'url']) !!}
          {!! f_text('social_tripadvisor', 'Tripadvisor URL', $v['social_tripadvisor'], ['type' => 'url']) !!}
        </div>
        {!! f_textarea('google_maps_embed', 'Google Maps embed', $v['google_maps_embed'], 2, 'Google Maps → Share → Embed a map → paste the code. Loaded only after the visitor clicks (GDPR).') !!}
      </div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Announcement line above the homepage header (optional)</h2>
        <div class="form-grid">
          <div class="full">{!! f_text('topbar_text', 'Text (German)', $v['topbar_text']) !!}</div>
          {!! f_text('topbar_link', 'Link', $v['topbar_link']) !!}
          {!! f_text('topbar_link_label', 'Link label', $v['topbar_link_label']) !!}
        </div>
      </div>
    </div>
    <aside>
      <div class="card">
        {!! f_image('company_logo', 'Logo', $v['company_logo'], 'PNG with transparent background works best') !!}
        {!! f_image('company_logo_light', 'Logo for dark backgrounds (footer)', $v['company_logo_light']) !!}
        {!! f_image('favicon', 'Favicon (square)', $v['favicon']) !!}
        <button class="btn btn-primary" style="width:100%">Save company settings</button>
      </div>
      @if ($missing)<div class="card setup"><strong>Still missing</strong><ul>@foreach ($missing as $l)<li>{{ $l }}</li>@endforeach</ul></div>@endif
    </aside>
  </div>
</form>

@elseif ($tab === 'notifications')
<form class="card" method="post" action="{!! url('admin/settings') !!}" style="max-width:760px">
  @csrf<input type="hidden" name="tab" value="notifications">
  <p class="muted">Enter one or more addresses (comma separated). Administrators can additionally opt in or out in their own profile.</p>
  {!! f_text('notify_booking_emails', 'New booking requests', $v['notify_booking_emails']) !!}
  {!! f_text('notify_quote_emails', 'New quote requests', $v['notify_quote_emails']) !!}
  {!! f_text('notify_contact_emails', 'New contact messages', $v['notify_contact_emails']) !!}
  {!! f_text('notify_system_emails', 'Important system notifications', $v['notify_system_emails']) !!}
  <div class="form-actions"><button class="btn btn-primary">Save notifications</button></div>
</form>

@elseif ($tab === 'email')
<div class="split">
  <form class="card" method="post" action="{!! url('admin/settings') !!}">
    @csrf<input type="hidden" name="tab" value="email">
    <h2 class="card-title" style="margin-bottom:14px">SMTP server</h2>
    <div class="form-grid">
      {!! f_text('smtp_host', 'SMTP host', $v['smtp_host'], ['placeholder' => 'smtp.hostinger.com']) !!}
      {!! f_text('smtp_port', 'Port', $v['smtp_port'] ?: '587', ['type' => 'number']) !!}
      {!! f_text('smtp_username', 'Username', $v['smtp_username'], ['autocomplete' => 'off']) !!}
      <div class="field"><label for="f_smtp_password">Password <span class="hint">{!! $hasSmtpPassword ? 'a password is stored (encrypted) – leave empty to keep it' : 'not set' !!}</span></label><input type="password" id="f_smtp_password" name="smtp_password" autocomplete="new-password" placeholder="{!! $hasSmtpPassword ? '••••••••' : '' !!}"></div>
      {!! f_select('smtp_encryption', 'Encryption', ['tls' => 'TLS / STARTTLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None (not recommended)'], $v['smtp_encryption'] ?: 'tls') !!}
      @if ($hasSmtpPassword)<div class="field"><label class="check"><input type="checkbox" name="smtp_password_clear" value="1"> Remove the stored password</label></div>@endif
      {!! f_text('mail_from_address', 'Sender email', $v['mail_from_address'], ['type' => 'email'], 'should belong to your domain') !!}
      {!! f_text('mail_from_name', 'Sender name', $v['mail_from_name']) !!}
    </div>
    <div class="form-actions"><button class="btn btn-primary">Save email settings</button></div>
  </form>
  <aside>
    <form class="card" method="post" action="{!! url('admin/settings/test-email') !!}">
      @csrf
      <h2 class="card-title" style="margin-bottom:10px">Send test email</h2>
      <p class="small muted">Save your settings first, then send a test.</p>
      {!! f_text('test_to', 'Send to', admin()['email'], ['type' => 'email']) !!}
      <button class="btn btn-light" style="width:100%">{!! icon('send', 'icon icon-sm') !!} Send test email</button>
    </form>
    <div class="card small"><strong>Hostinger example</strong><br>Host: smtp.hostinger.com · Port 465 (SSL) or 587 (TLS) · Username: the full mailbox address · Password: the mailbox password.<br><br>The password is encrypted in the database with your APP_KEY and never shown again.</div>
  </aside>
</div>

@else
<form class="card" method="post" action="{!! url('admin/settings') !!}" style="max-width:760px">
  @csrf<input type="hidden" name="tab" value="seo">
  {!! f_text('google_site_verification', 'Google Search Console verification code', $v['google_site_verification'], [], 'only the content="…" value of the HTML tag method') !!}
  {!! f_image('default_og_image', 'Default social sharing image (1200×630)', $v['default_og_image']) !!}
  {!! f_textarea('booking_terms_note', 'Note shown with booking requests (German)', $v['booking_terms_note'], 2) !!}
  <p class="small muted">Sitemap: <a href="{!! url('sitemap.xml') !!}" target="_blank">{{ url('sitemap.xml') }}</a> · Robots: <a href="{!! url('robots.txt') !!}" target="_blank">{{ url('robots.txt') }}</a></p>
  <div class="form-actions"><button class="btn btn-primary">Save</button></div>
</form>
@endif
@endsection
