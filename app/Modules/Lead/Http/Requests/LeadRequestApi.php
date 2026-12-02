<?php

namespace App\Modules\Lead\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeadRequestApi extends FormRequest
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
        return [
             'name' => 'required',
             'surname' => 'required',
            'email' => 'nullable|email|max:255',
            'phone' => 'required',
            'prefix' => 'required',
            'marketing_channel' => 'required',
        ];
    }

    public function messages()
    {
        return [
            'full_name.required' => 'Name can not be empty.',
//            'surname.required' => 'Surname can not be empty.',
            'email.required' => 'Email can not be empty.',
            'phone.required' => 'Phone Number can not be empty.',
            'prefix.required' => 'Prefix can not be empty.',
            'admin_id.required' => 'Please select a Manager.',
            'marketing_channel.required' => 'Marketing Chanel can not be empty.',
            'email.email' => 'Email value is not Email.',
        ];
    }
}
