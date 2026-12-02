<?php

namespace App\Http\Requests\API\V1;

use App\Models\Post;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    /**
     * Редактировать статью может автор или администратор.
     */
    public function authorize(): bool
    {
        /** @var Post $post */
        $post = $this->route('post');

        return $this->user() !== null && $this->user()->can('update', $post);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:200', 'regex:/^[a-z0-9\-]+$/'],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'content' => ['sometimes', 'required', 'string', 'min:10'],
            'status' => ['sometimes', Rule::in(Post::STATUSES)],
            'published_at' => ['sometimes', 'nullable', 'date'],
            'cover' => ['sometimes', 'nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'tags' => ['sometimes', 'nullable', 'array', 'max:10'],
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
