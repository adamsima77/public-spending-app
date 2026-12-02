<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTOs\ContactMessageData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function toDto(): ContactMessageData
    {
        $data = $this->validated();

        return new ContactMessageData(
            name: $data['name'],
            surname: $data['surname'],
            email: $data['email'],
            message: $data['message'],
        );
    }
}
