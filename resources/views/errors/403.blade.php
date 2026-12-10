<!DOCTYPE html>
<html>
<head>
<title>403 Debug</title>
<style>body{font:14px monospace;padding:30px;background:#111;color:#eee;line-height:1.6}h1{color:#f80}h2{color:#8af;margin-top:30px}pre{background:#222;padding:12px;overflow:auto}dt{color:#8f8;font-weight:bold}dd{margin:4px 0 12px 20px}</style>
</head>
<body>
<h1>403 Forbidden — Debug Info</h1>

<h2>Request</h2>
<dl>
<dt>URL</dt><dd>{{ request()->fullUrl() }}</dd>
<dt>Method</dt><dd>{{ request()->method() }}</dd>
<dt>Scheme (isSecure)</dt><dd>{{ request()->isSecure() ? 'https' : 'http' }}</dd>
<dt>Path</dt><dd>{{ request()->path() }}</dd>
<dt>IP</dt><dd>{{ request()->ip() }}</dd>
<dt>User-Agent</dt><dd>{{ substr(request()->userAgent() ?? '', 0, 120) }}</dd>
</dl>

<h2>Authentication</h2>
<dl>
<dt>Auth::check()</dt><dd>{{ \Auth::check() ? 'TRUE (logged in)' : 'FALSE (not logged in)' }}</dd>
@if(\Auth::check())
<dt>User ID</dt><dd>{{ \Auth::id() }}</dd>
<dt>User email</dt><dd>{{ \Auth::user()->email ?? '(none)' }}</dd>
<dt>User role</dt><dd>{{ \Auth::user()->role ?? '(none)' }}</dd>
<dt>canAccessPanel('admin')</dt><dd>{{ \Auth::user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')) ? 'TRUE' : 'FALSE' }}</dd>
@else
<dt>Guards tried</dt><dd>web ({{ \Auth::guard('web')->check() ? 'yes' : 'no' }})</dd>
@endif
</dl>

<h2>Session</h2>
<dl>
<dt>Session ID</dt><dd>{{ session()->getId() }}</dd>
<dt>Session driver</dt><dd>{{ config('session.driver') }}</dd>
<dt>Session secure cookie</dt><dd>{{ config('session.secure') ? 'true' : 'false' }}</dd>
<dt>Session data keys</dt><dd>{{ implode(', ', array_keys(session()->all())) }}</dd>
</dl>

<h2>App</h2>
<dl>
<dt>APP_ENV</dt><dd>{{ app()->environment() }}</dd>
<dt>APP_URL</dt><dd>{{ config('app.url') }}</dd>
<dt>APP_DEBUG</dt><dd>{{ config('app.debug') ? 'true' : 'false' }}</dd>
</dl>

<h2>Exception</h2>
<pre>{{ isset($exception) ? get_class($exception).': '.$exception->getMessage()."\n\n".$exception->getTraceAsString() : '(no exception object)' }}</pre>
</body>
</html>
