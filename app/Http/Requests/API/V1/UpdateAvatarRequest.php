<?php

namespace App\Http\Requests\API\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return (bool) $this->user();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'avatar' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /**
     * messages
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'avatar.required' => 'Выберите изображение',
            'avatar.mimes' => 'Тип изображения должен быть png, jpg или webp',
            'avatar.max' => 'Размер изображения не должен превышать 2 МБ',
        ];
    }
}
