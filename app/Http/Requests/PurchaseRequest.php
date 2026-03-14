<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['required', 'email', 'max:255'],
            'amount'      => ['required', 'integer', 'min:1'],
            'card_number' => ['required', 'string', 'size:16'],
            'cvv'         => ['required', 'string', 'min:3', 'max:4'],
        ];
    }
}
