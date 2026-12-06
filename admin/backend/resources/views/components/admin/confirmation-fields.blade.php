@props(['reason' => true])

@if ($reason)
    <label>{{ __('admin.reason') }} <input name="reason" required maxlength="500" autocomplete="off"></label>
@endif
<label>{{ __('admin.admin_password') }} <input name="password" type="password" required autocomplete="current-password"></label>
