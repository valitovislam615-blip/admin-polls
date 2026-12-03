<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $categoryId = $this->route('category')?->id;

        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($categoryId) {
                    $normalized = mb_strtolower(trim((string) $value));
                    if (mb_strlen(trim((string) $value)) < 3) {
                        $fail('Название категории должно содержать минимум 3 символа.');
                        return;
                    }
                    $query = Category::where('normalized_title', $normalized);
                    if ($categoryId) {
                        $query->where('id', '!=', $categoryId);
                    }
                    if ($query->exists()) {
                        $fail('Категория с таким названием уже существует.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Название категории обязательно.',
            'title.min' => 'Название категории должно содержать минимум 3 символа.',
            'title.max' => 'Название категории не должно превышать 255 символов.',
        ];
    }
}
