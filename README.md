<h1 align="center">
  <img src="pix/icon.png" alt="" width="120"><br>
  Town Square
</h1>

<p align="center">
  <img src="https://img.shields.io/badge/Moodle-5.1%E2%80%935.3-f98012" alt="Moodle 5.1–5.3">
  <a href="https://github.com/learnweb/moodle-block_townsquare/releases/latest"><img src="https://img.shields.io/github/v/release/learnweb/moodle-block_townsquare" alt="Latest release"></a>
</p>

**Everything that is going on in your courses, on one page.** Town Square is a block for the Moodle dashboard that
collects the deadlines and the new forum posts of all courses in one list, sorted by day.

<!-- Image: the block on the dashboard. Tabs "All · Deadlines · Posts", the day header "Today", a few deadlines with
activity icons, a forum post with avatar and a shortened message, the day header "Tomorrow" below. -->

---

## Why Town Square?

Students are enrolled in many courses at once. To find out what is due and what was discussed, they click through
every course, or they miss it. Town Square brings it all to the dashboard.

### Everything in one place

Deadlines and forum posts of all courses appear in one list, grouped by day. One look at the dashboard shows what is
going on, without opening a single course.

### Plan your week

The deadlines tab shows what is due today and in the next days, in the order it is due: assignments, quizzes,
workshops, and the dates by which activities should be completed.

### Keep up with discussions

The posts tab shows the new posts of all forums: who wrote what in which discussion, with a short preview and a link
to the discussion. Private replies are only shown to the people involved.

### Your courses, your time span

Every user decides what they see: all courses or only some of them, the next two days or the whole month. The filters
can be saved, so they are set again at the next visit.

### Open for other plugins

Town Square supports all core activities of Moodle out of the box. Activity plugins that you install in addition,
like a different kind of forum, can support Town Square as well: they add their own posts and deadlines to the list.

---

## Features

- **Deadlines** of the activities that come with Moodle, e.g. due dates of assignments, the closing of quizzes and the phases of
  workshops
- **Expected completion dates** of all activities, also of activities from other plugins
- **Forum posts**, including private replies for the people involved
- **Posts and deadlines of additional activity plugins** that support Town Square
- **Grouped deadlines** of the same activity type in the same course at the same time
- **Filters** for the type (deadlines or posts), the courses and the time span, saved per user
- **Times in the user's time zone**, times within a day as "in 2 hours" or "5 minutes ago"
- **Refresh button** that loads the latest posts and deadlines into the list
- **Accessible** with the keyboard and screen readers
- **Privacy API** for the saved filters of the users

---

## Installation

Install the plugin from the [Moodle plugins directory](https://moodle.org/plugins/block_townsquare), or clone this
repository into `{your/moodle/dirroot}/blocks/townsquare`. Then complete the installation in
_Site administration > Notifications_, or run `php admin/cli/upgrade.php` on the command line.

To show Town Square to all users, add it to the default dashboard in _Site administration > Appearance > Default
Dashboard page_ and click _Reset Dashboard for all users_.

## For developers

Plugins can show their own posts and deadlines in Town Square with the hook `\block_townsquare\hook\extend_content`.
Register a callback in `db/hooks.php` of your plugin. If Town Square is not installed, the callback is never called,
so your plugin does not depend on Town Square. The fields of the posts and deadlines are described in
[`classes/hook/extend_content.php`](classes/hook/extend_content.php).

## Documentation and support

- [Documentation for administrators][wiki]: how Town Square works and what can be set.
- Found a bug or have an idea? Open an [issue](https://github.com/learnweb/moodle-block_townsquare/issues).

---

Town Square was initially implemented by Tamaro Walter. It is developed and maintained by the
[Learnweb development team](https://github.com/learnweb) of the University of Münster, together with
[all contributors](https://github.com/learnweb/moodle-block_townsquare/graphs/contributors).

[wiki]: https://github.com/learnweb/moodle-block_townsquare/wiki/Documentation-for-administrators
