<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Nouvelle demande de démo</title>
<style>
  body { margin: 0; padding: 0; background: #f1f5f9; font-family: 'Inter', system-ui, -apple-system, sans-serif; }
  .wrapper { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.08); }
  .header { background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #1d4ed8 100%); padding: 40px 40px 36px; text-align: center; }
  .header h1 { color: #fff; font-size: 22px; font-weight: 800; margin: 0 0 8px; }
  .header p { color: rgba(255,255,255,0.6); font-size: 14px; margin: 0; }
  .badge { display: inline-block; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); color: #fff; font-size: 12px; font-weight: 600; padding: 4px 14px; border-radius: 999px; margin-bottom: 16px; }
  .body { padding: 36px 40px; }
  .alert { background: #eff6ff; border-left: 4px solid #3b82f6; border-radius: 8px; padding: 14px 18px; margin-bottom: 28px; }
  .alert p { margin: 0; font-size: 14px; color: #1e40af; font-weight: 500; }
  .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; margin: 0 0 12px; }
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 24px; }
  .info-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; }
  .info-card .label { font-size: 11px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 4px; }
  .info-card .value { font-size: 15px; color: #0f172a; font-weight: 600; word-break: break-word; }
  .message-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px 18px; margin-bottom: 28px; }
  .message-box p { margin: 0; font-size: 14px; color: #475569; line-height: 1.7; white-space: pre-wrap; }
  .cta { text-align: center; margin: 28px 0; }
  .cta a { display: inline-block; background: linear-gradient(135deg, #3b82f6, #06b6d4); color: #fff; font-size: 14px; font-weight: 700; padding: 14px 32px; border-radius: 12px; text-decoration: none; }
  .divider { border: none; border-top: 1px solid #e2e8f0; margin: 28px 0; }
  .footer { background: #f8fafc; padding: 24px 40px; text-align: center; border-top: 1px solid #e2e8f0; }
  .footer p { margin: 0; font-size: 12px; color: #94a3b8; line-height: 1.6; }
  @media (max-width: 480px) {
    .body, .header, .footer { padding-left: 24px; padding-right: 24px; }
    .info-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
<div class="wrapper">

  <div class="header">
    <div style="display:inline-flex;align-items:center;gap:10px;margin-bottom:20px;">
      <div style="width:40px;height:40px;background:linear-gradient(135deg,#3b82f6,#06b6d4);border-radius:10px;display:inline-flex;align-items:center;justify-content:center;">
        <svg width="20" height="20" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24">
          <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
        </svg>
      </div>
      <span style="color:#fff;font-size:20px;font-weight:800;">{{ config('site.name') }}</span>
    </div>
    <div class="badge">🚀 Nouvelle demande de démo</div>
    <h1>Quelqu'un veut découvrir {{ config('site.name') }} !</h1>
    <p>Reçue le {{ now()->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm') }}</p>
  </div>

  <div class="body">

    <div class="alert">
      <p>⚡ Contactez <strong>{{ $demoRequest->name }}</strong> dans les 24h pour planifier la démo.</p>
    </div>

    <p class="section-title">Informations du contact</p>
    <div class="info-grid">
      <div class="info-card">
        <div class="label">Nom complet</div>
        <div class="value">{{ $demoRequest->name }}</div>
      </div>
      <div class="info-card">
        <div class="label">Entreprise</div>
        <div class="value">{{ $demoRequest->company }}</div>
      </div>
      <div class="info-card">
        <div class="label">Email</div>
        <div class="value" style="font-size:13px;">{{ $demoRequest->email }}</div>
      </div>
      <div class="info-card">
        <div class="label">Téléphone</div>
        <div class="value">{{ $demoRequest->phone ?: '—' }}</div>
      </div>
    </div>

    @if($demoRequest->product)
    <p class="section-title">Produit concerné</p>
    <div class="info-card" style="margin-bottom:24px;">
      <div class="label">Produit / solution</div>
      <div class="value">{{ $demoRequest->productLabel() }}</div>
    </div>
    @endif

    @if($demoRequest->message)
    <p class="section-title">Message du prospect</p>
    <div class="message-box">
      <p>{{ $demoRequest->message }}</p>
    </div>
    @endif

    <div class="cta">
      <a href="mailto:{{ $demoRequest->email }}?subject={{ rawurlencode('Votre demande de démo '.config('site.name')) }}">
        Répondre à {{ $demoRequest->name }}
      </a>
    </div>

    <hr class="divider">
    <p style="font-size:13px;color:#64748b;margin:0;text-align:center;">
      Demande enregistrée avec l'ID <strong>#{{ $demoRequest->id }}</strong> dans votre base de données.
    </p>

  </div>

  <div class="footer">
    <p><strong>{{ config('site.name') }}</strong> — Logiciels métier, vote électronique et IA — depuis {{ config('site.since') }}<br>
    Notification automatique — Ne pas répondre directement à cet email.</p>
  </div>

</div>
</body>
</html>
