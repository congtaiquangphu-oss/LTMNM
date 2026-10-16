<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Thêm / sửa danh mục. Dùng chung cho store và update. · [TV4]
 *
 * Hệ thống chỉ có 2 cấp (Áo > Áo sơ mi) để menu và bộ lọc đơn giản, nên:
 * danh mục cha phải là danh mục gốc, và danh mục đang có con thì không được trở thành con của danh mục khác.
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id])),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.exists' => 'Danh mục cha phải là một danh mục gốc.',
            'parent_id.not_in' => 'Danh mục không thể là cha của chính nó.',
            'image.mimes' => 'Ảnh chỉ nhận định dạng JPG, PNG hoặc WEBP.',
            'image.max' => 'Ảnh tối đa 2MB.',
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $category = $this->route('category');

                if ($category !== null && filled($this->input('parent_id')) && $category->children()->exists()) {
                    $validator->errors()->add('parent_id', 'Danh mục này đang có danh mục con nên phải giữ là danh mục gốc (hệ thống chỉ có 2 cấp).');
                }
            },
        ];
    }

    /**
     * Cột của bảng categories (ảnh xử lý riêng trong controller).
     *
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        return $this->safe()->only(['name', 'slug', 'parent_id', 'sort_order']);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? Str::slug((string) $this->input('slug')) : null,
            'parent_id' => filled($this->input('parent_id')) ? $this->input('parent_id') : null,
            'sort_order' => filled($this->input('sort_order')) ? $this->input('sort_order') : 0,
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }
}
