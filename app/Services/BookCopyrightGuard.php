<?php

namespace App\Services;

use App\Exceptions\BookCircleException;
use App\Models\Book;
use Illuminate\Support\Facades\Http;

class BookCopyrightGuard
{
    public const BASIS_PUBLIC_DOMAIN = 'public_domain';

    public const BASIS_OPEN_LICENSE = 'open_license';

    public function rules(): array
    {
        return [
            'published_year' => 'required|integer|min:1|max:'.now()->year,
            'rights_basis' => 'required|in:'.self::BASIS_PUBLIC_DOMAIN.','.self::BASIS_OPEN_LICENSE,
            'rights_note' => 'nullable|string|max:240',
        ];
    }

    public function publicDomainYear(): int
    {
        return (int) now()->year - (int) config('books.copyright.public_domain_lag_years', 96);
    }

    public function assertAllowed(array $attributes, string $url, string $kind): void
    {
        $basis = (string) ($attributes['rights_basis'] ?? '');
        $year = (int) ($attributes['published_year'] ?? 0);
        $note = trim((string) ($attributes['rights_note'] ?? ''));

        if (! in_array($basis, [self::BASIS_PUBLIC_DOMAIN, self::BASIS_OPEN_LICENSE], true)) {
            throw new BookCircleException('Say whether this book is public domain or openly licensed.');
        }
        if ($year < 1 || $year > (int) now()->year) {
            throw new BookCircleException('Enter the year this book was first published.');
        }
        if ($basis === self::BASIS_OPEN_LICENSE && $note === '') {
            throw new BookCircleException('Name the open license, such as CC BY 4.0.');
        }
        if ($basis === self::BASIS_PUBLIC_DOMAIN && $year > $this->publicDomainYear()) {
            throw new BookCircleException('A book published after '.$this->publicDomainYear().' is still in copyright unless it has an open license.');
        }

        $haystack = $this->normalize($this->declaredText($attributes, $url));
        $this->assertNoBlockedWork($haystack);
        $this->assertNoCopyrightNotice($haystack, 'This listing');

        if ($kind === Book::KIND_PDF) {
            $sample = $this->pdfSample($url);
            $this->assertNoBlockedWork($this->normalize($sample.' '.$url));
            $this->assertNoCopyrightNotice($sample, 'This file');
        }
    }

    private function declaredText(array $attributes, string $url): string
    {
        $authors = $attributes['authors'] ?? [];
        if (! is_array($authors)) {
            $authors = [];
        }

        return implode(' ', [
            (string) ($attributes['title'] ?? ''),
            (string) ($attributes['author'] ?? ''),
            implode(' ', $authors),
            (string) ($attributes['description'] ?? ''),
            (string) ($attributes['rights_note'] ?? ''),
            urldecode($url),
        ]);
    }

    private function assertNoBlockedWork(string $haystack): void
    {
        foreach (config('books.copyright.blocked_titles', []) as $title) {
            if ($title !== '' && str_contains($haystack, $this->normalize((string) $title))) {
                throw new BookCircleException('This book is still in copyright and cannot be added.');
            }
        }
        foreach (config('books.copyright.blocked_authors', []) as $author) {
            if ($author !== '' && str_contains($haystack, $this->normalize((string) $author))) {
                throw new BookCircleException('This book is still in copyright and cannot be added.');
            }
        }
        foreach (config('books.copyright.blocked_url_fragments', []) as $fragment) {
            if ($fragment !== '' && str_contains($haystack, $this->normalize(urldecode((string) $fragment)))) {
                throw new BookCircleException('This link cannot be used for a book in the catalog.');
            }
        }
    }

    private function assertNoCopyrightNotice(string $text, string $subject): void
    {
        $normalized = $this->normalize($text);
        if (str_contains($normalized, 'all rights reserved')) {
            throw new BookCircleException($subject.' carries a copyright notice and cannot be added.');
        }

        if (preg_match_all('/(?:copyright|©|\(c\))\s*(?:©\s*)?((?:19|20)\d{2})/i', $text, $matches)) {
            foreach ($matches[1] as $year) {
                if ((int) $year > $this->publicDomainYear()) {
                    throw new BookCircleException($subject.' carries a copyright notice and cannot be added.');
                }
            }
        }
    }

    private function pdfSample(string $url): string
    {
        $remote = null;
        $limit = max(1024, (int) config('books.copyright.scan_bytes', 1048576));

        for ($hop = 0; $hop < 5; $hop++) {
            try {
                $remote = Http::withOptions([
                    'allow_redirects' => false,
                    'timeout' => 30,
                    'connect_timeout' => 15,
                ])->withHeaders([
                    'Accept' => 'application/pdf,*/*',
                    'User-Agent' => 'EternalEchoBookReader',
                    'Range' => 'bytes=0-'.($limit - 1),
                ])->get($url);
            } catch (\Throwable) {
                throw new BookCircleException('The copyright check could not read this file.');
            }

            if (! in_array($remote->status(), [301, 302, 303, 307, 308], true)) {
                break;
            }

            $location = trim((string) $remote->header('Location'));
            if ($hop === 4 || $location === '') {
                throw new BookCircleException('The copyright check could not read this file.');
            }
            $url = $this->nextUrl($url, $location);
        }

        if ($remote === null || ! in_array($remote->status(), [200, 206], true)) {
            throw new BookCircleException('The copyright check could not read this file.');
        }

        $sample = substr((string) $remote->body(), 0, $limit);

        if (! str_starts_with($sample, '%PDF-')) {
            throw new BookCircleException('The copyright check could not read a PDF from this link.');
        }

        return $sample;
    }

    private function nextUrl(string $current, string $location): string
    {
        if (str_starts_with($location, '//')) {
            $location = 'https:'.$location;
        } elseif (! preg_match('#^https://#i', $location)) {
            $base = parse_url($current);
            $origin = 'https://'.strtolower((string) ($base['host'] ?? ''));
            if (str_starts_with($location, '/')) {
                $location = $origin.$location;
            } else {
                $directory = rtrim(str_replace('\\', '/', dirname((string) ($base['path'] ?? '/'))), '/');
                $location = $origin.$directory.'/'.$location;
            }
        }

        $host = strtolower((string) (parse_url($location, PHP_URL_HOST) ?? ''));
        if (! $this->hostAllowed($host)) {
            throw new BookCircleException('The copyright check could not read this file.');
        }

        return $location;
    }

    private function hostAllowed(string $host): bool
    {
        foreach (config('books.pdf_hosts', []) as $allowed) {
            $allowed = strtolower((string) $allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value);
        $value = str_replace(['_', '-', '.', ',', ':', ';'], ' ', $value);

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }
}
