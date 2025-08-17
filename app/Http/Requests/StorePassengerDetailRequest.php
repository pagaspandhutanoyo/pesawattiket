<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePassengerDetailRequest extends FormRequest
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
            'name' => 'required',
            'email' => 'required|email',
            'phone' => 'required',
            'passengers' => 'required|array|min:1',
            'passengers.*.name' => 'required',
            'passengers.*.date_of_birth' => 'required|date',
            'passengers.*.nationality' => 'required',
            'passengers.*.phone' => 'nullable|string|max:20',
        ];
    }
    public function attributes()
    {
        return [
            'passengers.*.name' => 'Passenger name',
            'passengers.*.date_of_birth' => 'Passenger date of birth',
            'passengers.*.nationality' => 'Passenger nationality'
        ];
    }

    public function messages()
    {
        return [
            'passengers.*.name.required' => ':attribute field is required.',
            'passengers.*.date_of_birth.required' => ':attribute field is required.',
            'passengers.*.nationality.required' => ':attribute field is required.',
        ];
    }

}
