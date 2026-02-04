<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDispatchTarget extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'command_id' => ['required', 'uuid'],
            'target_id'  => ['required', 'string', 'max:255'],
            'sequence'   => ['required', 'integer', 'min:0'],
            'type'       => ['required', 'string', 'in:ARM,DISARM,STOP'],
            'issued_at'  => ['nullable', 'date'],
            'payload'    => ['nullable', 'array'],
        ];
    }
}
