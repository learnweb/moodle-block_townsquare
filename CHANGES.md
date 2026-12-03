CHANGELOG
=========
[v5.3-r1 (2026-12-02)](https://github.com/learnweb/moodle-block_townsquare/releases/tag/v5.3-r1)
---------------------
With this release, Town Square was redesigned from the ground up.
The user interface was modernized, the backend rebuilt, and a new extension system replaced the subplugins: other plugins
can now show their posts and deadlines in Town Square with a Moodle hook.

> **Using `local_townsquaresupport`?** Town Square doesn't use it anymore. After the upgrade, uninstall it together
> with its subplugins in _Site administration > Plugins > Plugins overview_. Plugins that support the new hook show
> their posts and deadlines without any additional plugin.

**New features and improvements:**

- New look: one list with tabs (all, deadlines, posts), a filter bar for courses and time spans, the activity icons of
  Moodle, and collapsible day headers with the number of entries ([#48](https://github.com/learnweb/moodle-block_townsquare/pull/48))
- Deadlines: the deadlines tab starts with today and shows past deadlines in a section of their own. Times close to now
  are shown as "in 2 hours" or "5 minutes ago", all times in the time zone of the user ([#48](https://github.com/learnweb/moodle-block_townsquare/pull/48))
- Refresh: the refresh button keeps the filters, the scroll position and the collapsed days ([#48](https://github.com/learnweb/moodle-block_townsquare/pull/48))
- Expected completions are shown for all activities, including those of other plugins
- The deadlines of BigBlueButton are shown. Town Square now uses the list of core activities of Moodle, so it does not
  need to be updated when Moodle adds or removes an activity
- The color settings were removed. Town Square uses the colors of the theme ([#48](https://github.com/learnweb/moodle-block_townsquare/pull/48))

**New extension system:**

Before, other plugins were connected through `local_townsquaresupport` and one subplugin for every supported plugin.
Each of them was a repository of its own that had to be maintained, installed and updated with every Moodle version.

Town Square now defines the hook `\block_townsquare\hook\extend_content`. A plugin that wants to show its posts and
deadlines registers a callback in its own `db/hooks.php` and adds typed post and deadline items. If Town Square is not
installed, the callback is never called, so neither plugin depends on the other. The plugin itself decides what it adds
and who can see it; Town Square checks again that the activity is visible to the user.

**Refactoring of the backend:**

The old backend collected all entries in one class, passed them on as untyped objects and built the output from them in
several steps. The new backend is split by task:

- Typed items (`post_item`, `deadline_item`) are the contract for everything that is shown
- Sources collect the content of Moodle itself (calendar deadlines and forum posts) in the same way as the hook callbacks
  of other plugins
- The `items` service collects, checks and caches the items; the `usersettings` service saves the filters of the users
- Output classes prepare the data for the templates
- REST routes replace the external functions. They only check the login and the sesskey and call the services

**Bug fixes:**

- Forum posts respect separate groups, Q&A forums, the display period of discussions and deleted posts. Town Square now
  asks the forum itself whether a user can see a post
- The time filter works with saved settings, and the filters are kept after a refresh ([#48](https://github.com/learnweb/moodle-block_townsquare/pull/48))
- The refresh button and the collapsing of day groups work again

---

v5.2-r2 (2026-10-08)
------------------
- Fix external classes: remove old class, cleanup

v5.2-r1 (2026-04-07)
------------------
Townsquare had little changes since the last release, mostly small UI improvements and code restructures:
- new: use caches to decrease DB calls ([#42](https://github.com/learnweb/moodle-block_townsquare/pull/42))
- code restructure: move external functions to own classes ([#37](https://github.com/learnweb/moodle-block_townsquare/pull/37))
  and create a javascript locallib ([#37](https://github.com/learnweb/moodle-block_townsquare/pull/39))
- improve UI ([#38](https://github.com/learnweb/moodle-block_townsquare/pull/38), [#42](https://github.com/learnweb/moodle-block_townsquare/pull/42),
  [#43](https://github.com/learnweb/moodle-block_townsquare/pull/43))

v5.1-r3 (2026-03-01)
------------------
- Fixes for moodle.org code prechecks

v5.1-r2 (2026-02-27)
------------------
- New: structure letters in group sorted by dates ([#29](https://github.com/learnweb/moodle-block_townsquare/pull/29), [#34](https://github.com/learnweb/moodle-block_townsquare/pull/34))


v5.1-r1 (2025-11-29)
------------------
- Course filter settings can be saved for future use ([#25](https://github.com/learnweb/moodle-block_townsquare/pull/25))

v5.0-r3 (2025-10-03)
------------------
- Change function call of the local support plugin

v5.0-r2 (2025-09-24)
------------------
- Implement changes needed to publish townsquare on moodle.org


v5.0-r1 (2025-07-31)
------------------
- Update for Moodle 5.0
- Update UI with new bootstrap classes, keep old-UI compatibility for older Moodle versions
- Improve height of post letter
- Improve language strings in sidepanel
