@include('errors.layout', [
    'code' => 403, 'icon' => 'shield', 'tone' => 'gold',
    'title' => 'You do not have access to this page',
    'message' => auth()->check()
        ? 'Your account ('.auth()->user()->role->label().') does not include permission for this page or action.'
        : 'This page is only available to signed-in users with the right permission.',
    'hint' => auth()->check()
        ? 'If you need it for your work, ask the Hub Director to add the permission to your role or to a permission group you belong to.'
        : null,
    'action' => auth()->check() ? null : ['Sign in', route('login')],
])
