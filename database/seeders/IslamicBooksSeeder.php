<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Services\BookCircleService;
use Illuminate\Database\Seeder;

class IslamicBooksSeeder extends Seeder
{
    public function run(): void
    {
        $books = new BookCircleService;

        $catalog = [
            [
                'title' => 'The Meaning of the Glorious Quran',
                'author' => 'Marmaduke Pickthall',
                'description' => 'An English translation of the Quran, first published in 1930. The file is the public copy on Archive.org.',
                'total_pages' => 325,
                'published_year' => 1930,
                'rights_basis' => 'public_domain',
                'source_url' => 'https://archive.org/download/in.ernet.dli.2015.233444/2015.233444.The-Meaning.pdf',
            ],
            [
                'title' => 'Forty Hadith',
                'author' => 'Imam an-Nawawi',
                'description' => 'The forty hadith of Imam an-Nawawi, in English. The file is the public copy on Archive.org.',
                'total_pages' => 44,
                'published_year' => 1200,
                'rights_basis' => 'public_domain',
                'source_url' => 'https://archive.org/download/forty-nawawi-en/forty-nawawi-en.pdf',
            ],
            [
                'title' => 'Riyad as-Salihin',
                'author' => 'Imam an-Nawawi',
                'description' => 'Gardens of the Righteous, a collection of hadith on faith, worship, and character. The English file is the public copy on Archive.org.',
                'total_pages' => 291,
                'published_year' => 1200,
                'rights_basis' => 'public_domain',
                'source_url' => 'https://archive.org/download/RiyaadusSalihin/Riyadus%20Saliheen%20English.pdf',
            ],
        ];

        foreach ($catalog as $book) {
            $url = $book['source_url'];
            if (Book::query()->where('source_url', $url)->orWhere('title', $book['title'])->exists()) {
                continue;
            }

            $books->saveBook($book + ['is_active' => true]);
        }
    }
}
