@include('errors.layout', [
    'code' => 503, 'icon' => 'cog', 'tone' => 'slate',
    'title' => 'We are making improvements',
    'message' => 'The UEW Innovation Hub is briefly unavailable for maintenance. Nothing you saved has been lost.',
    'hint' => 'Please check back in a few minutes.',
    'showReference' => false,
])
