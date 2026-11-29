@include('errors.layout', [
    'code' => 500, 'icon' => 'warning', 'tone' => 'red',
    'title' => 'Something went wrong on our side',
    'message' => 'The error has been recorded and the Hub team can see it on the System health page. It was not caused by anything you did.',
    'hint' => 'Please try again in a few minutes. If it keeps happening, contact the Hub and quote the reference below.',
])
