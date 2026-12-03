Changelog
=========

2.0.0 (Unreleased)
------------------
- Enh: Compatibility with HumHub 1.20: the banner is placed above the new top bars (the second top bar's height follows `--hh-topbar-height`), sizes in rem (the default banner height `2.5rem` is unchanged at the default font size), the configuration page uses a content card, the close button has an accessible label
- Chg: Minimum HumHub version is 1.20
- Enh: The text of a long banner does not scroll when the user or the system asks for reduced motion (HumHub 1.20 appearance setting)

1.3.2 (December 1, 2026)
------------------------
- Fix: Banner content saved by non-system administrators (with the "Manage settings" permission) is now purified (scripts and event handlers are removed), also for logged-out visitors. The content is purified when it is saved: a banner saved by a non-system administrator before this update is only cleaned when it is edited again, so system administrators should check the banners and save them again
- Fix: Reviewed French, German, Spanish, Portuguese, Brazilian Portuguese, Italian and Dutch translations (wrong meanings, HumHub terminology, consistent wording and form of address); Traditional Chinese is now actually in Traditional Chinese and Norwegian Nynorsk in Nynorsk (they were copies of Simplified Chinese and Bokmål)

1.3.1 (September 4, 2026)
------------------
- Fix #12: Once closed, the banner stays hidden for the rest of the session
- Fix #13: When the text is too long and scrolling, banner lacks close button

1.3.0 (July 16, 2026)
------------------
- Fix: Compatibility with HumHub 1.19

1.2.1 (December 8, 2025)
--------------------
- Enh #4: Allow `<script>` tag for system administrators 

1.2.0 (August 31, 2025)
--------------------
- Enh: Migration to Bootstrap 5 for HumHub 1.18

1.1.1 (April 7, 2025)
--------------------
- Fix: Space menu on Enterprise theme

1.1.0 (March 29, 2025)
--------------------
- Enh: Add a content field for visitors
- Chg: CSS variables: `--banner-height` -> `--hh-banner-height`, `--banner-font-color` -> `--hh-banner-font-color` and `--banner-bg-color` -> `--hh-banner-bg-color`

1.0.2 (March 24, 2025)
--------------------
- Fix #2: Wrong links to the GitHub repository
- Fix #1: Long text on small screen: make an automatic horizontal scroll

1.0.1 (March 21, 2025)
--------------------
- Fix: Display the banner to logged-in users only

1.0 (March 5, 2025)
--------------------
- Enh: Initial release
