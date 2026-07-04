# Plan: Improve php-ai-text-sanitizer

Based on a review of `ai-text-sanitizer` (JS) and `Text-Stealth-Watermark-Cleaner-Detector` (Python), here is a prioritized plan to enhance `php-ai-text-sanitizer`.

## 1. Feature: Emoji Preservation (`keep_emoji`)
**Problem:** Currently, enabling `remove_zero_width` or `remove_variation_selectors` will unconditionally strip Zero-Width Joiners (`U+200D`) and Variation Selectors (e.g., `U+FE0F`). This breaks composite emojis (e.g., 👨‍👩‍👧‍👦, 🏳️‍🌈).
**Solution:**
- Add a new configuration option `keep_emoji => true` (on by default).
- Update the regex replacement logic to ignore ZWJ and Variation Selectors when they are part of a valid emoji sequence. This can be done by temporarily extracting emojis before sanitization, or by using a negative lookahead/lookbehind in the regex.

## 2. Feature: AI Citation & Model Artifact Stripping
**Problem:** ChatGPT and other models often leave inline citations or bounded model artifacts in copied text, such as `(oaicite:5){index=5}` or `【13†source】`.
**Solution:**
- Add an option `remove_citations` (default `true` or `false`).
- Implement regex patterns to detect and strip common AI citation formats.
  - Pattern for OpenAI citations: `/\(oaicite:\d+\)\{index=\d+\}/`
  - Pattern for bounded annotations: `/【.*?】/u`

## 3. Feature: Homoglyph Normalization
**Problem:** Text can be subtly watermarked by replacing standard ASCII characters with visually identical homoglyphs (e.g., Cyrillic 'а' instead of Latin 'a').
**Solution:**
- Add an option `normalize_homoglyphs` or `use_nfkc`.
- Utilize PHP's `Normalizer::normalize($text, Normalizer::FORM_KC)` to normalize compatibility characters and homoglyphs.
- Consider adding detection logic that flags mixed scripts within a single word (e.g., a Latin word containing a single Cyrillic character).

## 4. Feature: Enhanced Detection Reporting
**Problem:** The current detector reports raw character counts but doesn't interpret higher-level patterns (like the JS and Python libraries do).
**Solution:**
- Add higher-level heuristic warnings (e.g., "Potential Homoglyph Watermark", "Excessive Zero-Width Characters").
- Provide aggregated statistics in the report summary to match the JS library (e.g., `removedInvisible`, `removedCitations`, `prettified`, `collapsedSpaces`).

## 5. Next Steps for Implementation
- [ ] Implement `keep_emoji` logic and add comprehensive tests using composite emojis.
- [ ] Implement `remove_citations` regex and add tests.
- [ ] Implement NFKC normalization option (`normalize_homoglyphs`).
- [ ] Update `README.md` to document the new features and options.
