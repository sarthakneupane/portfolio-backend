<?php

namespace App\Http\Requests\Admin;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Support\ArticleBlocks;
use App\Support\GalleryField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function articleType(): ArticleType
    {
        return ArticleType::from((string) $this->route('type'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->articleType();
        $article = $this->route('article');

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('articles', 'slug')->where('type', $type->value)->ignore($article instanceof Article ? $article->id : null)],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['required', 'string', 'max:1000'],
            'category' => ['required', 'string', 'max:100'],
            'destination' => $type === ArticleType::Travel ? ['required', 'string', 'max:255'] : ['prohibited'],
            'topic' => $type === ArticleType::Note ? ['required', 'string', 'max:100'] : ['prohibited'],
            'featured' => ['boolean'],
            'status' => ['required', Rule::enum(ArticleStatus::class)],
            'published_at' => ['nullable', 'date'],
            'reading_time' => ['nullable', 'string', 'max:50'],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
            'travel_category_ids' => ['nullable', 'array'],
            'travel_category_ids.*' => ['integer', 'exists:travel_categories,id'],
            'blocks' => ['required', 'string'],
            'gallery_media_ids' => $type === ArticleType::Travel ? GalleryField::rules() : ['prohibited'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $decoded = json_decode((string) $this->input('blocks'), true);

                if (! is_array($decoded)) {
                    $validator->errors()->add('blocks', 'The content blocks could not be read. Reload the page and try again.');

                    return;
                }

                foreach (ArticleBlocks::validate($decoded) as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            },
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function blocks(): array
    {
        return ArticleBlocks::normalize(json_decode((string) $this->input('blocks'), true) ?? []);
    }
}
