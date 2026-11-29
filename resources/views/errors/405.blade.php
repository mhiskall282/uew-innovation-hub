@include('errors.layout', [
    'code' => 405, 'icon' => 'warning', 'tone' => 'slate',
    'title' => 'That action is not available here',
    'message' => 'The page was opened in a way it does not support, for example by refreshing after submitting a form.',
    'hint' => 'Go back and use the button on the page instead.',
])
