<?php

namespace App\Http\Requests\API\V1;

use App\Models\Post;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    /**
     * Создавать статьи может любой авторизованный пользователь.
     */
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9\-]+$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string', 'min:10'],
            'status' => ['nullable', Rule::in(Post::STATUSES)],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
        ];
    }

    /**
     * messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Заголовок обязателен',
            'title.min' => 'Заголовок должен быть не короче 3 символов',
            'title.max' => 'Заголовок должен быть не длиннее 200 символов',
            'slug.regex' => 'Слаг может содержать только строчные латинские буквы, цифры и дефис',
            'content.required' => 'Текст статьи обязателен',
            'content.min' => 'Текст статьи слишком короткий',
            'status.in' => 'Статус может быть только draft или published',
            'cover.image' => 'Обложка должна быть изображением',
            'cover.mimes' => 'Тип обложки должен быть png, jpg или webp',
            'cover.max' => 'Размер обложки не должен превышать 4 МБ',
            'tags.max' => 'Не больше 10 тегов на статью',
        ];
    }
}
