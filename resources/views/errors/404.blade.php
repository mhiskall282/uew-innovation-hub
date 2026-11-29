@include('errors.layout', [
    'code' => 404, 'icon' => 'search', 'tone' => 'blue',
    'title' => 'We could not find that page',
    'message' => 'The page may have moved, been unpublished, or the address may have a typo.',
    'hint' => 'Check the address, or use one of the links to find what you need.',
])
