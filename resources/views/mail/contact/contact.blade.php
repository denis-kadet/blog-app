<x-mail::message>
# Новая заявка с формы обратной связи

**Имя:** {{ $contact->firstname }} {{ $contact->lastname }}

**Email:** {{ $contact->email }}

**Телефон:** {{ $contact->telephone }}

**Сообщение:** {{ $contact->descr }}

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
