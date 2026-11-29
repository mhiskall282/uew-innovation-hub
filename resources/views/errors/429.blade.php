@php
    $retrySeconds = isset($exception) && method_exists($exception, 'getHeaders')
        ? (int) ($exception->getHeaders()['Retry-After'] ?? 60)
        : 60;
@endphp
@include('errors.layout', [
    'code' => 429, 'icon' => 'clock', 'tone' => 'gold',
    'title' => 'Too many attempts',
    'message' => 'You have tried this too many times in a short period, so we have paused it to protect your account and the site.',
    'hint' => 'Please wait about '.max(1, (int) ceil($retrySeconds / 60)).' minute(s) and try again.',
])
