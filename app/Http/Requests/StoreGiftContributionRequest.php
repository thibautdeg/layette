<?php

namespace App\Http\Requests;

use App\DTO\ContributionData;
use App\Enums\ContributionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGiftContributionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => [
                'required',
                Rule::enum(ContributionType::class),
            ],
            'amount' => [
                'exclude_if:type,purchase',
                'required',
                'integer',
                'min:100',
                'max:1000000',
            ],
            'name' => [
                $this->isGuest() ? 'required' : 'exclude',
                'string',
                'max:255',
            ],
            'email' => [
                $this->isGuest() ? 'required' : 'exclude',
                'string',
                'email',
                'max:255',
            ],
            'message' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'together_with' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vul je naam in, zodat de ouders weten van wie het komt.',
            'email.required' => 'Vul je mailadres in. Daar sturen we de bevestiging naar.',
            'email.email' => 'Vul een geldig mailadres in, bijvoorbeeld naam@voorbeeld.be.',
            'amount.required' => 'Vul een bedrag in.',
            'amount.min' => 'Geef een bedrag van minstens 1 euro op.',
            'amount.max' => 'Dat bedrag is te hoog.',
            'message.max' => 'Je mededeling is te lang.',
        ];
    }

    public function fromRequest(): ContributionData
    {
        return new ContributionData(
            type: $this->enum('type', ContributionType::class),
            name: $this->isGuest() ? $this->string('name')->trim()->toString() : $this->user()->name,
            email: $this->isGuest() ? $this->string('email')->trim()->lower()->toString() : $this->user()->email,
            amount: $this->filled('amount') ? $this->integer('amount') : null,
            message: $this->filled('message') ? $this->string('message')->trim()->toString() : null,
            togetherWith: $this->filled('together_with') ? $this->string('together_with')->trim()->toString() : null,
        );
    }

    protected function isGuest(): bool
    {
        return $this->user() === null;
    }
}
