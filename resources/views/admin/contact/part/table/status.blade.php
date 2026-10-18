@if ($row->is_read == true)
    @include('components.helper.badge', [
        'title' => 'خوانده شده',
        'class' => 'light',
    ])
@else
    @include('components.helper.badge', [
        'title' => 'خوانده نشده',
        'class' => 'warning',
    ])
@endif