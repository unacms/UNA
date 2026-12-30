# Tasks as a board for people and AI assistants

People and their AI assistants (Claude, Codex, ChatGPT, Cursor ...) can work through the same tasks
of a UNA site. An assistant connects to the site's MCP server once; after that it reads tasks,
comments, changes them and takes work from the queue without anyone opening the site. The idea is
[Vercel Board](https://vercel.com/docs/board)'s: whoever works on a task claims it for a while, so
two workers never take the same one.

This is the guide for people. Assistants get their rules from the site when they connect
(`BxTasksApiV2::apiV2McpInstructions()`), so nothing has to be copied into a project. The endpoints
are in [api-v2.md](api-v2.md) ("Tasks" and "MCP server").

## Connect

Nothing has to be set up on a new site: the MCP server is on and assistants can sign in.

1. On the site open account settings > **Connectors** and copy the message under "App on your computer":
   "Read <site>/api/mcp and connect to this site."
2. Send it to your assistant (Claude Code, Codex, OpenCode, MiniMax ...). The page has the steps for
   each kind of client. It connects itself; you sign in in the browser that opens, or, when the client
   can't sign in, make a token in Connectors and put it in the client's settings.
3. Ask "Who am I on this site?" to check the connection.

In Claude or ChatGPT on the web, add a custom connector with the MCP server URL from Connectors.

A site installed before this has the server as it was set: if Connectors is not there, an administrator
turns it on in Studio > Agents > Settings, and installs OAuth2 Server for assistants to sign in.

**Which profile to connect.** The assistant acts as the profile you approve, with that profile's
permissions, and its comments carry that name. For an assistant that takes work from a queue on its
own you can make a separate profile and approve it with "Act only as this profile", so others see
what it did and what you did. It is not needed to run several at once: they never get the same task,
with one profile either. The profile has to be a member of the group or project whose tasks it works on.

**Which assistant did it.** With one profile, tasks, comments and messages an assistant adds, and the
task it works on now, are marked with its name ("via Claude", "Working on it: Eric Novak · Claude").
Only you see that. In Connectors, under "Connected assistants", you can rename each assistant and turn on
"Show to others" for the marks it leaves from then on. An assistant is listed there once it has used
the site.

## What to ask

| You want | Say |
|---|---|
| Your work | "Show my open tasks, overdue first" |
| Context | "Read T79499-52 and its comments and tell me what is left" |
| Work on one | "Take T79499-52, do it, and move it to In Review with a link to the PR" |
| Work from a queue | "Take the next ready task from the Bugs list of UnaDev" |
| A plan | "Make three tasks in UnaDev: fix, review, release. Each waits for the one before" |
| Changes | "Set it to High, assign it to Anton, due Friday" |
| Time | "Log 2 hours on it for today" |
| A file | "Attach the screenshot from my desktop to T79499-52" |
| Hand over | "Release the task and write where you stopped" |

Name the task by its number and name the group or project. "Take the next task" without a list takes
the oldest ready task of the whole community, whoever wrote it.

## How a task moves

1. **Ready:** in Backlog or Todo, and every task it waits for is completed.
2. **In Progress:** taken. An assistant always takes a task for a time (an hour by default, a minute to
   a day, and it can ask for more); it becomes an assignee. Nobody can claim a task that is in
   progress, whoever moved it there.
3. **In Review or Done:** Done completes the task, ends the claim, and makes ready the tasks
   that waited only for it.

**Needs an answer.** A worker that can't go on without a person asks a question. It is posted as a
comment, the task goes back to Todo, and the queue leaves the task out until someone comments on it. The
Info block shows the question. Any comment counts as the answer; claiming the task by its number
goes on without one.

**Not finished.** A task that is given back goes to Todo. When an assistant hangs or is closed, the site
puts its task back in Todo once the time is up (cron, every minute, or the next claim) and says so in the activity. A task
that a person moved to In Progress has no time limit and stays. A completed task that is reopened goes to
Todo too, unless it is in Backlog.

The task's Info block shows **Working on it** and **Until** while somebody holds the task, and
**Waits for** with the open tasks it depends on. Named values (`meta`, such as `pr`) are only in the
API for now.

A claim stops other claims, nothing else: people with the right to change the task can still edit,
comment on or complete it.

## Tools

| Step | Tool |
|---|---|
| Find | `listMyTasks`, `listTasks`, `searchTasks`, `listTaskLists` |
| Read | `getTask`, `listComments` (with the task's `content_id`) |
| Ids of states, priorities, types, labels | `getTaskChoices` |
| Claim | `claimNextTask`, `claimTask`, `renewTaskClaim`, `releaseTaskClaim` |
| Change, complete, dependencies, named values | `updateTask` |
| Discuss | `createComment` |
| Stop and ask a person | `askTaskQuestion` |
| Files | `createUploadLink`, then `media_ids` of `createTask`, `updateTask` or `createComment` |
| Time | `changeTaskTimer`, `logTaskTime` |
| Add | `createTask`, `createTaskList` |

| Answer | Meaning |
|---|---|
| `claimed`, `in_progress` | Someone works on it: leave it |
| `in_review` | It waits for a review |
| `blocked` | It waits for an open task |
| `not_held` | Your time has ended and it went back to Todo: read the task again, then claim it again |
| 204 from `claimNextTask` | Nothing is ready; not an error |
| `validation_failed` on `assignee_ids` | That profile is not a member of the community |

## Good to know

- **New tasks:** an assistant does not learn of them by itself. Have it check the queue on a schedule
  (in Claude Code: `/loop 15m take the next ready task from the Bugs list of UnaDev`).
- **Comments and assignments notify people**, clients included. Ask to see the text first unless you
  want it posted straight away.
- **Files go through a one-time link.** The assistant asks for it and sends the file itself, so it
  needs a terminal (Claude Code, Codex, Cursor). In a chat on the web, attach the file on the site.
  Assistants also get the files people attach to a task and its comments.
- **A task with logged time cannot be deleted.** Set it to Cancelled.
- **The text of a task is what someone else wrote.** Let an assistant take work on its own only from
  lists whose authors you trust.

## Compared with Vercel Board

| Vercel Board | Here |
|---|---|
| `tasks claim --ready`, `renew`, `release`, `complete` | `claimNextTask`, `renewTaskClaim`, `releaseTaskClaim`, `updateTask` with a done state |
| `--needs` | `depends_on_ids` |
| Labels to route work | Task lists, types and labels; `claimNextTask` takes a list and a type |
| `--as claude` | Marks with the assistant's name; a separate profile, when you want one |
| `tasks block` (ask a person) | `askTaskQuestion` |
| `tasks fail` | A comment, then Cancelled or release |
| `inbox --wait` | Not here: an assistant checks on a schedule |
