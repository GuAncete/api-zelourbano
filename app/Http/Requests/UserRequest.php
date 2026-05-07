<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'errors' => $validator->errors()
        ], 422));
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'documento_usuario' => preg_replace('/[^0-9]/', '', $this->documento_usuario),
            'telefone_usuario' => $this->telefone_usuario ? preg_replace('/[^0-9]/', '', $this->telefone_usuario) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user ? (is_object($user) ? $user->id : $user) : null;

        return [
            'nome_usuario' => 'required|string|max:255',
            'email_usuario' => [
                'required',
                'email',
                \Illuminate\Validation\Rule::unique('users', 'email_usuario')->ignore($userId)
            ],
            'password_usuario' => $userId ? 'nullable|string|min:8' : 'required|string|min:8',
            'documento_usuario' => [
                'required',
                'string',
                'max:20',
                \Illuminate\Validation\Rule::unique('users', 'documento_usuario')->ignore($userId)
            ],
            'telefone_usuario' => 'nullable|string|max:15',
            'tipo_usuario' => 'required',
            'departamento_id' => 'nullable|exists:departamentos,id',
            'status_usuario' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nome_usuario.required' => 'O nome do usuário é obrigatório.',
            'email_usuario.required' => 'O email do usuário é obrigatório.',
            'email_usuario.email' => 'O email do usuário deve ser um endereço de email válido.',
            'email_usuario.unique' => 'O email do usuário já está em uso.',
            'password_usuario.required' => 'A senha do usuário é obrigatória.',
            'password_usuario.min' => 'A senha do usuário deve ter pelo menos 8 caracteres.',
            'documento_usuario.required' => 'O documento do usuário é obrigatório.',
            'documento_usuario.unique' => 'O documento do usuário já está em uso.',
            'tipo_usuario.required' => 'O tipo de usuário é obrigatório.',
            'tipo_usuario.in' => 'O tipo de usuário deve ser "admin" ou "user".',
            'status_usuario.required' => 'O status do usuário é obrigatório.',
            'status_usuario.boolean' => 'O status do usuário deve ser verdadeiro ou falso.',
        ];
    }
}
