<?php

namespace App\Modules\Admin\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge(
            array_map(function ($value) {
                return $value === 'null' ? null : $value;
            }, $this->all())
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        if ($this->routeIs('investor.profile.save')) {
            return [
                'email' => ['required', 'email', Rule::unique('investors', 'email')->ignore(auth('investor')->id())],
                'profile_picture' => $this->hasFile('profile_picture') ? ['image', 'max:5120'] : ['nullable', 'string'],
                'password' => ['nullable'],
            ];
        }

        return [
            'email' => ['sometimes', 'required', 'email', Rule::unique('admins', 'email')->ignore(auth('admin')->id())],
            'password' => ['nullable'],
        ];
    }
}
