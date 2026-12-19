---
name: unlisted-lecture-scout
description: "Review unlisted YouTube lecture URLs for the Eternal Echo lecture library. Use when the user asks to scout, verify, or automate unlisted videos, unlisted lectures, or /unlisted-lecture-scout."
---

# Unlisted lecture scout

Review unlisted YouTube lecture URLs and return a review list. This skill is review-only.

Unlisted videos do not appear in channel search, the public Videos tab, or the weekly public lecture scout. They can still be watched and embedded when someone has the direct link. This skill only processes URLs that were supplied. It does not search for unlisted videos.

When this skill matches, read this file first and follow it exactly.

## Hard rules

- Process only YouTube URLs from the user message or from `unlisted-lecture-scout/inbox.md`.
- Do not search YouTube, Google, or channel pages looking for unlisted videos.
- Do not use a YouTube API key, cookies, or a signed-in account to list private or unlisted uploads.
- Verify each URL with YouTube oEmbed: `https://www.youtube.com/oembed?url=VIDEO_URL&format=json`.
- Keep a URL only when oEmbed succeeds and `author_name` / `author_url` match an official channel in `skills/islamic-lecture-scout/SKILL.md`.
- Mark the item as unlisted when the watch page or oEmbed shows it is available by direct link. If oEmbed fails, skip it as unavailable, private, or deleted.
- Skip Shorts, debates, politics, heated interviews, unofficial reuploads, and videos whose title cannot be verified.
- Never download videos.
- Never invent URLs, titles, channel names, or surah tags.
- Tag a surah only when the verified title clearly names that surah. Leave ayah blank unless the title clearly names one ayah.
- Never auto-publish lectures into the Laravel app.
- Never present later commentary as Maulana Maududi speaking.
- For Sahil Adeem, keep Quran and education talks only.
- For Dr. Asif Hirani, keep IANT Masjid and ICNA Dallas uploads only.

## Optional args

- One or more YouTube URLs
- Speaker name, for the same name mapping as `islamic-lecture-scout`
- `new`: show only URLs not already in the last unlisted report

## Workflow

1. Read this skill file, then read `skills/islamic-lecture-scout/SKILL.md` for the official roster and skip rules.
2. Collect URLs from the user message and from `unlisted-lecture-scout/inbox.md` in this workspace. Create the inbox file if it is missing.
3. If no URLs are present, write a short report that the inbox is empty and stop. Do not search for replacements.
4. Read the last report at `unlisted-lecture-scout/latest-report.md` if it exists.
5. For each URL, call YouTube oEmbed. Keep the item only if the video is live and the channel is on the official roster.
6. Group the review list by speaker. For each item include title, URL, language, topic (`tafsir`, `seerah`, `motivation`, `dawah`, or `education`), optional surah/ayah, and why it was kept or skipped.
7. Write the latest report to `unlisted-lecture-scout/latest-report.md`.
8. If the user passed `new`, omit URLs already present in the previous report.
9. Return the review list in the output shape below. Do not publish anything into the app.

## Output shape

```markdown
# Unlisted lecture scout report
Date: YYYY-MM-DD
Source: inbox and/or pasted URLs

## Speaker name
- KEEP | Title | URL | language | topic | surah/ayah or none | unlisted | why kept
- SKIP | Title or URL | URL | language | topic | why skipped
```
