<?php

namespace App\Http\Requests\API\V1;

use App\Rules\Phone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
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
     * @return array
     */
    public function rules()
    {
        /** @var \App\Models\User|null $user */
        $user = $this->user();

        return [
            'nickname' => ['sometimes', 'string', 'max:50', Rule::unique('users', 'nickname')->ignore($user?->id), 'bail'],
            'firstname' => ['nullable', 'string', 'max:20', 'bail'],
            'lastname' => ['nullable', 'string', 'max:30', 'bail'],

            'email' => ['nullable', 'email', 'max:50', Rule::unique('users', 'email')->ignore($user?->id), 'bail'],
            'telephone' => ['nullable', new Phone, Rule::unique('users', 'telephone')->ignore($user?->id), 'string', 'max:15', 'bail'],

            'gender' => ['nullable', 'in:F,M,N', 'bail'],
            'birtday' => ['nullable', 'date_format:Y-m-d', 'before:today', 'bail'],

            'avatar' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'bail'],

            'description' => ['nullable', 'string', 'max:500', 'bail'],
            'location' => ['nullable', 'string', 'max:255', 'bail'],

            'password' => ['nullable', 'string', 'max:255', Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised(), 'bail'],
            'password_confirm' => ['nullable', 'required_with:password', 'string', 'same:password'],
        ];
    }

    /**
     * messages
     *
     * @return array
     */
    public function messages()
    {
        return [
            'nickname.max' => 'Название не может быть более 50 символов',
            'firstname.max' => 'Название не может быть более 20 символов',
            'lastname.max' => 'Название не может быть более 30 символов',

            'telephone.unique' => 'Данный номер телефона уже используется. Введите другой номер',
            'telephone.max' => 'Название не может быть более 15 символов',

            'description.max' => 'Название не может быть более 500 символов',
            'location.max' => 'Название не может быть более 255 символов',

            'password.max' => 'Название не может быть более 255 символов',
            'password_confirm.same' => 'Пароли не совпадают',
            'password_confirm.required_with' => 'Подтвердите пароль',

            'avatar.image' => 'Файл должен быть изображением',
            'avatar.mimes' => 'Тип изображения должен быть png, jpg, webp',
            'avatar.max' => 'Размер изображения не должен превышать 2 МБ',
            'avatar.file' => ':Attribute должен быть файл',

            'nickname.unique' => 'Данный никнейм существует',
            'email.unique' => 'Данный Email зарегистрированный',

            'nickname.required' => 'Обязательное поле',
            'email.required' => 'Обязательное поле',
            'email.max' => 'Email не больше 50 символов',
            'email.email' => 'Введите корректный адрес Email',
            'password.required' => 'Обязательное поле',

            'birtday.date_format' => ':Attribute не соответствует формату :format.',
            'birtday.before' => 'Дата рождения должна быть в прошлом',
        ];
    }
}
