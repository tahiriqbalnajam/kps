<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>IDLSchool</title>
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    {{ vite_assets() }}
</head>
<body>
@if(!empty($subscriptionWarning))
<div id="subscription-warning" style="position:fixed;top:0;left:0;right:0;z-index:3000;background:#fef3c7;color:#92400e;border-bottom:1px solid #fcd34d;padding:8px 44px 8px 16px;font:14px/1.4 system-ui,-apple-system,sans-serif;text-align:center;">
    {{ $subscriptionWarning }}
    <button type="button" onclick="this.parentNode.remove()" aria-label="Dismiss" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:0;color:#92400e;font-size:18px;cursor:pointer;">&times;</button>
</div>
@endif
<div id="app">
</div>

<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
  window.OneSignalDeferred = window.OneSignalDeferred || [];
  OneSignalDeferred.push(function(OneSignal) {
    OneSignal.init({
      appId: "{{ config('services.onesignal.app_id') }}",
      safari_web_id: "web.onesignal.auto.17bc012e-15f1-432a-bc96-18751543883a",
      notifyButton: {
        enable: true,
      },
    });
  });
</script>

@if(config('content.google.open'))
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('content.google.id') }}"></script>
    <script>
      window.dataLayer = window.dataLayer || [];

      function gtag() {
        dataLayer.push(arguments);
      }

      gtag('js', new Date());

      gtag('config', '{{ config('content.google.id') }}');
    </script>
@endif
</body>
</html>
