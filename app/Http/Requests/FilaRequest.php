<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilaRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {

        $rules = [
            'nome' => ['required', 'max:90'],
            'descricao' => ['max:255'],
            'template' => [],
            'setor_id' => 'required|numeric',
            'slug' => 'alpha_dash|max:90|unique:filas,slug',
        ];
        return $rules;
    }
}
