@include('errors.layout', [
    'code' => 419, 'icon' => 'clock', 'tone' => 'gold',
    'title' => 'Your session expired',
    'message' => 'For your security, forms stop working after a period without activity. Nothing was saved.',
    'hint' => 'Go back, refresh the page, and submit the form again.',
])
