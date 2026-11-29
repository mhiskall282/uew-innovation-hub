@include('errors.layout', [
    'code' => 401, 'icon' => 'lock', 'tone' => 'blue',
    'title' => 'Please sign in',
    'message' => 'You need to be signed in to see this page.',
    'action' => ['Sign in', route('login')],
])
