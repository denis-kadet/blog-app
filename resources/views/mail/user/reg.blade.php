@component('mail::message')
# Здравствуйте, {{ $user->firstname ?: $user->nickname }}!

Спасибо за регистрацию на **{{ config('app.name') }}**.

Ваш логин: {{ $user->email }}

Thanks,<br>
{{ config('app.name') }}
@endcomponent
