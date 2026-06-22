<?php
namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            // Company details
            'company_name'  => 'required|string|max:100',
            'company_type'  => 'required|in:gold_loan,textile,medical,
                                restaurant,grocery,chit,auto',
            'company_phone' => 'required|digits:10',
            'company_email' => 'required|email|unique:companies,email',
            'gst_no'        => 'nullable|string|max:20',
            'address'       => 'nullable|string|max:255',

            // Admin user details
            'name'          => 'required|string|max:100',
            'email'         => 'required|email|unique:users,email',
            'password'      => 'required|min:8|confirmed',  // needs password_confirmation
            'phone'         => 'required|digits:10',
        ];
    }

    public function messages(): array
    {
        return [
            'company_email.unique' => 'This business email is already registered.',
            'email.unique'         => 'This email is already taken.',
            'password.confirmed'   => 'Passwords do not match.',
            'company_phone.digits' => 'Enter a valid 10-digit mobile number.',
        ];
    }
}