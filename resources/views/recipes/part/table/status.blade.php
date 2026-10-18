{{-- قبلاً اینجا $row->is_read بود (از جدول پیام‌های تماس کپی شده بود) و چون رسپی
    همچین ستونی نداره، همیشه «جدید» نشون داده میشد --}}
@if ((int) $row->status === \App\Models\Recipe::STATUS_PUBLISHED)
    @include('components.helper.badge', [
        'title' => 'تایید شده',
        'class' => 'success',
    ])
@elseif ((int) $row->status === \App\Models\Recipe::STATUS_PENDING)
    @include('components.helper.badge', [
        'title' => 'در انتظار تایید',
        'class' => 'warning',
    ])
@else
    @include('components.helper.badge', [
        'title' => 'تایید نشده',
        'class' => 'danger',
    ])
@endif
