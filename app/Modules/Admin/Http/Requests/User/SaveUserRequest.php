<?php

namespace App\Modules\Admin\Http\Requests\User;

use App\Models\Role;
use App\Modules\Admin\Models\User\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $admin = $this->user('admin');

        if ($admin->hasRole('administrator')) {
            return true;
        }

        $target = $this->input('id') ? Admin::find($this->input('id')) : null;
        $grantedPermissions = Role::whereKey(array_filter((array) $this->input('roles')))
            ->with('permissions')->get()
            ->flatMap->permissions->pluck('id');

        // Non-administrators may only hand out permissions they already hold
        return ! $target?->hasRole('administrator')
            && $grantedPermissions->diff($admin->getAllPermissions()->pluck('id'))->isEmpty();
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

        $passwordRequired = 'required';

        if (!empty($this->request->all()['id'])) {
            $passwordRequired = 'nullable';
        }

        return [
//            'name' => 'required',
            'full_name' => 'required',
            'email' => ['required', !empty($this->request->all()['id']) ? Rule::unique('admins', 'email')->ignore($this->request->all()['id']) : 'unique:admins,email', 'email'],
            'pid' => ['required', !empty($this->request->all()['id']) ? Rule::unique('admins', 'pid')->ignore($this->request->all()['id']) : 'unique:admins,pid'],
            'phone' => 'required',
            'prefix' => 'required',
            'roles' => 'required',
            'password' => [$passwordRequired,
//                'min:8',
//                'regex:/[a-z]/',
//                'regex:/[A-Z]/',
//                'regex:/[0-9]/'
            ],
        ];
    }

    public function messages()
    {
        return [
            'name.numeric' => 'Name can not be empty.',
            'surname.required' => 'Surname can not be empty.',
            'email.required' => 'Email can not be empty.',
            'email.email' => 'Missing @ in Email.',
            'pid.required' => 'ID/Passport Number can not be empty.',
            'phone.required' => 'Phone Number can not be empty.',
            'prefix.required' => 'Prefix Number can not be empty.',
            'email.unique' => 'The email has already been taken.',
            'pid.unique' => 'ID/Passport has already been taken.',
            'password.required' => 'Password is required.',
            'roles.required' => 'Please Select Role.',
        ];
    }
}
