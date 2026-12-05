<?php

namespace App\Support;

class KidsGames
{
    public static function all(): array
    {
        return [
            self::game('balloon-pop', 'Balloon Pop', 'Pop every balloon that carries the letter shown at the top.', 'LETTERS', 'balloon', 'balloons', 'bg-[#e7f3fb]', 5),
            self::game('letter-pop-up', 'Letter Pop-Up', 'Letters pop out of holes. Tap the right one before it hides.', 'LETTERS', 'popup', 'holes', 'bg-[#fbf3c4]', 6),
            self::game('memory-cards', 'Memory Cards', 'Turn the cards and match each letter with its name.', 'LETTERS', 'memory', 'cards', 'bg-[#f3e9fb]', 1, ['pairs' => 4]),
            self::game('letter-train', 'Letter Train', 'Tap the letters in Qaida order and build a train.', 'LETTERS', 'sequence', 'train', 'bg-[#fde8df]', 4, ['style' => 'train']),
            self::game('missing-letter', 'Missing Letter', 'One letter is missing from the row. Which one fits?', 'LETTERS', 'missing', 'missing', 'bg-[#e5f6ef]', 6),
            self::game('odd-one-out', 'Odd One Out', 'All the letters match except one. Can you spot it?', 'LETTERS', 'odd', 'odd', 'bg-[#fde7f0]', 6),
            self::game('dot-detective', 'Dot Detective', 'One dot, two dots or three? Find the right letter.', 'LETTERS', 'dots', 'dots', 'bg-[#e7f6e8]', 6),
            self::game('lookalike-family', 'Lookalike Family', 'Tap the letter that does not belong with the others.', 'LETTERS', 'odd', 'odd', 'bg-[#fde7f0]', 6, ['bank' => 'families']),
            self::game('arabic-numbers', 'Arabic Numbers', 'Turn the cards and match each number with its name.', 'LETTERS', 'memory', 'cards', 'bg-[#f3e9fb]', 1, ['pairs' => 4, 'bank' => 'numbers']),
            self::game('letter-shapes', 'Letter Shapes', 'Letters change shape when they join. Find the letter from its joined shape.', 'QAIDA & TAJWEED', 'shapes', 'shapes', 'bg-[#edf6e4]', 6),
            self::game('join-the-letters', 'Join the Letters', 'See the letters one by one, then pick how they look written together.', 'QAIDA & TAJWEED', 'join', 'join', 'bg-[#fde8df]', 6),
            self::game('harakat-hero', 'Harakat Hero', 'Zabar, zer, pesh and more: name the mark on the letter.', 'QAIDA & TAJWEED', 'harakat', 'harakat', 'bg-[#fbf3c4]', 6),
            self::game('read-it-right', 'Read It Right', 'Ba, bi or bu? Find the letter with the mark that makes the sound.', 'QAIDA & TAJWEED', 'read', 'read', 'bg-[#e7f3fb]', 6),
            self::game('heavy-or-light', 'Heavy or Light', 'Is the letter read with a full mouth or a thin sound?', 'QAIDA & TAJWEED', 'weight', 'scale', 'bg-[#12382f]', 6, ['ink' => true]),
            self::game('long-or-short', 'Long or Short', 'Is the sound one short vowel, or stretched by alif, waw, or ya?', 'QAIDA & TAJWEED', 'weight', 'read', 'bg-[#e7f3fb]', 6, ['bank' => 'madd', 'note' => 'One vowel is short. Alif, waw, or ya can stretch it.']),
            self::game('bounce-letters', 'Bounce Letters', 'Qaf, Taw, Ba, Jeem, and Dal bounce when they are quiet.', 'QAIDA & TAJWEED', 'weight', 'scale', 'bg-[#12382f]', 6, ['ink' => true, 'bank' => 'qalqalah', 'note' => 'A quiet letter has a sukoon, or you stop on it.']),
            self::game('an-in-un', 'An, In, Un', 'Two marks add an n sound. Is it an, in, or un?', 'QAIDA & TAJWEED', 'harakat', 'harakat', 'bg-[#fbf3c4]', 6, ['bank' => 'tanween', 'note' => 'Tanween is two marks: two zabar, two zer, or two pesh.']),
            self::game('dua-time', 'Dua Time', 'Pick the right dua for each moment of the day.', 'DUAS & SALAH', 'choice', 'dua', 'bg-[#e5f6ef]', 6, ['bank' => 'duas']),
            self::game('wudu-steps', 'Wudu Steps', 'Put the steps of wudu in the right order.', 'DUAS & SALAH', 'sequence', 'wudu', 'bg-[#e7f3fb]', 2, ['style' => 'steps', 'bank' => 'wudu', 'note' => 'This is the usual order. The ears are wiped with the head.']),
            self::game('salah-steps', 'Salah Steps', 'From takbir to salam: tap the steps of salah in order.', 'DUAS & SALAH', 'sequence', 'salah', 'bg-[#f3e9fb]', 2, ['style' => 'steps', 'bank' => 'salah', 'note' => 'These are the main steps. In each rak\'ah, sujud is done twice.']),
            self::game('prayer-clock', 'Prayer Clock', 'From dawn to night: tap the five prayers in order.', 'DUAS & SALAH', 'sequence', 'salah', 'bg-[#e7f3fb]', 2, ['style' => 'steps', 'bank' => 'prayers', 'note' => 'Fajr, Zuhr, Asr, Maghrib, then Isha.']),
            self::game('seerah-path', 'Seerah Path', 'Read the clue and name the place or the moment.', 'SEERAH', 'choice', 'book', 'bg-[#fde7f0]', 6, ['bank' => 'seerah']),
            self::game('who-was-there', 'Who Was There', 'Read what the person did, then tap the name.', 'SEERAH', 'choice', 'book', 'bg-[#f3e9fb]', 6, ['bank' => 'companions']),
            self::game('first-then-next', 'First, Then, Next', 'Put three moments from the Prophet\'s life in order.', 'SEERAH', 'sequence', 'train', 'bg-[#e5f6ef]', 2, ['style' => 'steps', 'bank' => 'seerah-steps', 'note' => 'These moments follow one another in the life of the Prophet, peace and blessings be upon him.']),
            self::game('surah-order', 'Surah Order', 'Put the short surahs in the order they come in the Quran.', 'ISLAM QUIZ', 'sequence', 'surah', 'bg-[#edf6e4]', 2, ['style' => 'steps', 'bank' => 'surahs']),
            self::game('surah-meanings', 'Surah Meanings', 'Read the surah name and pick what it means.', 'ISLAM QUIZ', 'choice', 'surah', 'bg-[#edf6e4]', 6, ['bank' => 'meanings']),
            self::game('islamic-months', 'Islamic Months', 'From Muharram to Dhul Hijjah: tap the Hijri months in order.', 'ISLAM QUIZ', 'sequence', 'months', 'bg-[#12382f]', 2, ['style' => 'steps', 'bank' => 'months', 'ink' => true]),
            self::game('five-pillars', 'Five Pillars', 'Tap the five pillars in the order children usually learn them.', 'ISLAM QUIZ', 'sequence', 'surah', 'bg-[#edf6e4]', 2, ['style' => 'steps', 'bank' => 'pillars', 'note' => 'Shahadah, salah, zakat, fasting, then Hajj.']),
            self::game('prophet-stories', 'Prophet Stories', 'Read the clue and name the prophet.', 'ISLAM QUIZ', 'choice', 'book', 'bg-[#fde7f0]', 6, ['bank' => 'prophets']),
            self::game('quiz-race', 'Quiz Race', 'True or false? Every right answer moves your car forward.', 'ISLAM QUIZ', 'race', 'race', 'bg-[#fde7f0]', 8),
            self::game('manners-race', 'Manners Race', 'True or false? Good manners move your car forward.', 'ISLAM QUIZ', 'race', 'race', 'bg-[#fde7f0]', 8, ['bank' => 'manners']),
        ];
    }

