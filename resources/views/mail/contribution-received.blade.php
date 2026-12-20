<x-mail::message>
# Bedankt, {{ $contribution->name }}

@if ($contribution->isPurchase())
**{{ $gift->title }}** is voor je gereserveerd. Je koopt en geeft het zelf, je hoeft niets over te schrijven.
@else
Je geeft **€ {{ number_format($contribution->amount / 100, 2, ',', '.') }}** {{ $contribution->isFree() ? 'voor de spaarpot' : 'voor '.$gift->title }}.

@if ($giftList->iban)
Schrijf het over wanneer het je past:

@include('mail.partials.payment-details')

@if ($qrPng && isset($message))
Op je computer? Scan de code met je bankapp, dan staat alles al ingevuld.

<img src="{{ $message->embedData($qrPng, 'overschrijving-'.$contribution->reference.'.png', 'image/png') }}" alt="QR-code voor je overschrijving" width="180" height="180" style="display: block; margin: 0 auto; border-radius: 12px;">
@endif

Je krijgt een mail zodra het binnen is.
@else
De ouders bezorgen je hun rekeningnummer. Zet deze mededeling bij je overschrijving:

<x-mail::panel>
**{{ $contribution->reference }}**
</x-mail::panel>
@endif
@endif

<x-mail::button :url="$contributionUrl">
{{ $contribution->isPurchase() ? 'Mijn reservatie bekijken' : 'Mijn bijdrage bekijken' }}
</x-mail::button>

Daar kan je ze ook annuleren.

Dikke merci,<br>
{{ $giftList->title }}
</x-mail::message>
