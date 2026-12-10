@extends('legal.layout')

@section('title', 'الإشعارات القانونية')
@section('badge', 'قانوني')
@section('meta_description', 'الإشعارات القانونية لموقع Digiverse: الناشر والاستضافة والملكية الفكرية.')
@section('updated_at', '10 دجنبر 2026')

@section('content')

<h2>1. ناشر الموقع</h2>
<p>ينشر موقع <strong>digiverse.ma</strong>:</p>
<ul>
    <li><strong>الاسم التجاري:</strong> Digiverse</li>
    <li><strong>المقر:</strong> {{ \App\Support\SiteSettings::address() }}</li>
    <li><strong>البريد الإلكتروني:</strong> <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a></li>
    @if (config('site.phone'))<li><strong>الهاتف:</strong> <span dir="ltr">{{ config('site.phone') }}</span></li>@endif
    {{-- يُستكمل قبل النشر: الشكل القانوني، رأس المال، السجل التجاري، ICE، IF. --}}
</ul>

<h2>2. مدير النشر</h2>
<p>مدير النشر هو الممثل القانوني لشركة Digiverse.</p>

<h2>3. الاستضافة</h2>
<p>الموقع مستضاف على خوادم مؤمَّنة. تُقدَّم معلومات المستضيف عند الطلب.</p>

<h2>4. الملكية الفكرية</h2>
<p>جميع محتويات الموقع — النصوص والرسوم والشعارات والأيقونات والبرامج — ملك لشركة Digiverse أو لشركائها. Avocatique X وAvocatique Web وDigiveille وDigiverse Hotel OS منتجات لشركة Digiverse. يُمنع أي استنساخ أو اقتباس دون إذن كتابي مسبق.</p>

<h2>5. الروابط الخارجية</h2>
<p>قد يتضمن الموقع روابط نحو مواقع أخرى، منها {{ \App\Support\SiteSettings::avocatiqueHost() ?? 'avocatiquex.com' }}. لا تتحكم Digiverse في المواقع التي لا تنشرها ولا تتحمل أي مسؤولية عن محتواها.</p>

<h2>6. الاتصال</h2>
<p>لأي سؤال: <a href="mailto:{{ config('site.email') }}">{{ config('site.email') }}</a>.</p>

@endsection
