# Design

## Intent

Conao is a free, self-hosted task manager for people who want their tasks in one calm place they own. The design stays out of the way: the lists and tasks are the content, and the interface around them should feel quiet, simple and fast on any device.

## Concepts

- **Workspaces separate whole areas of a life** (personal, a job, side projects). Everything — lists, groups, tasks and the smart lists — belongs to the active workspace, so switching changes the whole sidebar and main area.
- **Switching workspaces is occasional, not constant.** The switcher is one row at the top of the sidebar that opens a menu, instead of an always-visible rail or tabs, which cost space all the time and break with many or long names.
- **The workspace menu lists names only**, then New Workspace and Edit Workspace. Counts and letter tiles made it heavy without helping the choice.

## Look

- **Neutral greys, no colour as primary.** Emphasis comes from the darkest neutral (ink), so colour stays free for meaning such as overdue or starred tasks.
- **Inter** for all text. Onest was tried and read as unbalanced in the dense sidebar.
- **Low contrast in the sidebar:** items are regular weight; only the workspace name is medium, enough to read as the title of everything below it.
- **The sidebar's header and footer mirror each other:** the same row height, a line on the side facing the content, and the same distance to the window edge, so the sidebar reads as one balanced column.
- **Reuse before inventing.** A control that behaves like an existing one uses that component: the switcher is a `SidebarItem` like New List, its menu the same `Dropdown` as the settings menu.

Values live in the theme (`resources/css/app.css`).