    public static function formatTime(int $timeMs): string
    {
        $tenths = intdiv($timeMs, 100);
        $seconds = intdiv($tenths, 10);
        $fraction = $tenths % 10;
        if ($seconds < 60) {
            return $seconds.'.'.$fraction.'s';
        }
        $minutes = intdiv($seconds, 60);
        $remain = $seconds % 60;

        return $minutes.':'.str_pad((string) $remain, 2, '0', STR_PAD_LEFT);
    }

    public static function find(string $slug): ?array
    {
        foreach (self::all() as $game) {
            if ($game['slug'] === $slug) {
                return $game;
            }
        }

        return null;
    }

    public static function payload(string $slug): ?array
    {
        $game = self::find($slug);
        if (!$game) {
            return null;
        }

        return [
            'slug' => $game['slug'],
            'title' => $game['title'],
            'type' => $game['type'],
            'style' => $game['style'],
            'rounds' => $game['rounds'],
            'pairs' => $game['pairs'],
            'bankName' => $game['bank'],
            'bank' => self::bankFor($game),
        ];
    }

    private static function game(string $slug, string $title, string $blurb, string $category, string $type, string $art, string $tone, int $rounds, array $extra = []): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'blurb' => $blurb,
            'category' => $category,
            'type' => $type,
            'art' => $art,
            'tone' => $tone,
            'ink' => (bool) ($extra['ink'] ?? false),
            'rounds' => $rounds,
            'style' => $extra['style'] ?? ($type === 'sequence' ? 'steps' : null),
            'pairs' => $extra['pairs'] ?? null,
            'bank' => $extra['bank'] ?? null,
            'note' => $extra['note'] ?? null,
        ];
    }

    private static function bankFor(array $game): array
    {
        $bank = ['letters' => self::letters()];

        if ($game['type'] === 'join') {
            $bank['joins'] = self::joins();
        }
        if ($game['type'] === 'harakat' || $game['type'] === 'read') {
            $bank['marks'] = self::marks();
        }
        if ($game['bank'] === 'tanween') {
            $bank['tanween'] = self::tanween();
        }
        if ($game['type'] === 'read') {
            $bank['sounds'] = self::sounds();
        }
        if ($game['bank'] === 'madd') {
            $bank['madd'] = self::madd();
        }
        if ($game['bank'] === 'qalqalah') {
            $bank['qalqalah'] = self::qalqalah();
        }
        if ($game['bank'] === 'families') {
            $bank['families'] = self::families();
        }
        if ($game['bank'] === 'numbers') {
            $bank['numbers'] = self::numbers();
        }
        if ($game['bank'] === 'duas') {
            $bank['items'] = self::duas();
        }
        if ($game['bank'] === 'prophets') {
            $bank['items'] = self::prophets();
        }
        if ($game['bank'] === 'seerah') {
            $bank['items'] = self::seerah();
        }
        if ($game['bank'] === 'companions') {
            $bank['items'] = self::companions();
        }
        if ($game['bank'] === 'meanings') {
            $bank['items'] = self::meanings();
        }
        if ($game['type'] === 'race') {
            $bank['items'] = $game['bank'] === 'manners' ? self::manners() : self::race();
        }
        if ($game['bank'] === 'wudu') {
            $bank['sequences'] = [self::wudu(), self::wudu()];
        }
        if ($game['bank'] === 'salah') {
            $bank['sequences'] = [self::salah(), self::salah()];
        }
        if ($game['bank'] === 'surahs') {
            $surahs = self::surahs();
            $bank['sequences'] = [array_slice($surahs, 0, 5), array_slice($surahs, 5)];
        }
        if ($game['bank'] === 'months') {
            $months = self::months();
            $bank['sequences'] = [array_slice($months, 0, 6), array_slice($months, 6)];
        }
        if ($game['bank'] === 'prayers') {
            $prayers = self::prayers();
            $bank['sequences'] = [$prayers, $prayers];
        }
        if ($game['bank'] === 'pillars') {
            $pillars = self::pillars();
            $bank['sequences'] = [$pillars, $pillars];
        }
        if ($game['bank'] === 'seerah-steps') {
            $bank['sequences'] = self::seerahSteps();
        }

        return $bank;
    }

    /**
     * Noorani qaida order. Waw comes before heh.
     * Heavy is true only for the seven full-mouth letters: خ ص ض ط ظ غ ق.
     * Ra and lam change with the letter around them, so they stay out of Heavy or Light.
     */
    public static function letters(): array
    {
        return [
            ['id' => 'alif', 'glyph' => 'ا', 'name' => 'Alif', 'dots' => 0, 'heavy' => false, 'joins' => false],
            ['id' => 'ba', 'glyph' => 'ب', 'name' => 'Ba', 'dots' => 1, 'heavy' => false, 'joins' => true],
            ['id' => 'ta', 'glyph' => 'ت', 'name' => 'Ta', 'dots' => 2, 'heavy' => false, 'joins' => true],
            ['id' => 'tha', 'glyph' => 'ث', 'name' => 'Tha', 'dots' => 3, 'heavy' => false, 'joins' => true],
            ['id' => 'jeem', 'glyph' => 'ج', 'name' => 'Jeem', 'dots' => 1, 'heavy' => false, 'joins' => true],
            ['id' => 'hah', 'glyph' => 'ح', 'name' => 'Ha', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'kha', 'glyph' => 'خ', 'name' => 'Kha', 'dots' => 1, 'heavy' => true, 'joins' => true],
            ['id' => 'dal', 'glyph' => 'د', 'name' => 'Dal', 'dots' => 0, 'heavy' => false, 'joins' => false],
            ['id' => 'dhal', 'glyph' => 'ذ', 'name' => 'Dhal', 'dots' => 1, 'heavy' => false, 'joins' => false],
            ['id' => 'ra', 'glyph' => 'ر', 'name' => 'Ra', 'dots' => 0, 'heavy' => null, 'joins' => false],
            ['id' => 'zay', 'glyph' => 'ز', 'name' => 'Zay', 'dots' => 1, 'heavy' => false, 'joins' => false],
            ['id' => 'seen', 'glyph' => 'س', 'name' => 'Seen', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'sheen', 'glyph' => 'ش', 'name' => 'Sheen', 'dots' => 3, 'heavy' => false, 'joins' => true],
            ['id' => 'sad', 'glyph' => 'ص', 'name' => 'Sad', 'dots' => 0, 'heavy' => true, 'joins' => true],
            ['id' => 'dad', 'glyph' => 'ض', 'name' => 'Dad', 'dots' => 1, 'heavy' => true, 'joins' => true],
            ['id' => 'taw', 'glyph' => 'ط', 'name' => 'Taw', 'dots' => 0, 'heavy' => true, 'joins' => true],
            ['id' => 'zaw', 'glyph' => 'ظ', 'name' => 'Zaw', 'dots' => 1, 'heavy' => true, 'joins' => true],
            ['id' => 'ain', 'glyph' => 'ع', 'name' => 'Ain', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'ghain', 'glyph' => 'غ', 'name' => 'Ghain', 'dots' => 1, 'heavy' => true, 'joins' => true],
            ['id' => 'fa', 'glyph' => 'ف', 'name' => 'Fa', 'dots' => 1, 'heavy' => false, 'joins' => true],
            ['id' => 'qaf', 'glyph' => 'ق', 'name' => 'Qaf', 'dots' => 2, 'heavy' => true, 'joins' => true],
            ['id' => 'kaf', 'glyph' => 'ك', 'name' => 'Kaf', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'lam', 'glyph' => 'ل', 'name' => 'Lam', 'dots' => 0, 'heavy' => null, 'joins' => true],
            ['id' => 'meem', 'glyph' => 'م', 'name' => 'Meem', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'noon', 'glyph' => 'ن', 'name' => 'Noon', 'dots' => 1, 'heavy' => false, 'joins' => true],
            ['id' => 'waw', 'glyph' => 'و', 'name' => 'Waw', 'dots' => 0, 'heavy' => false, 'joins' => false],
            ['id' => 'heh', 'glyph' => 'ه', 'name' => 'Heh', 'dots' => 0, 'heavy' => false, 'joins' => true],
            ['id' => 'ya', 'glyph' => 'ي', 'name' => 'Ya', 'dots' => 2, 'heavy' => false, 'joins' => true],
        ];
    }

    private static function marks(): array
    {
        return [
            ['id' => 'zabar', 'name' => 'Zabar', 'mark' => 'َ', 'place' => 'above the letter'],
            ['id' => 'zer', 'name' => 'Zer', 'mark' => 'ِ', 'place' => 'below the letter'],
            ['id' => 'pesh', 'name' => 'Pesh', 'mark' => 'ُ', 'place' => 'above the letter'],
            ['id' => 'jazm', 'name' => 'Jazm', 'mark' => 'ْ', 'place' => 'above the letter'],
            ['id' => 'shadda', 'name' => 'Shadda', 'mark' => 'ّ', 'place' => 'above the letter'],
        ];
    }

    private static function sounds(): array
    {
        return [
            ['glyph' => 'ب', 'name' => 'Ba', 'sound' => 'b'],
            ['glyph' => 'ت', 'name' => 'Ta', 'sound' => 't'],
            ['glyph' => 'م', 'name' => 'Meem', 'sound' => 'm'],
            ['glyph' => 'ل', 'name' => 'Lam', 'sound' => 'l'],
            ['glyph' => 'ن', 'name' => 'Noon', 'sound' => 'n'],
            ['glyph' => 'س', 'name' => 'Seen', 'sound' => 's'],
        ];
    }

    private static function joins(): array
    {
        return [
            ['parts' => ['ب', 'ا'], 'joined' => 'با', 'decoys' => ['اب', 'تا']],
            ['parts' => ['م', 'ا'], 'joined' => 'ما', 'decoys' => ['ام', 'نا']],
            ['parts' => ['ل', 'ا'], 'joined' => 'لا', 'decoys' => ['ال', 'ما']],
            ['parts' => ['ن', 'و', 'ر'], 'joined' => 'نور', 'decoys' => ['رون', 'نوم']],
            ['parts' => ['ق', 'ل', 'م'], 'joined' => 'قلم', 'decoys' => ['لقم', 'مقل']],
            ['parts' => ['ع', 'ل', 'م'], 'joined' => 'علم', 'decoys' => ['لمع', 'عمل']],
            ['parts' => ['ك', 'ت', 'ب'], 'joined' => 'كتب', 'decoys' => ['بتك', 'تكب']],
            ['parts' => ['ب', 'س', 'م'], 'joined' => 'بسم', 'decoys' => ['سبم', 'مسب']],
        ];
    }

    private static function duas(): array
    {
        return [
            self::item('before-eat', 'Before you eat', 'بِسْمِ اللَّهِ', 'In the name of Allah.', 'Before eating, we begin with Bismillah.'),
            self::item('after-eat', 'After you eat', 'الْحَمْدُ لِلَّهِ الَّذِي أَطْعَمَنِي هَذَا وَرَزَقَنِيهِ', 'Praise be to Allah, who fed me this and provided it for me.', 'After eating, we thank Allah for the food.'),
            self::item('sleep', 'Before you sleep', 'بِاسْمِكَ اللَّهُمَّ أَمُوتُ وَأَحْيَا', 'In Your name, O Allah, I die and I live.', 'Before sleep, we say this dua.'),
            self::item('wake', 'When you wake', 'الْحَمْدُ لِلَّهِ الَّذِي أَحْيَانَا بَعْدَ مَا أَمَاتَنَا وَإِلَيْهِ النُّشُور', 'Praise be to Allah, who gave us life after death, and to Him is the return.', 'When we wake, we praise Allah for giving us life again.'),
            self::item('enter-bath', 'Entering the bathroom', 'اللَّهُمَّ إِنِّي أَعُوذُ بِكَ مِنَ الْخُبُثِ وَالْخَبَائِثِ', 'O Allah, I seek refuge in You from evil.', 'We ask Allah for protection before entering the bathroom.'),
            self::item('leave-bath', 'Leaving the bathroom', 'غُفْرَانَكَ', 'I ask Your forgiveness.', 'Leaving the bathroom, we say Ghufranaka.'),
            self::item('leave-home', 'Leaving the house', 'بِسْمِ اللَّهِ تَوَكَّلْتُ عَلَى اللَّهِ', 'In the name of Allah, I place my trust in Allah.', 'Leaving home, we go out in Allah\'s name and trust.'),
            self::item('masjid', 'Entering the masjid', 'اللَّهُمَّ افْتَحْ لِي أَبْوَابَ رَحْمَتِكَ', 'O Allah, open for me the doors of Your mercy.', 'Entering the masjid, we ask Allah to open the doors of mercy.'),
            self::item('sneeze', 'When you sneeze', 'الْحَمْدُ لِلَّهِ', 'Praise be to Allah.', 'After a sneeze, we say Alhamdulillah.'),
            self::item('enter-home', 'Entering the house', 'بِسْمِ اللَّهِ وَلَجْنَا، وَعَلَى اللَّهِ رَبِّنَا تَوَكَّلْنَا', 'In the name of Allah we enter, and upon Allah our Lord we rely.', 'Entering home, we mention Allah\'s name.'),
        ];
    }

    private static function prophets(): array
    {
        return [
            self::story('nuh', 'Nuh', 'Allah told him to build an ark. A flood came, and the believers were saved in it.', false),
            self::story('ibrahim', 'Ibrahim', 'His people worshiped idols. They threw him into a fire, and Allah made the fire cool and safe.', false),
            self::story('musa', 'Musa', 'Allah spoke to him and sent him to Firawn. A path opened through the sea for the believers.', false),
            self::story('yusuf', 'Yusuf', 'His brothers left him in a well. Allah later raised him to a high place in Egypt.', false),
            self::story('yunus', 'Yunus', 'A great fish swallowed him, and he called to Allah in the darkness.', false),
            self::story('sulayman', 'Sulayman', 'Allah gave him a kingdom. He understood the speech of birds, and the wind carried him.', false),
            self::story('ayyub', 'Ayyub', 'He became ill and lost what he had. He stayed patient and kept trusting Allah.', false),
            self::story('isa', 'Isa', 'He was born to Maryam with no father. As a baby, he said that he was a servant of Allah.', false),
            self::story('muhammad', 'Muhammad', 'He is the last messenger. The Quran was revealed to him, beginning in the cave of Hira in Makkah.', true),
            self::story('ismail', 'Ismail', 'He was the son of Ibrahim. He stayed in Makkah with his mother Hajar, and Zamzam sprang up for them.', false),
            self::story('dawud', 'Dawud', 'Allah gave him the Zabur. He was a king, and iron became soft in his hands.', false),
            self::story('yaqub', 'Yaqub', 'He was the father of Yusuf. He waited with patience until Allah brought his son back.', false),
        ];
    }

    private static function race(): array
    {
        return [
            self::fact('Muslims pray five times a day.', true, 'The five prayers are Fajr, Zuhr, Asr, Maghrib, and Isha.'),
            self::fact('The Quran has 114 surahs.', true, 'The Quran has 114 surahs.'),
            self::fact('Ramadan is the ninth Islamic month.', true, 'Ramadan is the ninth month. Muharram is the first.'),
            self::fact('Hajj is performed in Dhul Hijjah.', true, 'Hajj takes place in Dhul Hijjah.'),
            self::fact('The qibla is the Ka\'bah in Makkah.', true, 'We face the Ka\'bah in Makkah.'),
            self::fact('Wudu is made before salah.', true, 'We make wudu, then we stand for salah.'),
            self::fact('There are twelve months in the Islamic year.', true, 'The Hijri year has twelve months.'),
            self::fact('Al-Fatiha is the first surah of the Quran.', true, 'Al-Fatiha is first. An-Nas is last.'),
            self::fact('Eid al-Fitr comes after Ramadan.', true, 'Eid al-Fitr is the celebration after the fasting of Ramadan.'),
            self::fact('Sawm means fasting.', true, 'Sawm is fasting. Zakat is giving a set share of wealth.'),
            self::fact('Muslims pray three times a day.', false, 'Muslims pray five times a day.'),
            self::fact('The Quran has 30 surahs.', false, 'The Quran has 114 surahs. It is divided into 30 juz.'),
            self::fact('Ramadan is the first Islamic month.', false, 'Muharram is the first month. Ramadan is the ninth.'),
            self::fact('The qibla is Madinah.', false, 'The qibla is the Ka\'bah in Makkah.'),
            self::fact('An-Nas is the first surah.', false, 'Al-Fatiha is the first surah. An-Nas is the last.'),
            self::fact('Jumu\'ah is the Monday prayer.', false, 'Jumu\'ah is the Friday prayer.'),
        ];
    }

    public static function wudu(): array
    {
        return [
            self::step('hands', 'Wash the hands'),
            self::step('mouth', 'Rinse the mouth'),
            self::step('nose', 'Rinse the nose'),
            self::step('face', 'Wash the face'),
            self::step('arms', 'Wash the arms'),
            self::step('head', 'Wipe the head'),
            self::step('feet', 'Wash the feet'),
        ];
    }

    public static function salah(): array
    {
        return [
            self::step('takbir', 'Takbir', 'Allahu akbar'),
            self::step('fatiha', 'Al-Fatiha', 'Recite while standing'),
            self::step('ruku', 'Ruku', 'Bow'),
            self::step('sujud', 'Sujud', 'Forehead on the ground'),
            self::step('tashahhud', 'Tashahhud', 'The sitting dua'),
            self::step('salam', 'Salam', 'Assalamu alaikum'),
        ];
    }

    public static function surahs(): array
    {
        return [
            self::step('fil', 'Al-Fil', 'الفيل', 105),
            self::step('quraysh', 'Quraysh', 'قريش', 106),
            self::step('maun', 'Al-Ma\'un', 'الماعون', 107),
            self::step('kawthar', 'Al-Kawthar', 'الكوثر', 108),
            self::step('kafirun', 'Al-Kafirun', 'الكافرون', 109),
            self::step('nasr', 'An-Nasr', 'النصر', 110),
            self::step('masad', 'Al-Masad', 'المسد', 111),
            self::step('ikhlas', 'Al-Ikhlas', 'الإخلاص', 112),
            self::step('falaq', 'Al-Falaq', 'الفلق', 113),
            self::step('nas', 'An-Nas', 'الناس', 114),
        ];
    }

    public static function months(): array
    {
        return [
            self::step('muharram', 'Muharram', 'محرم'),
            self::step('safar', 'Safar', 'صفر'),
            self::step('rabi1', 'Rabi al-Awwal', 'ربيع الأول'),
            self::step('rabi2', 'Rabi al-Thani', 'ربيع الثاني'),
            self::step('jumada1', 'Jumada al-Ula', 'جمادى الأولى'),
            self::step('jumada2', 'Jumada al-Akhirah', 'جمادى الآخرة'),
            self::step('rajab', 'Rajab', 'رجب'),
            self::step('shaban', "Sha'ban", 'شعبان'),
            self::step('ramadan', 'Ramadan', 'رمضان'),
            self::step('shawwal', 'Shawwal', 'شوال'),
            self::step('qadah', "Dhul Qa'dah", 'ذو القعدة'),
            self::step('hijjah', 'Dhul Hijjah', 'ذو الحجة'),
        ];
    }

    public static function prayers(): array
    {
        return [
            self::step('fajr', 'Fajr', 'At dawn', null),
            self::step('zuhr', 'Zuhr', 'After midday'),
            self::step('asr', 'Asr', 'Afternoon'),
            self::step('maghrib', 'Maghrib', 'At sunset'),
            self::step('isha', 'Isha', 'At night'),
        ];
    }

    public static function pillars(): array
    {
        return [
            self::step('shahadah', 'Shahadah', 'The testimony of faith'),
            self::step('salah', 'Salah', 'Five prayers each day'),
            self::step('zakat', 'Zakat', 'A set share of wealth'),
            self::step('sawm', 'Sawm', 'Fasting in Ramadan'),
            self::step('hajj', 'Hajj', 'Pilgrimage to Makkah'),
        ];
    }

    public static function seerahSteps(): array
    {
        return [
            [
                self::step('born', 'Born in Makkah', 'The city of his birth'),
                self::step('halimah', 'Nursed by Halimah', 'She cared for him as a baby'),
                self::step('hira', 'Revelation in Hira', 'The first words of the Quran'),
            ],
            [
                self::step('thawr', 'Hid with Abu Bakr', 'In the cave of Thawr'),
                self::step('quba', 'Stopped at Quba', 'He built a masjid here'),
                self::step('madinah', 'Entered Madinah', 'The city of the Hijrah'),
            ],
        ];
    }

    private static function families(): array
    {
        return [
            ['id' => 'ba', 'ids' => ['ba', 'ta', 'tha']],
            ['id' => 'jeem', 'ids' => ['jeem', 'hah', 'kha']],
            ['id' => 'dal', 'ids' => ['dal', 'dhal']],
            ['id' => 'ra', 'ids' => ['ra', 'zay']],
            ['id' => 'seen', 'ids' => ['seen', 'sheen']],
            ['id' => 'sad', 'ids' => ['sad', 'dad']],
            ['id' => 'taw', 'ids' => ['taw', 'zaw']],
            ['id' => 'ain', 'ids' => ['ain', 'ghain']],
            ['id' => 'fa', 'ids' => ['fa', 'qaf']],
        ];
    }

    private static function numbers(): array
    {
        return [
            ['id' => 'one', 'glyph' => '١', 'name' => 'One'],
            ['id' => 'two', 'glyph' => '٢', 'name' => 'Two'],
            ['id' => 'three', 'glyph' => '٣', 'name' => 'Three'],
            ['id' => 'four', 'glyph' => '٤', 'name' => 'Four'],
            ['id' => 'five', 'glyph' => '٥', 'name' => 'Five'],
            ['id' => 'six', 'glyph' => '٦', 'name' => 'Six'],
            ['id' => 'seven', 'glyph' => '٧', 'name' => 'Seven'],
            ['id' => 'eight', 'glyph' => '٨', 'name' => 'Eight'],
            ['id' => 'nine', 'glyph' => '٩', 'name' => 'Nine'],
            ['id' => 'ten', 'glyph' => '١٠', 'name' => 'Ten'],
        ];
    }

    private static function madd(): array
    {
        return [
            self::length('ba-a', 'بَ', 'Ba', false, 'Ba is short. Zabar alone is one short sound.'),
            self::length('ba-aa', 'بَا', 'Baa', true, 'Baa is long. Alif stretches the zabar.'),
            self::length('bi', 'بِ', 'Bi', false, 'Bi is short. Zer alone is one short sound.'),
            self::length('bee', 'بِي', 'Bee', true, 'Bee is long. Ya stretches the zer.'),
            self::length('bu', 'بُ', 'Bu', false, 'Bu is short. Pesh alone is one short sound.'),
            self::length('boo', 'بُو', 'Boo', true, 'Boo is long. Waw stretches the pesh.'),
            self::length('ma', 'مَ', 'Ma', false, 'Ma is short. Zabar alone is one short sound.'),
            self::length('maa', 'مَا', 'Maa', true, 'Maa is long. Alif stretches the zabar.'),
            self::length('si', 'سِ', 'Si', false, 'Si is short. Zer alone is one short sound.'),
            self::length('see', 'سِي', 'See', true, 'See is long. Ya stretches the zer.'),
            self::length('nu', 'نُ', 'Nu', false, 'Nu is short. Pesh alone is one short sound.'),
            self::length('noo', 'نُو', 'Noo', true, 'Noo is long. Waw stretches the pesh.'),
        ];
    }

    private static function qalqalah(): array
    {
        $bounce = 'The letters that bounce are Qaf, Taw, Ba, Jeem, and Dal.';

        return [
            self::bounce('qaf', 'قْ', 'Qaf', true, 'Qaf bounces when it is quiet. '.$bounce),
            self::bounce('taw', 'طْ', 'Taw', true, 'Taw bounces when it is quiet. '.$bounce),
            self::bounce('ba', 'بْ', 'Ba', true, 'Ba bounces when it is quiet. '.$bounce),
            self::bounce('jeem', 'جْ', 'Jeem', true, 'Jeem bounces when it is quiet. '.$bounce),
            self::bounce('dal', 'دْ', 'Dal', true, 'Dal bounces when it is quiet. '.$bounce),
            self::bounce('seen', 'سْ', 'Seen', false, 'Seen stays quiet. '.$bounce),
            self::bounce('meem', 'مْ', 'Meem', false, 'Meem stays quiet. '.$bounce),
            self::bounce('noon', 'نْ', 'Noon', false, 'Noon stays quiet. '.$bounce),
            self::bounce('lam', 'لْ', 'Lam', false, 'Lam stays quiet. '.$bounce),
            self::bounce('kha', 'خْ', 'Kha', false, 'Kha stays quiet. '.$bounce),
            self::bounce('fa', 'فْ', 'Fa', false, 'Fa stays quiet. '.$bounce),
            self::bounce('ain', 'عْ', 'Ain', false, 'Ain stays quiet. '.$bounce),
        ];
    }

    private static function tanween(): array
    {
        return [
            ['id' => 'an', 'name' => 'An', 'mark' => 'ً', 'why' => 'An is two zabar above the letter. It adds the sound n.'],
            ['id' => 'in', 'name' => 'In', 'mark' => 'ٍ', 'why' => 'In is two zer below the letter. It adds the sound n.'],
            ['id' => 'un', 'name' => 'Un', 'mark' => 'ٌ', 'why' => 'Un is two pesh above the letter. It adds the sound n.'],
        ];
    }

    private static function seerah(): array
    {
        return [
            self::item('hira', 'The first words of the Quran came down in this cave.', 'غار حراء', 'Cave of Hira', 'The Prophet, peace and blessings be upon him, received the first revelation in the cave of Hira.'),
            self::item('makkah', 'He was born in this city.', 'مكة', 'Makkah', 'The Prophet, peace and blessings be upon him, was born in Makkah.'),
            self::item('elephant', 'He was born in the year an army came to Makkah with an elephant.', 'عام الفيل', 'Year of the Elephant', 'The Prophet, peace and blessings be upon him, was born in the Year of the Elephant.'),
            self::item('thawr', 'He hid in this cave with Abu Bakr during the Hijrah.', 'غار ثور', 'Cave of Thawr', 'The Prophet, peace and blessings be upon him, hid with Abu Bakr in the cave of Thawr on the way to Madinah.'),
            self::item('quba', 'He built the first masjid here, just before Madinah.', 'قباء', 'Quba', 'The Prophet, peace and blessings be upon him, built the first masjid at Quba.'),
            self::item('madinah', 'He settled in this city after leaving Makkah.', 'المدينة', 'Madinah', 'The Prophet, peace and blessings be upon him, made the Hijrah to Madinah.'),
            self::item('taif', 'The people of this town turned him away, and he asked Allah to guide them.', 'الطائف', "Ta'if", 'In Ta\'if, the Prophet, peace and blessings be upon him, asked Allah to guide the people who turned him away.'),
            self::item('nabawi', 'This is the masjid he built where he settled.', 'المسجد النبوي', 'Masjid an-Nabawi', 'The Prophet, peace and blessings be upon him, built Masjid an-Nabawi in Madinah.'),
        ];
    }

    private static function companions(): array
    {
        return [
            self::item('aminah', 'She was his mother.', 'آمنة', 'Aminah', 'Aminah was the mother of the Prophet, peace and blessings be upon him.'),
            self::item('halimah', 'She nursed him in the desert when he was a baby.', 'حليمة', 'Halimah', 'Halimah nursed the Prophet, peace and blessings be upon him, when he was a baby.'),
            self::item('muttalib', 'His grandfather cared for him when he was a boy.', 'عبد المطلب', 'Abdul Muttalib', 'Abdul Muttalib was the grandfather of the Prophet, peace and blessings be upon him, and cared for him as a boy.'),
            self::item('khadijah', 'She was his wife, and the first person to believe him.', 'خديجة', 'Khadijah', 'Khadijah, may Allah be pleased with her, was the wife of the Prophet, peace and blessings be upon him, and the first to believe him.'),
            self::item('abu-bakr', 'He traveled with him and hid in the cave on the way to Madinah.', 'أبو بكر', 'Abu Bakr', 'Abu Bakr, may Allah be pleased with him, traveled with the Prophet, peace and blessings be upon him, and hid with him in the cave.'),
            self::item('ali', 'He was his young cousin, and one of the first to believe.', 'علي', 'Ali', 'Ali, may Allah be pleased with him, was a young cousin of the Prophet, peace and blessings be upon him, and one of the first to believe.'),
            self::item('bilal', 'He called the Muslims to prayer.', 'بلال', 'Bilal', 'Bilal, may Allah be pleased with him, called the adhan.'),
            self::item('anas', 'He was a boy in Madinah who served him.', 'أنس', 'Anas', 'Anas, may Allah be pleased with him, served the Prophet, peace and blessings be upon him, in Madinah when he was a boy.'),
        ];
    }

    private static function meanings(): array
    {
        return [
            self::item('fatiha', 'What does Al-Fatiha mean?', 'الفاتحة', 'The Opening', 'Al-Fatiha means the Opening. It is the first surah.'),
            self::item('fil', 'What does Al-Fil mean?', 'الفيل', 'The Elephant', 'Al-Fil means the Elephant.'),
            self::item('quraysh', 'What does Quraysh mean?', 'قريش', 'The people of Quraysh', 'Quraysh is the name of the people of Makkah.'),
            self::item('maun', 'What does Al-Ma\'un mean?', 'الماعون', 'Small kindnesses', 'Al-Ma\'un means the small kindnesses people share.'),
            self::item('kawthar', 'What does Al-Kawthar mean?', 'الكوثر', 'Abundance', 'Al-Kawthar means abundance.'),
            self::item('kafirun', 'What does Al-Kafirun mean?', 'الكافرون', 'The Disbelievers', 'Al-Kafirun means the Disbelievers.'),
            self::item('nasr', 'What does An-Nasr mean?', 'النصر', 'The Help', 'An-Nasr means the help of Allah.'),
            self::item('masad', 'What does Al-Masad mean?', 'المسد', 'Palm fiber', 'Al-Masad means palm fiber.'),
            self::item('ikhlas', 'What does Al-Ikhlas mean?', 'الإخلاص', 'Sincerity', 'Al-Ikhlas means sincerity.'),
            self::item('falaq', 'What does Al-Falaq mean?', 'الفلق', 'The Daybreak', 'Al-Falaq means the Daybreak.'),
            self::item('nas', 'What does An-Nas mean?', 'الناس', 'Mankind', 'An-Nas means mankind.'),
        ];
    }

    private static function manners(): array
    {
        return [
            self::fact('We eat with the right hand.', true, 'We eat and drink with the right hand.'),
            self::fact('We say salam when we meet a Muslim.', true, 'Salam is the greeting of a Muslim.'),
            self::fact('We begin eating with Bismillah.', true, 'Before eating, we begin with Bismillah.'),
            self::fact('We say Alhamdulillah after a sneeze.', true, 'After a sneeze, we say Alhamdulillah.'),
            self::fact('We speak gently to our parents.', true, 'We speak kindly to our parents.'),
            self::fact('We enter the masjid with the right foot.', true, 'We step into the masjid with the right foot.'),
            self::fact('We share food with someone who needs it.', true, 'Sharing food is a good manner.'),
            self::fact('We waste food on purpose.', false, 'We do not waste what Allah provides.'),
            self::fact('We laugh when someone is hurt.', false, 'We do not laugh at a person\'s pain.'),
            self::fact('We enter the bathroom with the right foot.', false, 'We enter the bathroom with the left foot.'),
            self::fact('We say unkind words when we are angry.', false, 'Anger is not a reason to speak unkindly.'),
            self::fact('We stand for salah without wudu.', false, 'We make wudu, then we stand for salah.'),
        ];
    }

    private static function length(string $id, string $glyph, string $name, bool $long, string $why): array
    {
        return compact('id', 'glyph', 'name', 'long', 'why');
    }

    private static function bounce(string $id, string $glyph, string $name, bool $bounce, string $why): array
    {
        return compact('id', 'glyph', 'name', 'bounce', 'why');
    }

    private static function item(string $id, string $prompt, string $arabic, string $english, string $why): array
    {
        return compact('id', 'prompt', 'arabic', 'english', 'why');
    }

    private static function story(string $id, string $name, string $clue, bool $lastMessenger): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'prompt' => $clue,
            'honorific' => $lastMessenger ? 'peace and blessings be upon him' : 'peace be upon him',
            'why' => $name.' — '.($lastMessenger ? 'peace and blessings be upon him. ' : 'peace be upon him. ').$clue,
        ];
    }

    private static function fact(string $prompt, bool $answer, string $why): array
    {
        return [
            'id' => substr(sha1($prompt), 0, 8),
            'prompt' => $prompt,
            'answer' => $answer,
            'why' => $why,
        ];
    }

    private static function step(string $id, string $name, ?string $hint = null, ?int $number = null): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'hint' => $hint,
            'number' => $number,
        ];
    }
}
