<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Dua extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'description',
        'arabic_text',
        'transliteration',
        'translation_en',
        'translation_ur',
        'word_by_word',
        'meaning_explanation',
        'benefits_and_virtues',
        'when_to_recite',
        'repeat_count',
        'source_type',
        'quran_reference',
        'surah_number',
        'verse_number',
        'verse_id',
        'hadith_reference',
        'hadith_book',
        'hadith_number',
        'hadith_grading',
        'hadith_id',
        'audio_url',
        'is_featured',
        'order',
        'status',
        'submitted_by_user_id',
        'submitter_name',
        'submitter_email',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'word_by_word' => 'array',
        'is_featured' => 'boolean',
        'repeat_count' => 'integer',
        'surah_number' => 'integer',
        'verse_number' => 'integer',
        'order' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    /**
     * Never serialize submitter contact details or moderator notes.
     * Admin screens still read these attributes directly.
     */
    protected $hidden = [
        'submitter_email',
        'admin_notes',
        'submitted_by_user_id',
        'reviewed_by',
    ];

    /**
     * Columns safe to return from the public dua API after login.
     *
     * @return list<string>
     */
    public static function publicApiFields(): array
    {
        return [
            'id',
            'title',
            'slug',
            'category',
            'description',
            'arabic_text',
            'transliteration',
            'translation_en',
            'translation_ur',
            'word_by_word',
            'meaning_explanation',
            'benefits_and_virtues',
            'when_to_recite',
            'repeat_count',
            'source_type',
            'quran_reference',
            'surah_number',
            'verse_number',
            'hadith_reference',
            'hadith_book',
            'hadith_number',
            'hadith_grading',
            'audio_url',
            'is_featured',
            'order',
            'status',
        ];
    }

    /**
     * Catalog preview fields for guests. Full reading needs an account.
     *
     * @return list<string>
     */
    public static function guestPreviewApiFields(): array
    {
        return [
            'id',
            'title',
            'slug',
            'category',
            'description',
            'arabic_text',
            'transliteration',
            'translation_en',
            'translation_ur',
            'repeat_count',
            'source_type',
            'surah_number',
            'verse_number',
            'is_featured',
            'order',
            'status',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicApiArray(): array
    {
        return $this->toApiArray(true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiArray(bool $fullReading): array
    {
        $data = $this->only($fullReading ? self::publicApiFields() : self::guestPreviewApiFields());
        $data['requires_login'] = ! $fullReading;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function formatMobileApiRow(array $row, bool $fullReading): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['is_featured'] = (bool) ($row['is_featured'] ?? false);
        $row['repeat_count'] = (int) ($row['repeat_count'] ?? 1);
        $row['order'] = (int) ($row['order'] ?? 0);
        if (! empty($row['surah_number'])) {
            $row['surah_number'] = (int) $row['surah_number'];
        }
        if (! empty($row['verse_number'])) {
            $row['verse_number'] = (int) $row['verse_number'];
        }
        if (! empty($row['word_by_word']) && is_string($row['word_by_word'])) {
            $row['word_by_word'] = json_decode($row['word_by_word'], true);
        }

        $fields = $fullReading ? self::publicApiFields() : self::guestPreviewApiFields();
        $out = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $row)) {
                $out[$field] = $row[$field];
            }
        }
        $out['requires_login'] = ! $fullReading;

        return $out;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($dua) {
            if (empty($dua->slug)) {
                $baseSlug = Str::slug($dua->title);
                $slug = $baseSlug ?: 'dua';
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $dua->slug = $slug;
            }
        });
    }

    /**
     * User who submitted this Dua (if logged in).
     */
    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    /**
     * Admin who reviewed/approved/rejected this Dua.
     */
    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Scope: Approved duas only (for public website & mobile).
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope: Pending approval.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: Rejected duas.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Scope: Filter by category.
     */
    public function scopeCategory($query, $category)
    {
        if (!empty($category) && $category !== 'all') {
            return $query->where('category', $category);
        }
        return $query;
    }

    /**
     * Scope: Filter by source type (quran, hadith, both).
     */
    public function scopeSourceType($query, $source)
    {
        if (!empty($source) && in_array($source, ['quran', 'hadith', 'both'])) {
            if ($source === 'quran') {
                return $query->whereIn('source_type', ['quran', 'both']);
            } elseif ($source === 'hadith') {
                return $query->whereIn('source_type', ['hadith', 'both']);
            }
            return $query->where('source_type', $source);
        }
        return $query;
    }

    /**
     * Scope: Search across title, description, Arabic, English/Urdu meanings, explanation, and references.
     */
    public function scopeSearch($query, $term)
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function ($q) use ($term) {
            $q->where('title', 'LIKE', "%{$term}%")
              ->orWhere('description', 'LIKE', "%{$term}%")
              ->orWhere('arabic_text', 'LIKE', "%{$term}%")
              ->orWhere('transliteration', 'LIKE', "%{$term}%")
              ->orWhere('translation_en', 'LIKE', "%{$term}%")
              ->orWhere('translation_ur', 'LIKE', "%{$term}%")
              ->orWhere('meaning_explanation', 'LIKE', "%{$term}%")
              ->orWhere('benefits_and_virtues', 'LIKE', "%{$term}%")
              ->orWhere('quran_reference', 'LIKE', "%{$term}%")
              ->orWhere('hadith_reference', 'LIKE', "%{$term}%");
        });
    }

    /**
     * Accessor: Direct URL to Quranic Lens verse page if Quran reference numbers exist.
     */
    public function getQuranLensUrlAttribute(): ?string
    {
        if ($this->surah_number && $this->verse_number) {
            return route('lens.verse', [
                'chapter' => $this->surah_number,
                'verse' => $this->verse_number,
            ]);
        }
        return null;
    }
}
