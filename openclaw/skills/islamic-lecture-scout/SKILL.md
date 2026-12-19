---
name: islamic-lecture-scout
description: "Scout official Islamic lecture channels and return a reviewable lecture list. Use when the user asks to find, scout, or review lectures from the Eternal Echo scholar roster, including /islamic-lecture-scout, scout Islamic lectures, Wisdom seekers, Dr Asif Hirani, Anwar al-Tafsir, Nouman Ali Khan, Dr Israr, Maududi, Atif Ahmed, or Sahil Adeem."
---

# Islamic lecture scout

Find candidate lectures from official scholar channels and return a review list. This skill is review-only.

When this skill matches, read this file first and follow it exactly. Do not do a generic YouTube search.

## Hard rules

- Search only the official channels listed below.
- Unlisted videos are out of scope for this public channel scout. Send those URLs to `unlisted-lecture-scout`.
- Prefer full tafsir, seerah, and educational lectures.
- Skip Shorts, debates, politics, heated interviews, and unofficial reuploads.
- Verify each URL is live and from the official channel before keeping it. Use YouTube oEmbed `author_name` / `author_url` when possible.
- Never download videos.
- Never invent URLs or titles. If a title cannot be verified, skip the item.
- Never auto-publish lectures into the Laravel app.
- Never present later commentary as Maulana Maududi speaking.
- For Sahil Adeem, keep Quran and education talks only.
- For Dr. Asif Hirani, keep IANT Masjid and ICNA Dallas uploads only. Skip third-party channels such as Youth Matters.

## Optional args

- Speaker name, for example `Dr Asif Hirani` or `Nouman Ali Khan`
- Language: `en` or `ur`
- `new`: show only lectures not already in the last report

Name mapping:

- mododi = Maulana Abul Ala Maududi
- numan ali khan = Nouman Ali Khan
- atif = Shaykh Atif Ahmed
- shail adeem = Sahil Adeem
- Dr Asif of Anwar ut Tafseer = Dr. Asif Hirani of Anwar al-Tafsir
- wisdom seerer / wisdom seeker = Wisdom seekers

## Official roster

Urdu and bilingual:

- Wisdom seekers: official Asloob ul Hayat channel `https://www.youtube.com/channel/UCncR7GkMuJxzSfqbJ9o6nEw` (`@WisdomSeeker_s`). Prefer Quran, Hadith, seerah, and educational lectures. Skip freelance, hackathon, and product-walkthrough videos.
- Dr. Israr Ahmed: Tanzeem-e-Islami `https://www.youtube.com/@TanzeemeIslamiTV`. The historic Bayan Ul Quran channel may be unavailable; use official Tanzeem-e-Islami uploads of Bayan-ul-Quran. Also `https://www.drisrar.com/`.
- Maulana Abul Ala Maududi: original video is scarce. Use rare original footage only when it is clearly Maududi speaking. Otherwise use clearly labeled later educational videos from Read Maududi `https://www.youtube.com/c/SyedMaududiOnline`.
- Shaykh Atif Ahmed: `https://www.youtube.com/c/ShaykhAtifAhmedOfficial`
- Sahil Adeem: `https://www.youtube.com/c/SahilAdeem` and `https://www.youtube.com/@sahiladeempodcast`
- Maulana Tariq Jameel: `https://www.youtube.com/c/tariqjamilofficial`

English:

- Nouman Ali Khan: official Bayyinah only `https://www.youtube.com/@bayyinah`
- Mufti Menk: `https://www.youtube.com/@muftimenkofficial`
- Yasir Qadhi: `https://www.youtube.com/YasirQadhi`
- Omar Suleiman: `https://www.youtube.com/c/OmarSuleimanOfficial` and `https://www.youtube.com/c/YaqeenInstituteforIslamicResearch`. Prefer seerah, Quran, and character lectures.
- Hamza Yusuf: `https://www.youtube.com/@SandalaMediaCenter` and `https://www.youtube.com/user/Zaytuna`. Prefer Quran, spirituality, and foundational talks.
- Abdul Nasir Jangda: `https://www.youtube.com/user/QalamInstitute`. Prefer seerah and tafsir.
- Assim Al-Hakeem: `https://www.youtube.com/@assimalhakeem`. Prefer full lectures over short Q&A clips.
- Bilal Philips: `https://www.youtube.com/@aabphilips` and `https://bilalphilips.com/`. Prefer tawheed, seerah, and worship.
- Yasmin Mogahed: `https://www.youtube.com/user/YasminMogahedOnline`. Prefer spirituality, heart, and hardship lectures.
- Dr. Asif Hirani / Anwar al-Tafsir: `https://anwaraltafsir.com/`, IANT Masjid `https://www.youtube.com/@IANTMasjid`, and ICNA Dallas `https://www.youtube.com/channel/UC7HuLNKuOjhGH94nc-DbFlg`. Prefer full tafsir and seerah lectures over 2-minute Ayah of the Night clips.

## Workflow

1. Read this skill file, then read the last report at `islamic-lecture-scout/latest-report.md` in this workspace if it exists.
2. Search the official channels for the requested speaker, language, or the full roster.
3. Open each candidate URL. Keep it only if it is live and the channel matches the official roster.
4. Drop Shorts, debates, politics, unofficial reuploads, unlabeled Maududi commentary, and unverified titles.
5. Group the review list by speaker. For each item include title, URL, language, topic (`tafsir`, `seerah`, `motivation`, `dawah`, or `education`), and why it was kept or skipped.
6. Write the latest report to `islamic-lecture-scout/latest-report.md` so the weekly job can compare against it.
7. If the user passed `new`, omit lectures already present in the previous report.
8. Return the review list in the output shape below. Do not publish anything into the app.

## Output shape

```markdown
# Islamic lecture scout report
Date: YYYY-MM-DD

## Speaker name
- KEEP | Title | URL | language | topic | why kept
- SKIP | Title | URL | language | topic | why skipped
```
