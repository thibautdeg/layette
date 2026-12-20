<x-mail::message>
# Nog even dit, {{ $contribution->name }}

@if ($contribution->isFree())
Je vrije bijdrage van **€ {{ number_format($contribution->amount / 100, 2, ',', '.') }}** staat nog te wachten op je overschrijving.
@else
Je bijdrage van **€ {{ number_format($contribution->amount / 100, 2, ',', '.') }}** aan **{{ $gift->title }}** staat nog te wachten op je overschrijving.
@endif

Een klein geheugensteuntje, met de gegevens nog eens:

@include('mail.partials.payment-details')

Al overgeschreven? Dan mag je deze mail vergeten.

@if ($qrPng && isset($message))
Op je computer? Scan de code met je bankapp, dan staat alles al ingevuld.

<img src="{{ $message->embedData($qrPng, 'overschrijving-'.$contribution->reference.'.png', 'image/png') }}" alt="QR-code voor je overschrijving" width="180" height="180" style="display: block; margin: 0 auto; border-radius: 12px;">
@endif

<x-mail::button :url="$contributionUrl">
Mijn bijdrage bekijken
</x-mail::button>

Dikke merci!<br>
{{ $giftList->title }}
</x-mail::message>
