# Design

## Intent

Conao is a free, self-hosted task manager for people who want their tasks in one calm place they own. The design stays out of the way: the lists and tasks are the content, and the interface around them should feel quiet, simple and fast on any device.

## Concepts

- **Workspaces separate whole areas of a life** (personal, a job, side projects). Everything — lists, groups, tasks and the smart lists — belongs to the active workspace, so switching changes the whole sidebar and main area.
- **Switching workspaces is occasional, not constant.** The switcher is one row at the top of the sidebar that opens a menu, instead of an always-visible rail or tabs, which cost space all the time and break with many or long names.
- **A list that holds other lists is still a normal list.** It opens and looks like any other; only the indent of its children shows the nesting. Muted or heavier parents read as disabled section headers.
- **The workspace menu lists names only**, then New Workspace and Edit Workspace. Counts and letter tiles made it heavy without helping the choice.

## Look

- **Neutral greys, no colour as primary.** Emphasis comes from the darkest neutral (ink), so colour stays free for meaning such as overdue or starred tasks.
- **Inter** for all text. Onest was tried and read as unbalanced in the dense sidebar. Actions (Add, Hide closed tasks) are medium weight: enough to read as clickable, without the heaviness of semibold.
- **Depth comes from a hairline and the smallest shadow, not from grey fills.** Inputs, buttons and checkboxes are white with a translucent ink hairline and a slight shadow, so they sit on the page instead of reading as grey holes in it. Lines and edges are translucent too, so they adapt to whatever surface they sit on.
- **Dark mode keeps the same idea:** controls are a faint white tint with a white hairline and a stronger shadow. A solid lighter grey read as a box, and a light edge on top was too much.
- **Focus is one solid ring.** A border plus a ring read heavy, a halo or a translucent ring muddy; a single mid-grey ring is clear without shouting.
- **The checkmark is the logo's check.** Completing a task is the main thing the app is for, so that moment carries the brand mark.
- **Low contrast in the sidebar:** items are regular weight; only the workspace name is medium, enough to read as the title of everything below it. The active list is only a faint ink tint: a grey block or a lifted chip was louder than the content.
- **The sidebar's header and footer mirror each other:** the same row height and the same distance to the window edge, so the sidebar reads as one balanced column. Neither has a line: space separates them, and a line in a quiet sidebar divides nothing.
- **Reuse before inventing.** A control that behaves like an existing one uses that component: the switcher is a `SidebarItem` like New List, its menu the same `Dropdown` as the settings menu.

Values live in the theme (`resources/css/app.css`).
